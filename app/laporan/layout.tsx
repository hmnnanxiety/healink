import { Button } from "@/components/ui";
import Link from "next/link";
import { logout } from "../actions";

export default function Layout({ children }: { children: React.ReactNode }) {
  return <div className="mx-auto w-full max-w-6xl px-5 py-6">
    <header className="mb-8 flex flex-wrap items-center gap-5 border-b pb-4">
      <a className="skip-link" href="#konten">Lewati navigasi</a><strong>HEALINK</strong>
      <nav aria-label="Navigasi utama" className="flex flex-wrap gap-4"><Link href="/">Beranda</Link><Link href="/laporan">Laporan</Link><Link href="/laporan/analitik">Analitik</Link></nav>
      <form className="ml-auto" action={logout}><Button>Keluar</Button></form>
    </header><div id="konten" tabIndex={-1}>{children}</div>
  </div>;
}
