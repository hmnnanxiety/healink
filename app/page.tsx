import { Button } from "@/components/ui";
import Link from "next/link";
import { requireUser, accessibleFacilities } from "@/lib/auth";
import { logout } from "./actions";

export default async function Home() {
  const user = await requireUser();
  const facilities = await accessibleFacilities();
  return <main className="mx-auto w-full max-w-2xl p-6">
    <h1 className="text-3xl font-semibold">Beranda HEALINK</h1>
    <p className="my-4">{user.name} · {user.role}</p>
    {user.role !== "admin" && <Link className="mb-5 inline-block underline" href="/laporan">Lihat riwayat laporan</Link>}
    <h2 className="font-semibold">Puskesmas dalam cakupan akun</h2>
    <ul>{facilities.map(f => <li key={f.slug}>{f.name}</li>)}</ul>
    <form action={logout}><Button>Keluar</Button></form>
  </main>;
}
