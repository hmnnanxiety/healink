import { AuthShowcase } from "@/components/auth-showcase";
import { SecretInput } from "@/components/auth-controls";
import { connection } from "next/server";
import Link from "next/link";
import { redirect } from "next/navigation";
import { LoginRole } from "@/components/login-role";
import { Card } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui";
import { login } from "../actions";
import { db } from "@/lib/db";

export default async function Login({ searchParams }: PageProps<"/login">) {
  await connection();
  const { error, password } = await searchParams;
  if ((await db().user.count()) === 0) redirect("/setup");
  const facilities = await db().facility.findMany({
    orderBy: { name: "asc" },
    select: { slug: true, name: true },
  });
  const field = "mt-2 min-h-11 w-full rounded-md border border-input px-3";
  return (
    <main className="auth-viewport">
      <div className="login-layout">
        <AuthShowcase />
        <Card className="login-card">
          <header className="grid gap-1">
            <h1>Masuk ke HEALINK</h1>
            <p className="auth-description">
              Gunakan akun Puskesmas atau Dinas Kesehatan Anda.
            </p>
          </header>
          {password === "changed" && (
            <p role="status">
              Kata sandi diperbarui. Masuk kembali dengan kata sandi baru.
            </p>
          )}
          <form action={login} className="grid gap-4">
            {error && (
              <p role="alert">
                {error === "limit"
                  ? "Terlalu banyak percobaan. Coba lagi setelah satu menit."
                  : error === "pending"
                    ? "Akun Anda masih menunggu persetujuan Dinas Kesehatan."
                    : error === "inactive"
                      ? "Akun Anda sedang dinonaktifkan. Hubungi Administrator Dinkes."
                      : "Periksa email, kata sandi, peran, dan puskesmas."}
              </p>
            )}
            <label htmlFor="email">
              Email
              <Input
                id="email"
                className={field}
                name="email"
                type="email"
                autoComplete="username"
                required
              />
            </label>
            <label htmlFor="password">
              Kata sandi
              <SecretInput
                id="password"
                className={field}
                name="password"
                type="password"
                autoComplete="current-password"
                required
              />
            </label>
            <LoginRole facilities={facilities} />
            <Button>Masuk</Button>
          </form>
          <footer className="auth-footer">
            <p>Belum memiliki akun petugas?</p>
            <Link className="auth-secondary" href="/register">
              Daftar Akun Nakes
            </Link>
          </footer>
        </Card>
      </div>
    </main>
  );
}
