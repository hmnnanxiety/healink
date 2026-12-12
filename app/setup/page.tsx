import { connection } from "next/server";
import { redirect } from "next/navigation";
import { db } from "@/lib/db";
import { Card } from "@/components/ui/card";
import { Button } from "@/components/ui";
import { IdentityFields, PasswordField } from "@/components/account-fields";
import { createInitialAdmin } from "../account-registration";

export default async function Setup({ searchParams }: PageProps<"/setup">) {
  await connection();
  if (await db().user.count()) redirect("/login");
  const { error } = await searchParams;
  return (
    <main className="account-entry">
      <Card className="p-5">
        <h1>Buat akun Administrator Dinkes</h1>
        {!process.env.HEALINK_SETUP_KEY ? (
          <p>
            Hubungi pengelola HEALINK untuk mengaktifkan pembuatan akun pertama.
          </p>
        ) : (
          <form className="grid gap-4" action={createInitialAdmin}>
            {error && (
              <p role="alert">
                {error === "key"
                  ? "Kode penyiapan salah."
                  : "Periksa email dan pastikan kedua kata sandi sama."}
              </p>
            )}
            <label htmlFor="key">
              Kode penyiapan dari pengelola
              <input
                id="key"
                name="key"
                type="password"
                autoComplete="off"
                required
              />
            </label>
            <IdentityFields />
            <PasswordField />
            <PasswordField confirm />
            <Button>Buat akun Administrator</Button>
          </form>
        )}
      </Card>
    </main>
  );
}
