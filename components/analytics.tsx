import { ClinicalChart } from "./export-summary";
import { clinicalName } from "@/lib/clinical-name";
import { ClinicalLabel } from "./clinical-label";
import { DataTable } from "./ui";

export function MetricCard({ label, value }: { label: string; value: number }) {
  return (
    <div className="stat">
      <dt>{label}</dt>
      <dd className="mt-2 text-3xl font-semibold tabular-nums">
        {value.toLocaleString("id-ID")}
      </dd>
    </div>
  );
}

export function MetricBreakdown({
  title,
  rows,
  limit,
}: {
  title: string;
  rows: [string, number][];
  limit?: number;
}) {
  const shown = limit ? rows.slice(0, limit) : rows;
  if (!shown.length) return null;
  return (
    <section className="portal-panel min-w-0 grid gap-4">
      <h2 className="text-lg font-semibold">{title}</h2>
      <ClinicalChart
        rows={shown
          .slice(0, 10)
          .map(([label, value]) => [clinicalName(label), value])}
      />
      <p>
        Jumlah tertinggi pada rekap ini tercatat untuk{" "}
        {clinicalName(shown.reduce((a, b) => (a[1] >= b[1] ? a : b))[0])}.
      </p>
      <details>
        <summary className="cursor-pointer py-2">Lihat tabel data</summary>
        <DataTable caption={title} columns={["Kategori", "Jumlah"]}>
          {shown.map(([label, value]) => (
            <tr key={label}>
              <th scope="row">
                <ClinicalLabel label={label} />
              </th>
              <td>{value.toLocaleString("id-ID")}</td>
            </tr>
          ))}
        </DataTable>
      </details>
    </section>
  );
}
