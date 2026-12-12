import "./regional-dashboard.css";
import diagnosisNames from "@/lib/icd10-names.json";
import { requireUser } from "@/lib/auth";
import { FacilityFilter } from "@/components/auth-controls";
import Link from "next/link";
import { db } from "@/lib/db";
import { reportScope } from "@/lib/reports";
import { metrics, summarizeAnalytics } from "@/lib/analytics";
import { clinicalName } from "@/lib/clinical-name";
import { indicatorName } from "@/lib/indicator-name";
import { summarizeRegions } from "@/lib/region-analytics";
import { Button as OutlineButton } from "./ui/button";
import { RegionMap } from "./region-map";
import { MetricCard, MetricBreakdown } from "./analytics";
import { ClinicalChart, ExportSummary } from "./export-summary";
import { Button, DataTable, FilterBar } from "./ui";
const dashboards = {
  ringkasan: { title: "Ringkasan Kunjungan", keys: ["daily", "groupvisits"] },
  pasien: {
    title: "Profil Pasien",
    keys: ["sexes", "groupages", "typepatients"],
  },
  wilayah: { title: "Sebaran Wilayah", keys: ["villages"] },
  layanan: { title: "Penyakit & Layanan", keys: ["diseases", "icd9", "units"] },
  mutu: { title: "Program & Mutu", keys: [] },
  semua: { title: "Analitik laporan", keys: Object.keys(metrics) },
};
export async function ClinicalDashboard({
  section,
  searchParams,
}: PageProps<"/laporan/analitik"> & { section: keyof typeof dashboards }) {
  const user = await requireUser();
  const scope = await reportScope(),
    params = await searchParams;
  const period =
    typeof params.period === "string" &&
    /^\d{4}-(0[1-9]|1[0-2])$/.test(params.period)
      ? params.period
      : "";
  const facility =
    typeof params.facility === "string" ? params.facility.slice(0, 100) : "";
  const [versions, facilities] = await Promise.all([
    db().reportVersion.findMany({
      where: {
        status:
          user.role === "dinkes"
            ? "accepted"
            : { in: ["ready", "review", "accepted"] },
        report: {
          ...scope,
          ...(period && { period }),
          ...(facility && { facility: { slug: facility } }),
        },
      },
      orderBy: { id: "desc" },
      ...(section === "wilayah" && { distinct: ["reportId" as const] }),
      select: { analytics: true, status: true },
    }),
    db().facility.findMany({
      where: { slug: scope.facilitySlug },
      orderBy: { name: "asc" },
      select: { slug: true, name: true },
    }),
  ]);
  const geography = section === "wilayah" ? summarizeRegions(versions) : null;
  const dateFormat = new Intl.DateTimeFormat("id-ID", {
    dateStyle: "long",
    timeZone: "Asia/Jakarta",
  });
  function dateLabel(value: string) {
    const day = new Date(value);
    return section === "wilayah" && Number.isFinite(day.getTime())
      ? dateFormat.format(day)
      : value;
  }
  const source = versions.some((v) => v.status !== "accepted")
    ? "Termasuk laporan yang belum disahkan Dinkes"
    : "Laporan diterima Dinkes";
  const summary = summarizeAnalytics(versions),
    dashboard = dashboards[section],
    path = section === "semua" ? "/laporan/analitik" : "/" + section;
  const groups = dashboard.keys.map((key) => ({
    key,
    title: metrics[key as keyof typeof metrics],
    rows: Object.entries(summary.charts[key] ?? {}).sort((a, b) =>
      key === "daily" ? a[0].localeCompare(b[0]) : b[1] - a[1],
    ),
  }));
  if (section === "layanan" || section === "semua")
    groups.push({
      key: "icd10",
      title: "Diagnosis menurut kode ICD-10",
      rows: Object.entries(summary.icd10).sort((a, b) => b[1] - a[1]),
    });
  const quality =
    section === "mutu" || section === "semua"
      ? Object.entries(summary.quality)
      : [];
  const categories = [
    "Lengkap",
    "Tidak lengkap",
    "Tidak berlaku",
    "Tidak dapat dinilai",
  ];
  const exportRows: (string | number)[][] = [
    ["Bagian", "Kategori", "Jumlah"],
    ["Ringkasan", "Kunjungan", summary.visits],
    ["Ringkasan", "Pasien unik per laporan", summary.patients],
  ];
  for (const group of groups)
    for (const [label, n] of group.rows)
      exportRows.push([group.title, clinicalName(label), n]);
  for (const [section, data] of quality)
    for (const [field, values] of data.fields)
      values.forEach((n, i) =>
        exportRows.push([
          section === "audit" ? "Audit rekam medis" : "Kelengkapan data",
          indicatorName(field) + " · " + categories[i],
          n,
        ]),
      );
  return (
    <section
      className={
        section === "wilayah" ? "reports regional-dashboard" : "reports"
      }
    >
      <header>
        <div>
          {section !== "wilayah" && (
            <p className="helper">Kabupaten Kulon Progo</p>
          )}
          <h1>{dashboard.title}</h1>
          {versions.length > 0 && <p>{source}</p>}
        </div>
        {section === "wilayah" && summary.available > 0 && (
          <ExportSummary title={dashboard.title} rows={exportRows} />
        )}
      </header>
      <FilterBar action={path}>
        <FacilityFilter
          key={scope.facilitySlug ?? facility}
          facilities={facilities}
          initial={scope.facilitySlug ?? facility}
          locked={Boolean(scope.facilitySlug)}
        />
        <label htmlFor="period">
          Periode
          <input
            key={period}
            id="period"
            name="period"
            type="month"
            defaultValue={period}
          />
        </label>
        <Button>Terapkan</Button>
        <OutlineButton asChild variant="outline">
          <Link className="no-underline!" href={path}>
            Reset filter
          </Link>
        </OutlineButton>
      </FilterBar>
      {!summary.available ? (
        <p className="portal-panel" role="status">
          {versions.length
            ? "Laporan diterima belum memiliki rekap analitik."
            : "Belum ada laporan untuk filter ini. Pilih periode lain atau periksa status laporan."}
        </p>
      ) : (
        <>
          {section !== "wilayah" && (
            <ExportSummary title={dashboard.title} rows={exportRows} />
          )}
          <dl className="grid gap-4 sm:grid-cols-3">
            <MetricCard
              detail={section === "wilayah" ? undefined : source}
              label="Laporan dengan rekap"
              value={summary.available}
            />
            <MetricCard
              detail={section === "wilayah" ? undefined : source}
              label="Kunjungan"
              value={summary.visits}
            />
            <MetricCard
              detail={section === "wilayah" ? undefined : source}
              label="Pasien unik per laporan"
              value={summary.patients}
            />
          </dl>
          {geography && !geography.available && geography.legacy > 0 && (
            <p className="portal-panel" role="status">
              Laporan lama belum memuat rincian lokasi untuk peta. Unggah ulang
              berkas SIMPUS yang sama pada fasilitas dan periode asal. Rekap
              pasien per desa tetap tersedia di bawah.
            </p>
          )}
          {geography && geography.available > 0 && (
            <RegionMap
              key={facility + ":" + period + ":" + geography.available}
              regions={geography.regions}
              codes={geography.codes}
              names={Object.fromEntries(
                geography.codes.map((code) => [
                  code,
                  (diagnosisNames as Record<string, string>)[code] ?? "—",
                ]),
              )}
              hasLegacy={geography.legacy > 0}
            />
          )}

          <p className="helper">
            {summary.available > 1 &&
              "Pasien yang muncul di beberapa laporan dapat terhitung lebih dari sekali."}
            {summary.first &&
              summary.last &&
              " Rentang data: " +
                dateLabel(summary.first) +
                " hingga " +
                dateLabel(summary.last) +
                "."}
          </p>
          {summary.available < versions.length && (
            <p>
              {(versions.length - summary.available).toLocaleString("id-ID")}{" "}
              laporan belum memiliki rekap.
            </p>
          )}
          {summary.notes.map((note) => (
            <p key={note}>{note}</p>
          ))}
          {(section !== "wilayah" || !geography?.available) &&
            groups.length > 0 && (
              <div className="grid gap-4 lg:grid-cols-2">
                {groups.map((group) => (
                  <MetricBreakdown
                    key={group.key}
                    title={group.title}
                    rows={group.rows}
                    limit={
                      ["diseases", "icd9", "icd10"].includes(group.key)
                        ? 10
                        : undefined
                    }
                  />
                ))}
                {groups.every((g) => !g.rows.length) && (
                  <p>
                    Rincian untuk bagian ini belum tersedia pada laporan
                    terpilih.
                  </p>
                )}
              </div>
            )}
          {(section === "layanan" || section === "semua") &&
            summary.unmapped > 0 && (
              <p>
                {summary.unmapped.toLocaleString("id-ID")} kode diagnosis belum
                terpetakan.
              </p>
            )}
          {quality.map(([section, data]) => (
            <section key={section} className="portal-panel grid gap-4">
              <h2>
                {section === "audit" ? "Audit rekam medis" : "Kelengkapan data"}
              </h2>
              <p>
                {data.total.toLocaleString("id-ID")} rekam medis ·{" "}
                {data.missing.toLocaleString("id-ID")} laporan tanpa indikator
              </p>
              {data.fields.size > 0 && (
                <>
                  <ClinicalChart
                    rows={[...data.fields]
                      .slice(0, 10)
                      .map(([label, values]) => [
                        indicatorName(label),
                        values[0],
                      ])}
                  />
                  <p>
                    Grafik menunjukkan jumlah rekam medis lengkap per indikator.
                  </p>
                  <DataTable
                    caption="Rincian indikator mutu"
                    columns={["Indikator", ...categories, "Kelengkapan"]}
                  >
                    {[...data.fields].map(([label, values]) => (
                      <tr key={label}>
                        <th scope="row">{indicatorName(label)}</th>
                        {values.map((n, i) => (
                          <td key={i}>{n.toLocaleString("id-ID")}</td>
                        ))}
                        <td>
                          {values[0] + values[1]
                            ? (
                                values[0] /
                                (values[0] + values[1])
                              ).toLocaleString("id-ID", {
                                style: "percent",
                                maximumFractionDigits: 1,
                              })
                            : "—"}
                        </td>
                      </tr>
                    ))}
                  </DataTable>
                </>
              )}
            </section>
          ))}
        </>
      )}
    </section>
  );
}
