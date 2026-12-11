import Link from "next/link";
import { requireUser, accessibleFacilities } from "@/lib/auth";

export default async function Home() {
  const user = await requireUser();
  const facilities = await accessibleFacilities();
  return <section className="reports">
    <h1>Beranda HEALINK</h1>
    <p className="mb-5">Selamat datang, {user.name}.</p>
    {user.role !== "admin" && <div className="portal-panel mb-5 flex flex-wrap gap-5">
      <Link href="/laporan">Lihat riwayat laporan</Link>
      <Link href="/laporan/analitik">Buka analitik</Link>
    </div>}
    <section className="portal-panel">
      <h2 className="mb-3 text-lg font-bold">Puskesmas dalam cakupan akun</h2>
      <ul className="grid gap-2 sm:grid-cols-2">{facilities.map(f => <li key={f.slug}>{f.name}</li>)}</ul>
    </section>
  </section>;
}
