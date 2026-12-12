import { createReadStream } from "node:fs";
import { createGunzip } from "node:zlib";
import { createInterface } from "node:readline";
import { PassThrough, Transform } from "node:stream";
import { pipeline } from "node:stream/promises";

export class InvalidArchive extends Error {}
const invalid = () =>
  new InvalidArchive(
    "Struktur arsip SIMPUS tidak lengkap atau tidak dikenali.",
  );
const token = /\s*(?:'((?:[^'\\]|\\.|'')*)'|(NULL|-?\d+(?:\.\d+)?))\s*([,)])/iy;
function tuples(text, offset, columns, consume) {
  while (offset < text.length) {
    if (text[offset++] !== "(") throw invalid();
    const row = Object.create(null);
    for (let i = 0; i < columns.length; i++) {
      token.lastIndex = offset;
      const match = token.exec(text);
      if (!match || match[3] !== (i === columns.length - 1 ? ")" : ","))
        throw invalid();
      offset = token.lastIndex;
      row[columns[i]] = match[1] ?? (match[2] === "NULL" ? "" : match[2]);
    }
    consume(row);
    if (text[offset] === ";" && offset === text.length - 1) return;
    if (text[offset++] !== ",") throw invalid();
    while (text[offset] === " ") offset++;
  }
  throw invalid();
}

export async function scan(path, gzip, handlers) {
  // Keep extended INSERTs bounded before readline converts bytes to strings.
  const pending = Buffer.allocUnsafe(256 * 1024);
  let used = 0,
    bytes = 0,
    skip = false;
  const limit = new Transform({
    transform(chunk, encoding, done) {
      bytes += chunk.length;
      if (bytes > 64 * 1024 ** 3) return done(invalid());
      let start = 0;
      while (start < chunk.length) {
        const newline = chunk.indexOf(10, start);
        const end = newline < 0 ? chunk.length : newline + 1;
        while (!skip && start < end) {
          const n = chunk.copy(pending, used, start, end);
          used += n;
          start += n;
          if (used < 32768 || pending[used - 1] === 10) continue;
          const head = pending.toString("latin1", 0, Math.min(used, 8192));
          const insert =
            /^INSERT\s+INTO\s+\x60?(\w+)\x60?\s*(?:\([^)]+\)\s*)?VALUES\s*/i.exec(
              head,
            );
          if (insert && !Object.hasOwn(handlers, insert[1])) {
            skip = true;
            used = 0;
            break;
          }
          if (insert) {
            // Only split outside SQL strings, including backslash escapes.
            const prefix = insert[0].length;
            let quoted = false,
              split = 0;
            for (let i = prefix; i < used - 2; i++) {
              if (quoted && pending[i] === 92) {
                i++;
                continue;
              }
              if (pending[i] === 39) quoted = !quoted;
              if (
                !quoted &&
                pending[i] === 41 &&
                pending[i + 1] === 44 &&
                pending[i + 2] === 40
              )
                split = i + 1;
            }
            if (split) {
              this.push(Buffer.from(pending.subarray(0, split)));
              this.push(";\n");
              used = prefix + pending.copy(pending, prefix, split + 1, used);
            }
          }
          if (used === pending.length)
            return done(
              new InvalidArchive(
                "Baris data terlalu panjang. Gunakan ekspor standar SIMPUS.",
              ),
            );
        }
        start = end;
        if (newline >= 0) {
          if (used) this.push(Buffer.from(pending.subarray(0, used)));
          skip = false;
          used = 0;
        }
      }
      done();
    },
    flush(done) {
      if (used) this.push(pending.subarray(0, used));
      done();
    },
  });
  const output = new PassThrough();
  const lines = createInterface({ input: output, crlfDelay: Infinity });
  const finished = pipeline(
    createReadStream(path),
    gzip ? createGunzip() : new PassThrough(),
    limit,
    output,
  ).catch((error) => error);
  const schemas = new Map();
  let current;
  try {
    for await (const line of lines) {
      const create = /^CREATE TABLE (?:IF NOT EXISTS )?`?(\w+)`?/i.exec(line);
      if (create) {
        current = Object.hasOwn(handlers, create[1]) ? create[1] : undefined;
        if (current) {
          if (schemas.has(current)) throw invalid();
          schemas.set(current, []);
          for (const match of line
            .slice(create[0].length)
            .matchAll(/(?:\(|,)\s*`(\w+)`\s+\w+/g))
            schemas.get(current).push(match[1]);
          if (line.endsWith(";")) current = undefined;
        }
        continue;
      }
      if (current) {
        const field = /^\s*`(\w+)`/.exec(line);
        if (field) {
          const columns = schemas.get(current);
          if (columns.length >= 256 || columns.includes(field[1]))
            throw invalid();
          columns.push(field[1]);
        }
        if (/^\s*\)/.test(line)) current = undefined;
        continue;
      }
      const insert = /^INSERT\s+INTO\s+`?(\w+)`?/i.exec(line);
      if (!insert || !Object.hasOwn(handlers, insert[1])) continue;
      const prefix =
        /^INSERT\s+INTO\s+`?\w+`?\s*(?:\(([^)]+)\)\s*)?VALUES\s*/i.exec(line);
      const schema = schemas.get(insert[1]);
      if (!schema?.length || !prefix) throw invalid();
      const columns = prefix[1]
        ? prefix[1].split(",").map((s) => s.trim().replaceAll("`", ""))
        : schema;
      if (
        new Set(columns).size !== columns.length ||
        columns.some((c) => !schema.includes(c))
      )
        throw invalid();
      tuples(line.trimEnd(), prefix[0].length, columns, handlers[insert[1]]);
    }
    const error = await finished;
    if (error) throw error;
    return schemas;
  } finally {
    lines.close();
    output.destroy();
    await finished;
  }
}
