import villages from "./kulon-progo.json" with { type: "json" };
import { InvalidArchive } from "./reader.mjs";

const normalizeName = (value) =>
  value
    .normalize("NFKD")
    .replace(/\p{M}/gu, "")
    .toUpperCase()
    .replace(/^(?:KALURAHAN|KELURAHAN|DESA)\s+/, "")
    .replace(/[^A-Z0-9]/g, "");
const locations = new Map();
for (const village of villages) {
  const name = normalizeName(village.name);
  const matches = locations.get(name) ?? [];
  matches.push(village.code);
  locations.set(name, matches);
}
function regionFor(label) {
  const name = normalizeName(label.trim());
  const matches = locations.get(name);
  if (matches?.length === 1) return matches[0];
  if (
    !name ||
    matches ||
    /^(?:0+|NULL|TIDAKDIKETAHUI|TIDAKTERCATAT|BELUMTERCATAT|TIDAKDIISI|TIDAKADA)$/.test(
      name,
    )
  )
    return "unknown";
  return "outside";
}

export function summarizeRegions(db) {
  db.exec(`
    CREATE TEMP TABLE regions(id TEXT PRIMARY KEY, area TEXT);

  `);
  const register = db.prepare("INSERT INTO regions VALUES (?,?)");
  for (const { id, label } of db
    .prepare("SELECT id,label FROM labels WHERE kind='villages'")
    .iterate())
    register.run(id, regionFor(label));
  db.exec(`
    CREATE TEMP TABLE regional_visits AS
      SELECT v.id, v.patient, coalesce(r.area,'unknown') area,
        coalesce(s.label,'Belum tercatat') sex, coalesce(p.label,'Belum tercatat') payer
      FROM visits v
      LEFT JOIN regions r ON r.id=v.villages
      LEFT JOIN labels s ON s.kind='sexes' AND s.id=v.sexes
      LEFT JOIN labels p ON p.kind='typepatients' AND p.id=v.typepatients;
    CREATE UNIQUE INDEX regional_visit_id ON regional_visits(id);
  `);
  const villageTotals = Object.create(null);
  const diagnosisByVillage = Object.create(null);
  let size = 0;
  const grouped = db.prepare(`
    SELECT area, '' code, count(*) visits, count(DISTINCT patient) patients
    FROM regional_visits GROUP BY area
    UNION ALL
    SELECT r.area, d.code, count(DISTINCT r.id), count(DISTINCT r.patient)
    FROM regional_visits r JOIN diagnoses d ON d.visit=r.id
    WHERE d.code IS NOT NULL AND d.code NOT LIKE 'Z%'
    GROUP BY r.area,d.code
  `);
  for (const { area, code, visits, patients } of grouped.iterate()) {
    if (++size > 50000)
      throw new InvalidArchive(
        "Terlalu banyak kelompok diagnosis dan wilayah pada arsip.",
      );
    const row = { visits, patients };
    if (code) (diagnosisByVillage[area] ??= Object.create(null))[code] = row;
    else
      villageTotals[area] = {
        ...row,
        sexes: Object.create(null),
        payers: Object.create(null),
      };
  }
  for (const [column, key] of [
    ["sex", "sexes"],
    ["payer", "payers"],
  ]) {
    for (const { area, label, visits } of db
      .prepare(
        `SELECT area, ${column} label, count(*) visits FROM regional_visits GROUP BY area,${column}`,
      )
      .iterate()) {
      villageTotals[area][key][label] = visits;
    }
  }
  return { villageTotals, diagnosisByVillage };
}
