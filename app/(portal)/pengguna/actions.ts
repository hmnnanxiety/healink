"use server";
import { randomBytes } from "node:crypto";
import { notFound } from "next/navigation";
import { revalidatePath } from "next/cache";
import { requireUser } from "@/lib/auth";
import { accountInput } from "@/lib/account-input";
import { db } from "@/lib/db";
import { hashPassword } from "@/lib/password";

export async function manageAccount(
  operation: string,
  id: string,
  form: FormData,
) {
  const actor = await requireUser();
  if (actor.role === "petugas") notFound();
  if (operation === "create" || operation === "create-dinkes") {
    const role = operation === "create-dinkes" ? "dinkes" : "petugas";
    if (role === "dinkes" && actor.role !== "admin") notFound();
    const input = accountInput(form);
    const facilitySlug = String(form.get("facility") ?? "");
    if (
      !input ||
      (role === "petugas" &&
        !(await db().facility.findFirst({
          where: { slug: facilitySlug, active: true },
        })))
    )
      return { error: "Periksa nama, email, dan puskesmas." };
    if (
      await db().user.findFirst({
        where: { email: { equals: input.email, mode: "insensitive" } },
      })
    )
      return { error: "Email sudah digunakan." };
    const temporary = randomBytes(18).toString("base64url");
    const { count } = await db().user.createMany({
      data: [
        {
          ...input,
          facilitySlug: role === "petugas" ? facilitySlug : null,
          role,
          status: "active",
          qualityTeam: role === "petugas" && form.has("qualityTeam"),
          password: await hashPassword(temporary),
        },
      ],
      skipDuplicates: true,
    });
    if (!count) return { error: "Email sudah digunakan." };
    revalidatePath("/pengguna");
    return { credentials: input.email + "\nKata sandi awal: " + temporary };
  }
  if (!/^\d{1,19}$/.test(id) || BigInt(id) > BigInt("9223372036854775807"))
    notFound();
  const target = await db().user.findUnique({
    where: { id: BigInt(id) },
    select: { id: true, status: true, role: true, email: true },
  });
  if (
    !target ||
    target.role === "admin" ||
    (target.role === "dinkes" && actor.role !== "admin")
  )
    notFound();
  const status =
    (operation === "approve" && target.status === "pending") ||
    (operation === "activate" && target.status === "inactive")
      ? "active"
      : operation === "deactivate" && target.status === "active"
        ? "inactive"
        : undefined;
  const temporary =
    operation === "reset" && target.status === "active"
      ? randomBytes(18).toString("base64url")
      : undefined;
  if (!status && !temporary)
    return { error: "Tindakan sudah tidak tersedia. Muat ulang daftar akun." };
  const password = temporary ? await hashPassword(temporary) : undefined;
  const changed = await db().$transaction(async (tx) => {
    const { count } = await tx.user.updateMany({
      where: { id: target.id, role: target.role, status: target.status },
      data: { status, password },
    });
    if (count) await tx.session.deleteMany({ where: { userId: target.id } });
    return count;
  });
  if (!changed)
    return { error: "Status akun sudah berubah. Muat ulang daftar akun." };
  revalidatePath("/pengguna");
  return temporary
    ? { credentials: target.email + "\nKata sandi sementara: " + temporary }
    : {};
}
