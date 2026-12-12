"use server";
import { compare } from "bcryptjs";
import { redirect } from "next/navigation";
import { requireUser } from "@/lib/auth";
import { db } from "@/lib/db";
import { hashPassword } from "@/lib/password";
import { validPassword } from "@/lib/account-input";

export async function changePassword(form: FormData) {
  const user = await requireUser();
  const current = String(form.get("current") ?? "");
  const next = String(form.get("password") ?? "");
  const invalid = "/akun?password=invalid";
  if (
    !validPassword(next) ||
    next !== form.get("confirm") ||
    current === next ||
    current.length > 1024
  )
    redirect(invalid);
  const saved = await db().user.findUnique({
    where: { id: user.id },
    select: { password: true },
  });
  if (!saved || !(await compare(current, saved.password))) redirect(invalid);
  const password = await hashPassword(next);
  const changed = await db().$transaction(async (tx) => {
    const { count } = await tx.user.updateMany({
      where: { id: user.id, status: "active", password: saved.password },
      data: { password },
    });
    if (count) await tx.session.deleteMany({ where: { userId: user.id } });
    return count;
  });
  if (!changed) redirect(invalid);
  redirect("/login?password=changed");
}
