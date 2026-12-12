"use server";
import { redirect } from "next/navigation";
import { accountInput, validPassword } from "@/lib/account-input";
import { digest } from "@/lib/auth";
import { db } from "@/lib/db";
import { hashPassword } from "@/lib/password";

export async function createInitialAdmin(form: FormData) {
  const required = process.env.HEALINK_SETUP_KEY;
  if (!required || digest(String(form.get("key") ?? "")) !== digest(required))
    redirect("/setup?error=key");
  const input = accountInput(form);
  const password = String(form.get("password") ?? "");
  if (!input || !validPassword(password) || password !== form.get("confirm"))
    redirect("/setup?error=invalid");
  const hashed = await hashPassword(password);
  await db().$transaction(async (tx) => {
    await tx.$queryRaw`SELECT 1 FROM (SELECT pg_advisory_xact_lock(418274)) AS guard`;
    if ((await tx.user.count()) === 0)
      await tx.user.create({
        data: { ...input, password: hashed, role: "admin", status: "active" },
      });
  });
  redirect("/login");
}

export async function register(form: FormData) {
  if ((await db().user.count()) === 0) redirect("/setup");
  const input = accountInput(form);
  const password = String(form.get("password") ?? "");
  const facilitySlug = String(form.get("facility") ?? "");
  if (
    !input ||
    !validPassword(password) ||
    !(await db().facility.findFirst({
      where: { slug: facilitySlug, active: true },
    }))
  )
    redirect("/register?error=invalid");
  const existing = await db().user.findFirst({
    where: { email: { equals: input.email, mode: "insensitive" } },
  });
  if (!existing)
    await db().user.createMany({
      data: [
        {
          ...input,
          facilitySlug,
          qualityTeam: form.has("qualityTeam"),
          role: "petugas",
          status: "pending",
          password: await hashPassword(password),
        },
      ],
      skipDuplicates: true,
    });
  redirect("/register?result=sent");
}
