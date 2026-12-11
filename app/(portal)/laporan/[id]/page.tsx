import { requireUser } from "@/lib/auth";
import { ReportActions } from "../report-actions";
import { StatusBadge } from "@/components/ui";
import Link from "next/link";
import { notFound } from "next/navigation";
import { db } from "@/lib/db";
import { reportScope, statusLabels, uploadedAt } from "@/lib/reports";

export default async function Detail({ params, searchParams }: PageProps<"/laporan/[id]">) {
  const scope = await reportScope();
  const user = await requireUser();
  const { result } = await searchParams;
  const { id } = await params;
  if (!/^\d{1,19}$/.test(id) || BigInt(id) > BigInt("9223372036854775807")) notFound();
  const version = await db().reportVersion.findFirst({ where: { id: BigInt(id), report: scope },
    select: { status: true, note: true, visits: true, createdAt: true, submittedAt: true, acceptedAt: true, revisionRequestedAt: true,
      report: { select: { facility: { select: { name: true } }, period: true, versions: { orderBy: { id: "desc" }, select: { id: true, status: true, createdAt: true } } } } } });
  if (!version) notFound();
  return <section className="reports"><Link href="/laporan">Kembali ke laporan</Link><h1>Versi #{id}</h1>
    <p>{version.report.facility.name} · {version.report.period}</p>{version.status === "processing" && <p className="my-4">Backup masuk antrean. <a href={"/laporan/" + id}>Periksa status terbaru</a></p>}
    <dl className="my-5 grid gap-2">{Object.entries({Status: statusLabels[version.status], Kunjungan: version.visits ?? "—", Diunggah: uploadedAt(version.createdAt), Dikirim: version.submittedAt && uploadedAt(version.submittedAt), Diterima: version.acceptedAt && uploadedAt(version.acceptedAt), "Diminta revisi": version.revisionRequestedAt && uploadedAt(version.revisionRequestedAt), Catatan: version.note}).map(([label, val]) => val != null && <div key={label}><dt className="font-semibold">{label}</dt><dd>{val}</dd></div>)}</dl>
    {result === "updated" && <p role="status" className="my-4 rounded border p-4">Status laporan diperbarui.</p>}
    {result === "conflict" && <p role="alert" className="my-4 rounded border p-4">Status laporan sudah berubah atau tindakan ini tidak tersedia.</p>}
    {result === "invalid" && <p role="alert" className="my-4 rounded border p-4">Tindakan tidak valid. Untuk revisi, isi catatan maksimal 2.000 karakter.</p>}
    <ReportActions id={id} role={user.role} status={version.status} />
    <h2 className="text-xl font-semibold">Riwayat versi periode ini</h2>
    <ol>{version.report.versions.map(v => <li key={String(v.id)} className="border-b py-3"><Link href={"/laporan/" + v.id} aria-current={String(v.id) === id ? "page" : undefined}>Versi #{String(v.id)}</Link> · <StatusBadge label={statusLabels[v.status]} /> · {uploadedAt(v.createdAt)}</li>)}</ol>
  </section>;
}
