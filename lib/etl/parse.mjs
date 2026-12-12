import { DatabaseSync } from "node:sqlite";
import { open } from "node:fs/promises";
import { summarizeRegions } from "./regions.mjs";
import { scan, InvalidArchive } from "./reader.mjs";

const [path, period, facility, extension] = process.argv.slice(2);
const db = new DatabaseSync(path + ".sqlite");
const send = (message) => process.stdout.write(JSON.stringify(message) + "\n");
const refs = {
  sexes: ["sex_id", "kelamin"],
  villages: ["village_id", "desa"],
  groupages: ["groupage_id", "kelompok_umur"],
  groupvisits: ["groupvisit_id", "kelompok_kunjungan"],
  typepatients: ["typepatient_id", "jenis"],
  units: ["unit_id", "unit"],
};
const normalize = (name) =>
  name
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^(?:uptd?-)?puskesmas-/, "")
    .replace(/-2$/, "-ii")
    .replace(/-1$/, "-i");
function counts(query, ...args) {
  const entries = Object.create(null);
  let categories = 0;
  for (const row of db.prepare(query).iterate(...args)) {
    if (++categories > 20000)
      throw new InvalidArchive("Terlalu banyak kategori pada arsip.");
    entries[row.label] = row.n;
  }
  return entries;
}
async function parse() {
  const file = await open(path);
  const { buffer } = await file.read(Buffer.alloc(2), 0, 2, 0);
  await file.close();
  const gzip = extension === "gz" || buffer.readUInt16BE() === 0x1f8b;
  db.exec(
    "PRAGMA cache_size=-1024; PRAGMA temp_store=FILE; PRAGMA journal_mode=OFF; BEGIN; CREATE TABLE visits(id TEXT PRIMARY KEY,patient TEXT,day TEXT,sexes TEXT,villages TEXT,groupages TEXT,groupvisits TEXT,typepatients TEXT,units TEXT); CREATE TABLE labels(kind TEXT,id TEXT,label TEXT,PRIMARY KEY(kind,id)); CREATE TABLE codes(id TEXT PRIMARY KEY,code TEXT); CREATE TABLE diagnoses(visit TEXT,code TEXT);",
  );
  const visit = db.prepare("INSERT INTO visits VALUES (?,?,?,?,?,?,?,?,?)");
  const label = db.prepare("INSERT INTO labels VALUES(?,?,?)");
  const code = db.prepare("INSERT INTO codes VALUES(?,?)");
  let origins = 0,
    visits = 0;
  const handlers = {
    healthcenters(row) {
      if (++origins !== 1 || normalize(row.puskesmas ?? "") !== facility)
        throw new InvalidArchive(
          "Puskesmas dalam berkas tidak sesuai dengan pilihan Anda.",
        );
    },
    visits(row) {
      if (!row.tanggal?.startsWith(period + "-")) return;
      const date = row.tanggal.slice(0, 10);
      if (
        !row.id ||
        !/^\d{4}-\d{2}-\d{2}$/.test(date) ||
        new Date(date).toISOString().slice(0, 10) !== date
      )
        throw new InvalidArchive("Tanggal atau nomor kunjungan tidak valid.");
      visit.run(
        row.id,
        row.patient_id || null,
        date,
        ...Object.values(refs).map(([field]) => row[field] || null),
      );
      visits++;
    },
    diseases(row) {
      const pattern = /^[A-Z][0-9]{2}(?:\.[0-9A-Z]{1,2})?$/;
      const value = [row.icdx, row.id]
        .map((s) => s?.trim().toUpperCase())
        .find((s) => s && pattern.test(s));
      if (row.id && value) code.run(row.id, value);
    },
  };
  for (const [kind, [, field]] of Object.entries(refs))
    handlers[kind] = (row) => {
      const name = kind === "units" ? row.unit || row.klaster : row[field];
      if (row.id && name) label.run(kind, row.id, name.slice(0, 120));
    };
  const schemas = await scan(path, gzip, handlers);
  if (
    !origins ||
    !["id", "tanggal", "patient_id"].every((c) =>
      schemas.get("visits")?.includes(c),
    )
  )
    throw new InvalidArchive(
      "Data kunjungan SIMPUS atau identitas puskesmas tidak ditemukan.",
    );
  if (!visits)
    throw new InvalidArchive(
      "Tidak ada kunjungan pada periode yang dipilih. Periksa bulan laporan.",
    );
  send({ stage: 3 });
  const diagnosis = db.prepare(
    "INSERT INTO diagnoses SELECT visits.id,coalesce(codes.code,?) FROM visits LEFT JOIN codes ON codes.id=? WHERE visits.id=?",
  );
  await scan(path, gzip, {
    diagnosis(row) {
      const key = row.disease_id?.trim().toUpperCase();
      diagnosis.run(
        /^[A-Z][0-9]{2}(?:\.[0-9A-Z]{1,2})?$/.test(key) ? key : null,
        row.disease_id || null,
        row.visit_id || null,
      );
    },
  });
  db.exec("CREATE INDEX by_visit ON diagnoses(visit); COMMIT");
  const charts = {
    daily: counts(
      "SELECT day label,count(*) n FROM visits GROUP BY day ORDER BY day",
    ),
  };
  for (const kind of Object.keys(refs)) {
    const aggregate =
      kind === "villages" ? "count(distinct patient)" : "count(*)";
    charts[kind] = counts(
      "SELECT coalesce(l.label,'Belum tercatat') label," +
        aggregate +
        " n FROM visits v LEFT JOIN labels l ON l.kind=? AND l.id=v." +
        kind +
        " GROUP BY 1",
      kind,
    );
  }
  const icd = counts(
    "SELECT code label,count(*) n FROM diagnoses WHERE code IS NOT NULL GROUP BY code ORDER BY n DESC,code",
  );
  charts.diseases = Object.fromEntries(
    Object.entries(icd)
      .filter(([key]) => !key.startsWith("Z"))
      .slice(0, 10),
  );
  const indicators = {};
  for (const [key, field] of Object.entries({
    patient_id: "patient",
    sex_id: "sexes",
    unit_id: "units",
    tanggal: "day",
    disease_id:
      "(SELECT code FROM diagnoses WHERE visit=visits.id AND code IS NOT NULL LIMIT 1)",
  })) {
    const complete = db
      .prepare("SELECT count(" + field + ") n FROM visits")
      .get().n;
    indicators[key] = {
      complete,
      incomplete: visits - complete,
      not_applicable: 0,
      not_assessable: 0,
    };
  }
  const totals = db
    .prepare(
      "SELECT count(distinct patient) patients,min(day) first,max(day) last FROM visits",
    )
    .get();
  send({
    analytics: {
      ...totals,
      visits,
      charts,
      ...summarizeRegions(db),
      icd10: {
        counts: icd,
        unmapped: db
          .prepare("SELECT count(*) n FROM diagnoses WHERE code IS NULL")
          .get().n,
      },
      audit: { total_records: visits, indicators },
      data_quality: { total_records: visits, completeness: indicators },
    },
  });
}
try {
  await parse();
} catch (error) {
  send({
    error:
      error instanceof InvalidArchive
        ? error.message
        : "Berkas SIMPUS gagal dibaca. Periksa keutuhan arsip dan format ekspor.",
  });
} finally {
  db.close();
}
