import { createHash } from "node:crypto";
import { cookies } from "next/headers";
import { connection } from "next/server";
import { redirect } from "next/navigation";
import { db } from "./db";

export const sessionCookie = "healink_session";
export const digest = (value: string) =>
  createHash("sha256").update(value).digest("hex");

export async function getUser() {
  await connection();
  const token = (await cookies()).get(sessionCookie)?.value;
  if (!token) return null;
  const session = await db().session.findFirst({
    where: {
      user: { status: "active" },
      tokenHash: digest(token),
      expiresAt: { gt: new Date() },
    },
    select: {
      user: {
        select: {
          id: true,
          name: true,
          role: true,
          facilitySlug: true,
          qualityTeam: true,
        },
      },
    },
  });
  if (
    !session ||
    (session.user.role === "petugas" && !session.user.facilitySlug)
  )
    return null;
  return session.user;
}

export async function requireUser() {
  const user = await getUser();
  if (!user) redirect("/login");
  return user;
}

export async function accessibleFacilities() {
  const user = await requireUser();
  return db().facility.findMany({
    where: user.role === "petugas" ? { slug: user.facilitySlug! } : {},
    select: { slug: true, name: true },
    orderBy: { name: "asc" },
  });
}
