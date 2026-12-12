import { AuthShowcase } from "@/components/auth-showcase";
import { connection } from "next/server";
import Link from "next/link";
import { redirect } from "next/navigation";
import { db } from "@/lib/db";
import { Card } from "@/components/ui/card";
import { Button } from "@/components/ui";
import {
  FacilityFields,
  IdentityFields,
  PasswordField,
} from "@/components/account-fields";
import { register } from "../account-registration";

export default async function Register({
  searchParams,
}: PageProps<"/register">) {
  await connection();
  if (!(await db().user.count())) redirect("/setup");
  const { error, result } = await searchParams;
  const facilities = await db().facility.findMany({
    where: { active: true },
    orderBy: { name: "asc" },
    select: { slug: true, name: true },
  });
  return (
    <main className="auth-viewport">
      <div className="login-layout">
        <AuthShowcase />
        <Card className="login-card p-5">
          <h1>
            {result === "sent" ? "Pendaftaran diterima" : "Daftar Akun Nakes"}
          </h1>
          {result === "sent" ? (
            <p role="status">
              Jika email ini belum terdaftar, akun Anda menunggu persetujuan
              Dinas Kesehatan.
            </p>
          ) : (
            <form className="grid gap-4" action={register}>
              {error && (
                <p role="alert">
                  Periksa nama, email, kata sandi, dan pilihan puskesmas.
                </p>
              )}
              <IdentityFields />
              <PasswordField />
              <FacilityFields facilities={facilities} />
              <Button>Ajukan pendaftaran</Button>
            </form>
          )}
          <Link className="auth-secondary" href="/login">
            Kembali ke halaman masuk
          </Link>
        </Card>
      </div>
    </main>
  );
}
