import { PrismaPg } from "@prisma/adapter-pg";
import { PrismaClient } from "@/generated/prisma/client";

const state = globalThis as typeof globalThis & { healinkDb?: PrismaClient };

export function db() {
  if (!process.env.DATABASE_URL) throw new Error("DATABASE_URL belum diatur.");
  return state.healinkDb ??= new PrismaClient({
    adapter: new PrismaPg({ connectionString: process.env.DATABASE_URL, max: 3 }),
  });
}
