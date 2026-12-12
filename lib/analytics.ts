export const metrics = {
  daily: "Kunjungan harian",
  groupvisits: "Kategori kunjungan",
  villages: "Pasien per desa",
  sexes: "Jenis kelamin",
  groupages: "Kelompok umur",
  typepatients: "Kepesertaan",
  diseases: "Diagnosis terbanyak (Non-Z)",
  icd9: "Tindakan ICD-9 terbanyak",
  units: "Kunjungan per layanan",
};

const object = (value: unknown): Record<string, unknown> =>
  value && typeof value === "object" && !Array.isArray(value)
    ? (value as Record<string, unknown>)
    : {};
const count = (value: unknown) =>
  typeof value === "number" && Number.isFinite(value) ? value : 0;

export function summarizeAnalytics(versions: { analytics: unknown }[]) {
  const charts: Record<string, Record<string, number>> = Object.create(null);
  const icd10: Record<string, number> = Object.create(null);
  const notes = new Set<string>();
  let visits = 0,
    patients = 0,
    unmapped = 0,
    available = 0;
  let first: string | null = null,
    last: string | null = null;
  const quality = {
    audit: { total: 0, missing: 0, fields: new Map<string, number[]>() },
    data_quality: { total: 0, missing: 0, fields: new Map<string, number[]>() },
  };
  function add(destination: Record<string, number>, source: unknown) {
    for (const [label, value] of Object.entries(object(source))) {
      if (typeof value === "number")
        destination[label] = (destination[label] ?? 0) + count(value);
    }
  }

  for (const version of versions) {
    const row = object(version.analytics);
    if (version.analytics && typeof version.analytics === "object") available++;
    visits += count(row.visits);
    patients += count(row.patients);
    if (
      typeof row.first === "string" &&
      row.first &&
      (!first || row.first < first)
    )
      first = row.first;
    if (typeof row.last === "string" && row.last && (!last || row.last > last))
      last = row.last;
    if (typeof row.coverage_note === "string" && row.coverage_note)
      notes.add(row.coverage_note);
    for (const metric of Object.keys(metrics)) {
      const values = object(row.charts)[metric];
      if (Object.keys(object(values)).length)
        add((charts[metric] ??= Object.create(null)), values);
    }
    const diagnosis = object(row.icd10);
    add(icd10, diagnosis.counts);
    unmapped += count(diagnosis.unmapped);
    for (const section of ["audit", "data_quality"] as const) {
      const data = object(row[section]);
      const summary = quality[section];
      if (!Object.keys(data).length) {
        summary.missing++;
        continue;
      }
      summary.total += count(data.total_records);
      const fields = object(
        data[section === "audit" ? "indicators" : "completeness"],
      );
      for (const [label, payload] of Object.entries(fields)) {
        const values = object(payload);
        const totals = summary.fields.get(label) ?? [0, 0, 0, 0];
        ["complete", "incomplete", "not_applicable", "not_assessable"].forEach(
          (key, i) => {
            totals[i] += count(values[key]);
          },
        );
        summary.fields.set(label, totals);
      }
    }
  }
  return {
    visits,
    patients,
    first,
    last,
    notes: [...notes],
    available,
    charts,
    icd10,
    unmapped,
    quality,
  };
}
