import { login } from "../actions";
import { db } from "@/lib/db";


export default async function Login({ searchParams }: PageProps<"/login">) {
  const { error } = await searchParams;
  const facilities = await db().facility.findMany({ orderBy: { name: "asc" }, select: { slug: true, name: true } });
  const field = "mt-1 block w-full rounded border px-3 py-2";
  return <main className="mx-auto my-auto w-full max-w-md p-6">
    <h1 className="mb-6 text-3xl font-semibold">Masuk ke HEALINK</h1>
    <form action={login} className="grid gap-4">
      {error && <p role="alert">{error === "limit" ? "Terlalu banyak percobaan. Coba lagi setelah satu menit." : "Periksa email, kata sandi, peran, dan puskesmas."}</p>}
      <label>Email<input className={field} name="email" type="email" autoComplete="username" required /></label>
      <label>Kata sandi<input className={field} name="password" type="password" autoComplete="current-password" required /></label>
      <label>Peran<select className={field} name="role"><option value="petugas">Petugas</option><option value="dinkes">Dinas Kesehatan</option><option value="admin">Admin</option></select></label>
      <label>Puskesmas (wajib untuk petugas)<select className={field} name="facility"><option value="">Pilih puskesmas</option>{facilities.map(f => <option key={f.slug} value={f.slug}>{f.name}</option>)}</select></label>
      <button className="cursor-pointer rounded bg-teal-800 p-3 text-white">Masuk</button>
    </form>
  </main>;
}
