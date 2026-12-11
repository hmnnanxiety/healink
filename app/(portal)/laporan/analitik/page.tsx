import Link from "next/link";
import { db } from "@/lib/db";
import { reportScope } from "@/lib/reports";
import { metrics, summarizeAnalytics } from "@/lib/analytics";
import { MetricBreakdown, MetricCard } from "@/components/analytics";
import { Button, DataTable, FilterBar } from "@/components/ui";

export default async function Analytics({ searchParams }: PageProps<"/laporan/analitik">) {
  const scope = await reportScope();
  const params = await searchParams;
  const period = typeof params.period === "string" && /^\d{4}-(0[1-9]|1[0-2])$/.test(params.period) ? params.period : "";
  const facility = typeof params.facility === "string" ? params.facility.slice(0, 100) : "";
  const [versions, facilities] = await Promise.all([
    db().reportVersion.findMany({
      where: { status: "accepted", report: { ...scope, ...(period && { period }), ...(facility && { facility: { slug: facility } }) } },
      orderBy: { id: "desc" }, select: { analytics: true },
    }),
    db().facility.findMany({ where: { slug: scope.facilitySlug }, orderBy: { name: "asc" }, select: { slug: true, name: true } }),
  ]);
  const summary = summarizeAnalytics(versions);
  return <section className="reports">
    <h1>Analitik laporan</h1>
    <p>Sumber data: versi laporan yang diterima Dinas Kesehatan.</p>
    <FilterBar action="/laporan/analitik">
      <label>Puskesmas<select name="facility" defaultValue={scope.facilitySlug ?? facility}>
        {!scope.facilitySlug && <option value="">Semua puskesmas</option>}
        {facilities.map(item => <option key={item.slug} value={item.slug}>{item.name}</option>)}
      </select></label>
      <label>Periode<input type="month" name="period" defaultValue={period} /></label>
      <Button>Terapkan</Button><Link href="/laporan/analitik">Reset filter</Link>
    </FilterBar>
    {!summary.available ? <p>{versions.length ? "Laporan diterima belum memiliki rekap analitik." : "Belum ada laporan diterima untuk filter ini."}</p> : <>
      <dl className="grid gap-4 sm:grid-cols-3">
        <MetricCard label="Versi dengan rekap" value={summary.available} />
        <MetricCard label="Kunjungan" value={summary.visits} />
        <MetricCard label="Total pasien unik per versi" value={summary.patients} />
      </dl>
      <p className="mt-4">Pasien yang muncul di beberapa periode atau fasilitas dapat terhitung lebih dari sekali.</p>
      {summary.first && summary.last && <p>Rentang data sumber {summary.first} hingga {summary.last}.</p>}
      {summary.available < versions.length && <p>{versions.length - summary.available} versi belum memiliki rekap.</p>}
      {summary.notes.map(note => <p key={note}>{note}</p>)}
      <div className="my-6 grid gap-4 lg:grid-cols-2">
        {Object.entries(metrics).map(([key, title]) => <MetricBreakdown key={key} title={title}
          rows={Object.entries(summary.charts[key] ?? {}).sort((a, b) => key === "daily" ? a[0].localeCompare(b[0]) : b[1] - a[1])}
          limit={key === "diseases" || key === "icd9" ? 10 : undefined} />)}
        <MetricBreakdown title="Kode ICD-10" rows={Object.entries(summary.icd10).sort((a, b) => b[1] - a[1])} limit={10} />
      </div>
      {summary.unmapped > 0 && <p>{summary.unmapped} kode diagnosis belum terpetakan.</p>}
      {Object.entries(summary.quality).map(([section, data]) => <section key={section} className="my-6">
        <h2 className="text-lg font-semibold">{section === "audit" ? "Audit rekam medis" : "Kelengkapan data"}</h2>
        <p>{data.total} rekam medis · {data.missing} versi tanpa indikator</p>
        {data.fields.size > 0 && <DataTable caption={section === "audit" ? "Indikator audit" : "Indikator kelengkapan"}
          columns={["Indikator", "Lengkap", "Tidak lengkap", "Tidak berlaku", "Tidak dapat dinilai", "Kelengkapan"]}>
          {[...data.fields].map(([label, values]) => <tr key={label}><th scope="row">{label.replaceAll("_", " ")}</th>
            {values.map((value, index) => <td key={index}>{value}</td>)}
            <td>{values[0] + values[1] ? (100 * values[0] / (values[0] + values[1])).toLocaleString("id-ID", { maximumFractionDigits: 1 }) + "%" : "—"}</td>
          </tr>)}
        </DataTable>}
      </section>)}
    </>}
  </section>;
}
