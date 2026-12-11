import { DataTable } from "./ui";

export function MetricCard({ label, value }: { label: string; value: number }) {
  return <div className="rounded-lg border p-4"><dt>{label}</dt><dd className="mt-2 text-3xl font-semibold tabular-nums">{value.toLocaleString("id-ID")}</dd></div>;
}

export function MetricBreakdown({ title, rows, limit }: { title: string; rows: [string, number][]; limit?: number }) {
  const shown = limit ? rows.slice(0, limit) : rows;
  const max = Math.max(1, ...shown.slice(0, 10).map(([, value]) => value));
  if (!shown.length) return null;
  return <section className="min-w-0 rounded-lg border p-4">
    <h2 className="mb-3 text-lg font-semibold">{title}</h2>
    <div aria-hidden="true" className="mb-4 grid gap-2">{shown.slice(0, 10).map(([label, value]) =>
      <div key={label}><div className="flex justify-between gap-2"><span>{label}</span><span>{value.toLocaleString("id-ID")}</span></div>
        <div className="h-2 rounded bg-[var(--tint)]"><div className="h-full rounded bg-[var(--focus)]" style={{ width: (100 * value / max) + "%" }} /></div>
      </div>)}</div>
    <details><summary className="cursor-pointer py-2">Lihat tabel data</summary>
      <DataTable caption={title} columns={["Kategori", "Jumlah"]}>{shown.map(([label, value]) =>
        <tr key={label}><th scope="row">{label}</th><td>{value.toLocaleString("id-ID")}</td></tr>)}</DataTable>
    </details>
  </section>;
}
