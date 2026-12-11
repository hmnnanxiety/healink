import { execFile } from "node:child_process";
import { createHash } from "node:crypto";
import { createReadStream } from "node:fs";
import { rm } from "node:fs/promises";
import { resolve } from "node:path";
import { fileURLToPath } from "node:url";
import { setTimeout as delay } from "node:timers/promises";
import { promisify } from "node:util";
import pg from "pg";
import nextEnv from "@next/env";

nextEnv.loadEnvConfig(process.cwd(), true);
const { DATABASE_URL, HEALINK_IMPORT_DIR, HEALINK_LARAVEL_DIR, HEALINK_PHP } = process.env;
if (!DATABASE_URL || !HEALINK_IMPORT_DIR || !HEALINK_LARAVEL_DIR || process.env.VERCEL) {
  throw new Error("Set DATABASE_URL, HEALINK_IMPORT_DIR, and HEALINK_LARAVEL_DIR locally.");
}

const client = new pg.Client({ connectionString: DATABASE_URL });
await client.connect();

async function processNext() {
  await client.query("BEGIN");
  let path;
  try {
    const { rows: [job] } = await client.query(`
      SELECT j.file_key, j.version_id, v.checksum, r.period, r.facility
      FROM import_jobs j JOIN report_versions v ON v.id = j.version_id
      JOIN reports r ON r.id = v.report_id
      ORDER BY j.version_id LIMIT 1 FOR UPDATE OF j SKIP LOCKED`);
    if (!job) { await client.query("COMMIT"); return false; }
    path = resolve(HEALINK_IMPORT_DIR, job.file_key + ".sql.gz");
    let result;
    try {
      const hash = createHash("sha256");
      for await (const chunk of createReadStream(path)) hash.update(chunk);
      if (hash.digest("hex") !== job.checksum) throw new Error("Checksum mismatch");
      const script = fileURLToPath(new URL("./laravel-etl.php", import.meta.url));
      const { stdout } = await promisify(execFile)(HEALINK_PHP || "php", [script, resolve(HEALINK_LARAVEL_DIR), path, job.period, job.facility], { timeout: 300_000, maxBuffer: 16 * 1024 ** 2 });
      result = JSON.parse(stdout);
    } catch {
      result = { error: "Pemrosesan terhenti. Silakan unggah kembali." };
    }
    await client.query(`UPDATE report_versions SET status = $1, visits = $2, analytics = $3, note = $4, updated_at = now()
      WHERE id = $5 AND status = 'processing'`, [
      result.error ? "failed" : "ready", result.visits ?? null, result.error ? null : JSON.stringify(result),
      result.error ?? result.coverage_note ?? null, job.version_id,
    ]);
    await client.query("DELETE FROM import_jobs WHERE version_id = $1", [job.version_id]);
    await client.query("COMMIT");
  } catch (error) {
    await client.query("ROLLBACK");
    throw error;
  }
  await rm(path, { force: true });
  return true;
}

try {
  if (process.argv.includes("--once")) await processNext();
  else while (true) if (!(await processNext())) await delay(1000);
} finally {
  await client.end();
}
