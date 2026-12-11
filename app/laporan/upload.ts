"use server";

import { createHash, randomUUID } from "node:crypto";
import { createWriteStream } from "node:fs";
import { mkdir, rm } from "node:fs/promises";
import { resolve } from "node:path";
import { Readable, Transform } from "node:stream";
import { pipeline } from "node:stream/promises";
import { redirect } from "next/navigation";
import { Prisma } from "@/generated/prisma/client";
import { requireUser } from "@/lib/auth";
import { db } from "@/lib/db";
import { importDirectory } from "@/lib/import-config";

export async function uploadBackup(form: FormData) {
  const user = await requireUser();
  const directory = importDirectory();
  if (user.role !== "petugas" || !user.facilitySlug || !directory) redirect("/laporan");

  const period = form.get("period");
  const file = form.get("backup");
  const current = new Intl.DateTimeFormat("sv-SE", { timeZone: "Asia/Jakarta", year: "numeric", month: "2-digit" }).format();
  if (typeof period !== "string" || !/^\d{4}-(0[1-9]|1[0-2])$/.test(period) || period > current ||
      !(file instanceof File) || !file.name.toLowerCase().endsWith(".sql.gz") || !file.size || file.size > 256 * 1024 ** 2) {
    redirect("/laporan?upload=invalid");
  }

  const facility = user.facilitySlug;
  const key = randomUUID();
  const path = resolve(directory, key + ".sql.gz");
  const hash = createHash("sha256");
  let versionId: bigint | undefined;
  try {
    await mkdir(directory, { recursive: true });
    const hashing = new Transform({ transform(chunk, _encoding, done) { hash.update(chunk); done(null, chunk); } });
    await pipeline(Readable.fromWeb(file.stream() as import("node:stream/web").ReadableStream), hashing, createWriteStream(path, { flags: "wx", mode: 0o600 }));
    const checksum = hash.digest("hex");

    versionId = await db().$transaction(async tx => {
      await tx.$executeRaw`INSERT INTO reports (facility, period) VALUES (${facility}, ${period}) ON CONFLICT (facility, period) DO NOTHING`;
      const [report] = await tx.$queryRaw<{ id: bigint }[]>`SELECT id FROM reports WHERE facility = ${facility} AND period = ${period} FOR UPDATE`;
      const latest = await tx.reportVersion.findFirst({ where: { reportId: report.id }, orderBy: { id: "desc" } });
      if (latest && latest.status !== "failed" && latest.status !== "revision") return;
      const existing = await tx.reportVersion.findUnique({ where: { reportId_checksum: { reportId: report.id, checksum } } });
      if (existing && existing.id !== latest?.id) return;
      const version = existing
        ? await tx.reportVersion.update({ where: { id: existing.id }, data: { status: "processing", note: null, visits: null, analytics: Prisma.DbNull } })
        : await tx.reportVersion.create({ data: { reportId: report.id, checksum, status: "processing" } });
      await tx.$executeRaw`INSERT INTO import_jobs (version_id, file_key) VALUES (${version.id}, ${key}::uuid)`;
      return version.id;
    });
  } finally {
    if (!versionId) await rm(path, { force: true });
  }
  if (!versionId) redirect("/laporan?upload=conflict");
  redirect("/laporan/" + versionId);
}
