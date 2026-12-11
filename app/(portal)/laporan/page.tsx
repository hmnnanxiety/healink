import { importDirectory } from "@/lib/import-config";
import { uploadBackup } from "./upload";
import { Button, DataTable, FilterBar, StatusBadge } from "@/components/ui";
import Link from "next/link";
import { db } from "@/lib/db";
import { reportScope, statusLabels, uploadedAt } from "@/lib/reports";
import type { Prisma } from "@/generated/prisma/client";

export default async function Reports({ searchParams }: PageProps<"/laporan">) {
  const scope = await reportScope();
  const params = await searchParams;
  const value = (key: string) => typeof params[key] === "string" ? params[key].trim() : "";
  const facility = value("facility"), period = value("period"), search = value("search").slice(0, 150);
  const facilities = await db().facility.findMany({ where: { slug: scope.facilitySlug }, orderBy: { name: "asc" }, select: { slug: true, name: true } });
  const statuses = (Object.keys(statusLabels) as (keyof typeof statusLabels)[]).filter(s => statusLabels[s].toLowerCase().includes(search.toLowerCase()));
  const rawId = search.replace(/^#/, "");
  const where: Prisma.ReportVersionWhereInput = {
    report: { ...scope, ...(period && { period }), ...(facility && { facility: { slug: facility } }) },
    ...(search && { OR: [
      { report: { facility: { name: { contains: search, mode: "insensitive" } } } },
      { report: { period: { contains: search } } }, { status: { in: statuses } },
      ...(/^\d{1,19}$/.test(rawId) && BigInt(rawId) <= BigInt("9223372036854775807") ? [{ id: BigInt(rawId) }] : []),
    ] }),
  };
  const total = await db().reportVersion.count({ where });
  const pages = Math.max(1, Math.ceil(total / 20));
  const page = Math.min(pages, Math.max(1, parseInt(value("p"), 10) || 1));
  const rows = await db().reportVersion.findMany({ where, orderBy: { id: "desc" }, skip: (page - 1) * 20, take: 20,
    select: { id: true, status: true, visits: true, createdAt: true, report: { select: { period: true, facility: { select: { name: true } } } } } });
  const href = (p: number) => "/laporan?" + new URLSearchParams({ facility, period, search, p: String(p) });
  return <section className="reports"><h1>Riwayat laporan</h1>
    {scope.facilitySlug && importDirectory() && <form action={uploadBackup} className="filters" aria-label="Unggah backup">
      <label>Periode laporan<input name="period" type="month" required /></label>
      <label>Backup SIMPUS (.sql.gz, maksimal 256 MiB)<input name="backup" type="file" accept=".sql.gz" required /></label>
      <Button>Unggah backup</Button>
      {params.upload === "invalid" && <p role="alert">Periksa periode, jenis, dan ukuran file.</p>}
      {params.upload === "conflict" && <p role="alert">Periode ini sudah memiliki laporan yang tidak dapat diganti.</p>}
    </form>}
    <FilterBar action="/laporan">
      <label>Puskesmas<select name="facility" defaultValue={scope.facilitySlug ?? facility}>{!scope.facilitySlug && <option value="">Semua puskesmas</option>}{facilities.map(f => <option key={f.slug} value={f.slug}>{f.name}</option>)}</select></label>
      <label>Periode<input type="month" name="period" defaultValue={period} /></label>
      <label>Cari laporan<input type="search" name="search" defaultValue={search} maxLength={150} placeholder="Puskesmas, versi, atau status" /></label>
      <Button>Terapkan</Button><Link href="/laporan">Reset filter</Link>
    </FilterBar>
    {rows.length ? <DataTable caption="Versi laporan terbaru lebih dahulu" columns={["Puskesmas","Periode","Status","Kunjungan","Diunggah","Versi"]}>{rows.map(v => <tr key={String(v.id)}><th scope="row">{v.report.facility.name}</th><td>{v.report.period}</td><td><StatusBadge label={statusLabels[v.status]} /></td><td>{v.visits ?? "—"}</td><td>{uploadedAt(v.createdAt)}</td><td><Link href={"/laporan/" + v.id}>Detail #{String(v.id)}</Link></td></tr>)}</DataTable> : <p>{facility || period || search ? "Tidak ada laporan yang sesuai filter." : "Belum ada laporan."}</p>}
    {total > 0 && <nav className="flex flex-wrap gap-4 py-4" aria-label="Halaman riwayat">{page > 1 && <Link href={href(page - 1)}>Sebelumnya</Link>}<span>Halaman {page} dari {pages} · {total} versi</span>{page < pages && <Link href={href(page + 1)}>Berikutnya</Link>}</nav>}
  </section>;
}
