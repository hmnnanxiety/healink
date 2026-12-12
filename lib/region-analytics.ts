import "server-only";
import villages from "./etl/kulon-progo.json";

export type Counts = { visits: number; patients: number };
export type RegionTotals = Counts & {
  sexes: Record<string, number>;
  payers: Record<string, number>;
};
export type Region = {
  code: string;
  name: string;
  district: string;
  totals: RegionTotals;
  diagnoses: Record<string, Counts>;
  suppressed: string[];
};

const record = (value: unknown): Record<string, unknown> =>
  value && typeof value === "object" && !Array.isArray(value)
    ? (value as Record<string, unknown>)
    : {};
const count = (value: unknown) =>
  typeof value === "number" && Number.isFinite(value) && value > 0 ? value : 0;

export function summarizeRegions(versions: { analytics: unknown }[]) {
  const entries = [
    ...villages,
    { code: "outside", name: "Luar Wilayah", district: "" },
    { code: "unknown", name: "Belum Tercatat", district: "" },
  ];
  const regions: Region[] = entries.map((entry) => ({
    ...entry,
    totals: { visits: 0, patients: 0, sexes: {}, payers: {} },
    diagnoses: {},
    suppressed: [],
  }));
  const codes = new Set<string>();
  let legacy = 0,
    available = 0;
  for (const { analytics } of versions) {
    if (!analytics) continue;
    const data = record(analytics);
    if (!data.diagnosisByVillage || !data.villageTotals) {
      legacy++;
      continue;
    }
    available++;
    const totals = record(data.villageTotals);
    const diagnoses = record(data.diagnosisByVillage);
    for (const region of regions) {
      const total = record(totals[region.code]);
      region.totals.visits += count(total.visits);
      region.totals.patients += count(total.patients);
      for (const key of ["sexes", "payers"] as const)
        for (const [label, n] of Object.entries(record(total[key]))) {
          if (Object.hasOwn(Object.prototype, label)) continue;
          region.totals[key][label] =
            (region.totals[key][label] ?? 0) + count(n);
        }
      for (const [code, raw] of Object.entries(
        record(diagnoses[region.code]),
      )) {
        if (!/^[A-Y][0-9]{2}(?:\.[0-9A-Z]{1,2})?$/.test(code)) continue;
        codes.add(code);
        const pair = record(raw);
        const patients = count(pair.patients);
        // Apply the threshold per facility and month before combining reports.
        if (patients < 10) {
          if (!region.suppressed.includes(code)) region.suppressed.push(code);
          continue;
        }
        const visible = (region.diagnoses[code] ??= { visits: 0, patients: 0 });
        visible.visits += count(pair.visits);
        visible.patients += patients;
      }
    }
  }
  return { regions, codes: [...codes].sort(), legacy, available };
}
