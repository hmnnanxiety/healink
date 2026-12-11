import { Card } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui";
import { login } from "../actions";
import { db } from "@/lib/db";


export default async function Login({ searchParams }: PageProps<"/login">) {
  const { error } = await searchParams;
  const facilities = await db().facility.findMany({ orderBy: { name: "asc" }, select: { slug: true, name: true } });
  const field = "mt-2 min-h-11 w-full rounded-md border border-input px-3";
  return <main className="login-layout"><div className="login-intro"><p className="text-3xl font-bold tracking-tight">HEALINK</p><p className="mt-3 max-w-72 text-lg">Pelaporan dan analitik kunjungan puskesmas.</p></div><Card className="login-card">
    <h1 className="mb-6 text-3xl font-semibold">Masuk ke HEALINK</h1>
    <form action={login} className="grid gap-4">
      {error && <p role="alert">{error === "limit" ? "Terlalu banyak percobaan. Coba lagi setelah satu menit." : "Periksa email, kata sandi, peran, dan puskesmas."}</p>}
      <label>Email<Input className={field} name="email" type="email" autoComplete="username" required /></label>
      <label>Kata sandi<Input className={field} name="password" type="password" autoComplete="current-password" required /></label>
      <div><label htmlFor="role">Peran</label><select id="role" className={field} name="role"><option value="petugas">Petugas</option><option value="dinkes">Dinas Kesehatan</option><option value="admin">Admin</option></select></div>
      <div><label htmlFor="facility">Puskesmas (wajib untuk petugas)</label><select id="facility" className={field} name="facility"><option value="">Pilih puskesmas</option>{facilities.map(f => <option key={f.slug} value={f.slug}>{f.name}</option>)}</select></div>
      <Button>Masuk</Button>
    </form>
  </Card></main>;
}
