import { changePassword } from "./password";
import { PasswordField } from "@/components/account-fields";
import { requireUser } from "@/lib/auth";
import { db } from "@/lib/db";
import { redirect } from "next/navigation";
import { Button } from "@/components/ui";
async function save(form: FormData) {
  "use server";
  const user = await requireUser(),
    name = String(form.get("name") ?? "").trim();
  if (!name || name.length > 100) redirect("/akun?result=invalid");
  await db().user.update({ where: { id: user.id }, data: { name } });
  redirect("/akun?result=saved");
}
export default async function Account({ searchParams }: PageProps<"/akun">) {
  const user = await requireUser(),
    params = await searchParams;
  return (
    <section className="reports">
      <h1>Pengaturan Akun</h1>
      <form action={save} className="portal-panel grid max-w-lg gap-4">
        <h2>Profil pengguna</h2>
        <label htmlFor="name">
          Nama lengkap
          <input
            className="account-input"
            id="name"
            name="name"
            defaultValue={user.name}
            required
            maxLength={100}
          />
        </label>
        <p>
          Peran ·{" "}
          {
            {
              admin: "Administrator",
              dinkes: "Dinas Kesehatan",
              petugas: "Petugas Puskesmas",
            }[user.role]
          }
        </p>
        <Button>Simpan perubahan</Button>
        {params.result === "saved" && (
          <p role="status">Nama berhasil diperbarui.</p>
        )}
        {params.result === "invalid" && (
          <p role="alert">Masukkan nama hingga 100 karakter.</p>
        )}
      </form>
      <form
        action={changePassword}
        className="portal-panel grid max-w-lg gap-4"
      >
        <h2>Ganti kata sandi</h2>
        {params.password === "invalid" && (
          <p role="alert">
            Periksa kata sandi lama dan pastikan kata sandi baru berbeda serta
            sesuai konfirmasi.
          </p>
        )}
        <label htmlFor="current">
          Kata sandi saat ini
          <input
            className="account-input"
            id="current"
            name="current"
            type="password"
            autoComplete="current-password"
            required
          />
        </label>
        <PasswordField />
        <PasswordField confirm />
        <Button>Ganti kata sandi</Button>
      </form>
    </section>
  );
}
