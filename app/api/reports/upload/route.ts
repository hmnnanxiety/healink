import { createHash } from "node:crypto";
import { createWriteStream } from "node:fs";
import { mkdtemp, rm } from "node:fs/promises";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { spawn } from "node:child_process";
import { createInterface } from "node:readline";
import { once } from "node:events";
import { Readable, Transform } from "node:stream";
import { pipeline } from "node:stream/promises";
import { getUser } from "@/lib/auth";
import { db } from "@/lib/db";
import type { Prisma } from "@/generated/prisma/client";

type Analytics = Prisma.InputJsonObject & {
  visits: number;
  icd10: { counts: Record<string, number> };
};
class UploadError extends Error {}
async function parse(
  file: string,
  period: string,
  facility: string,
  extension: string,
  signal: AbortSignal,
  send: (data: object) => void,
) {
  const child = spawn(
    process.execPath,
    [
      "--max-old-space-size=14",
      "--max-semi-space-size=1",
      "--optimize-for-size",
      "--lite-mode",
      join(process.cwd(), "lib/etl/parse.mjs"),
      file,
      period,
      facility,
      extension,
    ],
    { windowsHide: true, stdio: ["ignore", "pipe", "ignore"] },
  );
  const stopped = once(child, "close");
  const stop = () => {
    child.kill();
  };
  signal.addEventListener("abort", stop, { once: true });
  let analytics: Analytics | undefined;
  try {
    for await (const line of createInterface({ input: child.stdout })) {
      const event = JSON.parse(line);
      if (event.error) throw new UploadError(event.error);
      if (event.stage === 3) send({ stage: 3 });
      if (event.analytics) analytics = event.analytics;
    }
    const [code] = await stopped;
    if (code !== 0 || !analytics)
      throw new UploadError(
        "Pembacaan terhenti. Periksa arsip SIMPUS dan coba lagi.",
      );
    return analytics;
  } finally {
    signal.removeEventListener("abort", stop);
    if (child.exitCode === null) stop();
    await stopped;
  }
}

export async function POST(request: Request) {
  const user = await getUser();
  if (!user)
    return Response.json(
      { error: "Sesi masuk berakhir. Masuk kembali untuk mengunggah." },
      { status: 401 },
    );
  const url = new URL(request.url);
  const facility = url.searchParams.get("facility") ?? "";
  const period = url.searchParams.get("period") ?? "";
  const extension = url.searchParams.get("ext") ?? "";
  const fail = (error: string, status = 400) =>
    Response.json({ error }, { status });
  if (
    request.headers.get("x-healink-upload") !== "1" ||
    !["petugas", "admin"].includes(user.role) ||
    (user.role === "petugas" && user.facilitySlug !== facility)
  )
    return fail("Anda tidak dapat mengunggah untuk puskesmas ini.", 403);
  if (
    !(await db().facility.findFirst({
      where: { slug: facility, active: true },
    }))
  )
    return fail("Pilih puskesmas yang aktif.");
  const today = new Intl.DateTimeFormat("sv-SE", {
    timeZone: "Asia/Jakarta",
    year: "numeric",
    month: "2-digit",
  }).format();
  if (!/^\d{4}-(0[1-9]|1[0-2])$/.test(period) || period > today)
    return fail("Periksa periode laporan.");
  if (!request.body || !["sql", "gz"].includes(extension))
    return fail("Pilih berkas .sql atau .sql.gz.");
  const cancel = new AbortController();
  const signal = AbortSignal.any([cancel.signal, request.signal]);
  const body = request.body;
  const response = new ReadableStream({
    async start(controller) {
      const send = (event: object) => {
        if (!signal.aborted)
          controller.enqueue(
            new TextEncoder().encode(JSON.stringify(event) + "\n"),
          );
      };
      let directory;
      try {
        directory = await mkdtemp(join(tmpdir(), "healink-"));
        const file = join(directory, "archive");
        const hash = createHash("sha256");
        let bytes = 0;
        const meter = new Transform({
          transform(chunk, encoding, done) {
            bytes += chunk.length;
            if (bytes > 16 * 1024 ** 3)
              return done(new UploadError("Ukuran berkas melebihi 16 GB."));
            hash.update(chunk);
            done(null, chunk);
          },
        });
        await pipeline(
          Readable.fromWeb(body as import("node:stream/web").ReadableStream),
          meter,
          createWriteStream(file, { flags: "wx", mode: 0o600 }),
          { signal },
        );
        signal.throwIfAborted();
        send({ stage: 2 });
        const analytics = await parse(
          file,
          period,
          facility,
          extension,
          signal,
          send,
        );
        signal.throwIfAborted();
        send({ stage: 4 });
        const checksum = hash.digest("hex");
        const savedVersion = await db().$transaction(async (tx) => {
          await tx.$executeRaw`INSERT INTO reports (facility,period) VALUES (${facility},${period}) ON CONFLICT (facility,period) DO NOTHING`;
          const [report] = await tx.$queryRaw<
            { id: bigint }[]
          >`SELECT id FROM reports WHERE facility=${facility} AND period=${period} FOR UPDATE`;
          const latest = await tx.reportVersion.findFirst({
            where: { reportId: report.id },
            orderBy: { id: "desc" },
            select: { id: true, status: true, checksum: true, analytics: true },
          });
          if (
            latest?.checksum === checksum &&
            ["ready", "review", "accepted"].includes(latest.status)
          ) {
            const previous = latest.analytics;
            const saved =
              previous &&
              typeof previous === "object" &&
              !Array.isArray(previous)
                ? previous
                : null;
            if (!saved?.diagnosisByVillage) {
              await tx.reportVersion.update({
                where: { id: latest.id },
                data: {
                  analytics: {
                    ...(saved ?? analytics),
                    diagnosisByVillage: analytics.diagnosisByVillage,
                    villageTotals: analytics.villageTotals,
                  },
                },
              });
            }
            return { id: latest.id, status: latest.status };
          }
          if (latest && !["failed", "revision"].includes(latest.status))
            throw new UploadError(
              "Periode ini sudah memiliki laporan. Buka riwayat untuk melihat statusnya.",
            );
          if (
            await tx.reportVersion.findUnique({
              where: { reportId_checksum: { reportId: report.id, checksum } },
            })
          )
            throw new UploadError(
              "Berkas ini sudah pernah diunggah. Pilih arsip yang sudah diperbaiki.",
            );
          signal.throwIfAborted();
          const version = await tx.reportVersion.create({
            data: {
              reportId: report.id,
              checksum,
              analytics,
              visits: analytics.visits,
              status: "ready",
            },
            select: { id: true, status: true },
          });
          signal.throwIfAborted();
          return version;
        });
        send({
          result: {
            id: String(savedVersion.id),
            status: savedVersion.status,
            period,
            visits: analytics.visits,
            codes: Object.keys(analytics.icd10.counts).length,
          },
        });
      } catch (error) {
        send({
          error:
            error instanceof UploadError
              ? error.message
              : "Unggahan gagal. Periksa arsip atau ruang penyimpanan dan coba kembali.",
        });
      } finally {
        if (directory)
          await rm(directory, { recursive: true, force: true, maxRetries: 3 });
        if (!cancel.signal.aborted) controller.close();
      }
    },
    cancel() {
      cancel.abort();
    },
  });
  return new Response(response, {
    headers: {
      "Content-Type": "application/x-ndjson",
      "Cache-Control": "no-store, no-transform",
      "X-Accel-Buffering": "no",
    },
  });
}
export const runtime = "nodejs";
