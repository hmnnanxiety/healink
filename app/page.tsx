import { requireUser, accessibleFacilities } from "@/lib/auth";
import { logout } from "./actions";

export default async function Home() {
  const user = await requireUser();
  const facilities = await accessibleFacilities();
  return <main className="mx-auto w-full max-w-2xl p-6">
    <h1 className="text-3xl font-semibold">Beranda HEALINK</h1>
    <p className="my-4">{user.name} · {user.role}</p>
    <h2 className="font-semibold">Puskesmas dalam cakupan akun</h2>
    <ul>{facilities.map(f => <li key={f.slug}>{f.name}</li>)}</ul>
    <form action={logout}><button className="mt-6 cursor-pointer rounded border px-4 py-2">Keluar</button></form>
  </main>;
}
