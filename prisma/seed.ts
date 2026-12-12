import { readFileSync } from "node:fs";
import { PrismaClient } from "../generated/prisma/client";
import { PrismaPg } from "@prisma/adapter-pg";
import { hashPassword } from "../lib/password";
import { loadEnvConfig } from "@next/env";

async function seed() {
  loadEnvConfig(process.cwd());
  const url = process.env.DIRECT_URL ?? process.env.DATABASE_URL;
  if (
    !url ||
    !["localhost", "127.0.0.1", "[::1]"].includes(new URL(url).hostname)
  ) {
    throw new Error(
      "Akun awal dengan kata sandi contoh hanya dapat dibuat di database lokal.",
    );
  }
  const prisma = new PrismaClient({
    adapter: new PrismaPg({ connectionString: url }),
  });
  try {
    const password = await hashPassword("password123");
    const accounts = [
      {
        name: "Administrator Dinkes",
        email: "admin@healink.id",
        role: "admin",
      },
      { name: "Dinas Kesehatan", email: "dinkes@healink.id", role: "dinkes" },
      {
        name: "Petugas Puskesmas Kokap II",
        email: "petugas.kokap2@healink.id",
        role: "petugas",
        facilitySlug: "kokap-ii",
        qualityTeam: true,
      },
    ] as const;
    const migration = readFileSync(
      "prisma/migrations/0_init/migration.sql",
      "utf8",
    );
    const catalog = migration.match(/INSERT INTO "facilities"[\s\S]*?;/)?.[0];
    if (!catalog) throw new Error("Daftar puskesmas tidak ditemukan.");
    const facilities = Array.from(
      catalog.matchAll(/\('([a-z-]+)', '([^']+)'\)/g),
      ([, slug, name]) => ({ slug, name }),
    );
    await prisma.facility.createMany({
      data: facilities,
      skipDuplicates: true,
    });
    await prisma.$transaction(
      accounts.map((account) =>
        prisma.user.upsert({
          where: { email: account.email },
          update: {},
          create: { ...account, password, status: "active" },
        }),
      ),
    );
    console.log(
      "Tiga akun awal tersedia:",
      accounts.map((account) => account.email).join(", "),
    );
  } finally {
    await prisma.$disconnect();
  }
}

seed().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
