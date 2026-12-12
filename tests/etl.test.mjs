import { test } from "node:test";
import assert from "node:assert/strict";
import { mkdtemp, writeFile, rm } from "node:fs/promises";
import { join } from "node:path";
import { tmpdir } from "node:os";
import { gzipSync } from "node:zlib";
import { execFileSync } from "node:child_process";

test("SIMPUS: extended inserts, period filter, gzip detection and invalid archives", async (t) => {
  const dir = await mkdtemp(join(tmpdir(), "healink-test-"));
  t.after(() => rm(dir, { force: true, recursive: true }));
  const table = (name, fields, rows) =>
    "CREATE TABLE " +
    name +
    " (" +
    fields.map((key) => "`" + key + "` TEXT").join(",") +
    ");\nINSERT INTO " +
    name +
    " VALUES " +
    rows +
    ";\n";
  const sql =
    table("healthcenters", ["puskesmas"], "('Puskesmas Kokap II')") +
    table(
      "visits",
      ["id", "tanggal", "patient_id", "village_id", "sex_id", "typepatient_id"],
      "(1,'2026-08-01',7,1,1,1),(2,'2026-07-31',9,1,1,1),(3,'2026-08-01',7,2,1,1)",
    ) +
    table(
      "villages",
      ["id", "desa"],
      "(1,' KALURAHAN PALIHAN '),(2,'Palihan')",
    ) +
    table("sexes", ["id", "kelamin"], "(1,'Laki-laki')") +
    table("typepatients", ["id", "jenis"], "(1,'BPJS')") +
    table(
      "diagnosis",
      ["visit_id", "disease_id", "note"],
      Array(25000).fill("(1,'I10','a),(b')").join(",") +
        ",(2,'A01','test'),(3,'I10','test')",
    );
  for (const [i, data] of [
    sql,
    gzipSync(sql),
    "invalid",
    gzipSync(sql).subarray(0, -10),
  ].entries()) {
    const path = join(dir, String(i));
    await writeFile(path, data);
    const output = execFileSync(
      process.execPath,
      ["lib/etl/parse.mjs", path, "2026-08", "kokap-ii", "sql"],
      { encoding: "utf8" },
    );
    const result = JSON.parse(output.trim().split("\n").at(-1));
    if (i < 2) {
      assert.equal(result.analytics.visits, 2);
      assert.deepEqual(result.analytics.icd10.counts, { I10: 25001 });
      const palihan = "34.01.01.2003";
      assert.deepEqual(result.analytics.diagnosisByVillage[palihan], {
        I10: { visits: 2, patients: 1 },
      });
      assert.deepEqual(result.analytics.villageTotals[palihan], {
        visits: 2,
        patients: 1,
        sexes: { "Laki-laki": 2 },
        payers: { BPJS: 2 },
      });
    } else assert.ok(result.error);
  }
});
