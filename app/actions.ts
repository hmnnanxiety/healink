"use server";

import { randomBytes } from "node:crypto";
import { compare } from "bcryptjs";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { db } from "@/lib/db";
import { digest, sessionCookie } from "@/lib/auth";

export async function login(form: FormData) {
  const email = String(form.get("email") ?? "").trim();
  const password = String(form.get("password") ?? "");
  const role = form.get("role");
  const facility = form.get("facility");
  const invalid = "/login?error=credentials";
  if (!email || email.length > 254 || !password || password.length > 1024 ||
      !["petugas", "dinkes", "admin"].includes(String(role))) redirect(invalid);
  const key = digest(email.toLowerCase());
  const result = await db().$queryRaw<{ attempts: number }[]>`
    INSERT INTO login_attempts (key, attempts, expires_at) VALUES (${key}, 1, now() + interval '1 minute')
    ON CONFLICT (key) DO UPDATE SET
      attempts = CASE WHEN login_attempts.expires_at <= now() THEN 1 ELSE LEAST(login_attempts.attempts + 1, 7) END,
      expires_at = CASE WHEN login_attempts.expires_at <= now() THEN excluded.expires_at ELSE login_attempts.expires_at END
    RETURNING attempts`;
  if (result[0].attempts > 6) redirect("/login?error=limit");
  const user = await db().user.findUnique({ where: { email } });
  const valid = await compare(password, user?.password ?? "$2b$12$KUAvDWJY4QPiKHfVhVxEIOIzlgSLbS8Qm2JBCqcxQM2txjbPY2Dgq");
  if (!user || !valid || role !== user.role ||
      (role === "petugas" && (!facility || facility !== user.facilitySlug))) redirect(invalid);

  const jar = await cookies();
  const token = randomBytes(32).toString("hex");
  const expiresAt = new Date(Date.now() + 120 * 60_000);
  await db().$transaction([
    db().session.deleteMany({ where: { OR: [{ expiresAt: { lte: new Date() } }, { tokenHash: digest(jar.get(sessionCookie)?.value ?? "") }] } }),
    db().loginAttempt.deleteMany({ where: { OR: [{ key }, { expiresAt: { lte: new Date() } }] } }),
    db().session.create({ data: { tokenHash: digest(token), userId: user.id, expiresAt } }),
  ]);
  jar.set(sessionCookie, token, { httpOnly: true, secure: process.env.NODE_ENV === "production", sameSite: "lax", path: "/", expires: expiresAt });
  redirect("/");
}

export async function logout() {
  const jar = await cookies();
  const token = jar.get(sessionCookie)?.value;
  if (token) await db().session.deleteMany({ where: { tokenHash: digest(token) } });
  jar.delete(sessionCookie);
  redirect("/login");
}
