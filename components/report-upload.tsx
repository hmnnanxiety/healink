"use client";
import { useState, useEffect, useRef } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import {
  CheckCircle2,
  Circle,
  FileArchive,
  UploadCloud,
  X,
} from "lucide-react";
import { Button } from "./ui/button";
import { Skeleton } from "./ui/skeleton";
import {
  Select,
  SelectTrigger,
  SelectValue,
  SelectContent,
  SelectItem,
} from "./ui/select";
import { changeReportStatus } from "@/app/(portal)/laporan/actions";

const steps = [
  "Mengunggah berkas arsip SIMPUS ke server",
  "Membuka & memeriksa struktur tabel data kunjungan",
  "Merangkum indikator pasien, sebaran wilayah & diagnosis ICD-10",
  "Menyimpan draf laporan & menyiapkan ringkasan",
];
type Summary = { id: string; period: string; visits: number; codes: number };
function size(bytes: number) {
  const gb = bytes >= 1e9;
  return (
    (bytes / (gb ? 1e9 : 1e6)).toLocaleString("id-ID", {
      minimumFractionDigits: 1,
      maximumFractionDigits: 1,
    }) + (gb ? " GB" : " MB")
  );
}
export function ReportUpload({
  facilities,
  locked,
}: {
  facilities: { name: string; slug: string }[];
  locked?: string;
}) {
  const router = useRouter();
  const [facility, setFacility] = useState(locked ?? "");
  const [period, setPeriod] = useState("");
  const [file, setFile] = useState<File>();
  const [drag, setDrag] = useState(false);
  const [stage, setStage] = useState(0);
  const [sent, setSent] = useState(0);
  const [elapsed, setElapsed] = useState(0);
  const [error, setError] = useState("");
  const [result, setResult] = useState<Summary>();
  const active = useRef<XMLHttpRequest | null>(null);
  const busy = stage > 0 && stage < 5;
  const percent = file?.size ? Math.floor((sent / file.size) * 100) : 0;
  useEffect(
    () => () => {
      active.current?.abort();
    },
    [],
  );
  useEffect(() => {
    if (!busy) return;
    const started = Date.now();
    const timer = setInterval(
      () => setElapsed(Math.floor((Date.now() - started) / 1000)),
      1000,
    );
    return () => clearInterval(timer);
  }, [busy]);
  function choose(next?: File) {
    if (busy) return;
    setStage(0);
    setResult(undefined);
    setDrag(false);
    const valid = !next || (next.size > 0 && /\.sql(\.gz)?$/i.test(next.name));
    setFile(valid ? next : undefined);
    setError(
      valid ? "" : "Pilih arsip .sql atau .sql.gz yang berisi data SIMPUS.",
    );
  }
  function upload() {
    if (!file || !facility || !period || busy) return;
    const xhr = new XMLHttpRequest();
    active.current = xhr;
    setStage(1);
    setSent(0);
    setElapsed(0);
    setError("");
    setResult(undefined);
    const query = new URLSearchParams({
      facility,
      period,
      ext: /\.gz$/i.test(file.name) ? "gz" : "sql",
    });
    xhr.open("POST", "/api/reports/upload?" + query);
    xhr.setRequestHeader("X-Healink-Upload", "1");
    xhr.upload.onprogress = (e) => setSent(e.loaded);
    xhr.upload.onload = () => setSent(file.size);
    const fail = (message: string) => {
      active.current = null;
      setError(message);
      setStage(0);
    };
    xhr.onerror = () =>
      fail("Koneksi terputus. Periksa riwayat sebelum mencoba kembali.");
    xhr.onabort = () => fail("Unggahan dibatalkan.");
    xhr.onprogress = () => {
      const events = xhr.responseText.split("\n").slice(0, -1);
      for (const line of events) {
        if (line.startsWith('{"stage":')) setStage(JSON.parse(line).stage);
      }
    };
    xhr.onload = () => {
      try {
        const last = JSON.parse(xhr.responseText.trim().split("\n").at(-1)!);
        if (!last.result)
          return fail(last.error || "Unggahan gagal. Periksa berkas.");
        active.current = null;
        setStage(5);
        setResult(last.result);
        router.refresh();
      } catch {
        fail("Unggahan gagal. Periksa sesi masuk dan ukuran berkas.");
      }
    };
    xhr.send(file);
  }
  return (
    <>
      <section className="portal-panel grid gap-4">
        <h2>Unggah Arsip SIMPUS</h2>
        <form
          onSubmit={(e) => {
            e.preventDefault();
            upload();
          }}
        >
          <fieldset disabled={busy} className="grid gap-4">
            <div className="grid gap-4 sm:grid-cols-2">
              <div>
                <label htmlFor="upload-facility">Puskesmas</label>
                <Select
                  disabled={busy || !!locked}
                  value={facility}
                  onValueChange={(v) => {
                    setFacility(v);
                    choose(file);
                  }}
                >
                  <SelectTrigger
                    id="upload-facility"
                    className="mt-1 w-full disabled:opacity-100"
                  >
                    <SelectValue placeholder="Pilih puskesmas" />
                  </SelectTrigger>
                  <SelectContent>
                    {facilities.map((f) => (
                      <SelectItem key={f.slug} value={f.slug}>
                        {f.name}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>
              <label htmlFor="upload-period">
                Periode Laporan
                <input
                  id="upload-period"
                  className="account-input"
                  type="month"
                  value={period}
                  onChange={(e) => {
                    setPeriod(e.target.value);
                    choose(file);
                  }}
                  required
                />
              </label>
            </div>
            <div
              className={
                "flex flex-wrap items-center justify-center gap-4 rounded-xl border-2 border-dashed border-primary p-5 motion-safe:transition-colors motion-safe:duration-150 hover:bg-accent " +
                (drag ? "bg-accent" : "")
              }
              onDragOver={(e) => {
                e.preventDefault();
                if (!busy) setDrag(true);
              }}
              onDragLeave={() => setDrag(false)}
              onDrop={(e) => {
                e.preventDefault();
                choose(e.dataTransfer.files[0]);
              }}
            >
              {file ? (
                <>
                  <FileArchive />
                  <span className="break-all tabular-nums">
                    {file.name} · {size(file.size)}
                  </span>
                  <Button
                    type="button"
                    variant="outline"
                    aria-label="Hapus pilihan berkas"
                    onClick={() => choose()}
                  >
                    <X />
                  </Button>
                </>
              ) : (
                <>
                  <UploadCloud />
                  <span>Tarik arsip .sql atau .sql.gz ke sini</span>
                </>
              )}
              <label
                className="inline-flex min-h-11 cursor-pointer items-center rounded-md border border-primary px-4 focus-within:outline-3"
                htmlFor="archive"
              >
                Pilih Berkas
                <input
                  id="archive"
                  type="file"
                  accept=".sql,.sql.gz"
                  className="sr-only"
                  onChange={(e) => {
                    choose(e.target.files?.[0]);
                    e.target.value = "";
                  }}
                />
              </label>
            </div>
            <Button
              disabled={!file || !facility || !period || busy || !!result}
            >
              Unggah Arsip
            </Button>
          </fieldset>
        </form>
        {error && <p role="alert">{error}</p>}
        {stage > 0 && (
          <div className="grid gap-4">
            <ol className="grid gap-2" aria-live="polite">
              {steps.map((step, index) => (
                <li
                  className="flex items-center gap-3"
                  key={step}
                  aria-current={stage === index + 1 ? "step" : undefined}
                >
                  {stage > index + 1 ? (
                    <CheckCircle2
                      className="shrink-0 text-emerald-900"
                      aria-label="Selesai"
                    />
                  ) : (
                    <Circle
                      className={
                        "shrink-0 " +
                        (stage === index + 1
                          ? "fill-primary text-primary"
                          : "text-muted-foreground")
                      }
                      aria-label={stage === index + 1 ? "Berjalan" : "Menunggu"}
                    />
                  )}
                  {step}
                </li>
              ))}
            </ol>
            <progress
              aria-label="Progres unggahan"
              max={100}
              value={percent}
              className="w-full accent-primary"
            />
            <p className="tabular-nums">
              {size(sent)} / {size(file?.size ?? 0)} ({percent}%) · Waktu
              proses:{" "}
              {[Math.floor(elapsed / 60), elapsed % 60]
                .map((n) => String(n).padStart(2, "0"))
                .join(":")}
            </p>
            {busy && (
              <Button
                variant="outline"
                disabled={stage === 4}
                onClick={() => active.current?.abort()}
              >
                Batalkan Unggahan
              </Button>
            )}
          </div>
        )}
      </section>
      {busy && (
        <Skeleton aria-label="Menyiapkan ringkasan" className="h-56 w-full" />
      )}
      {result && (
        <section
          className="portal-panel grid min-h-56 gap-4 motion-safe:animate-in motion-safe:fade-in motion-safe:duration-200"
          aria-live="polite"
        >
          <h2>Ringkasan Hasil Pembacaan</h2>
          <p>
            Periode {result.period} · Versi #{result.id}
          </p>
          <p className="tabular-nums">
            {result.visits.toLocaleString("id-ID")} kunjungan ·{" "}
            {result.codes.toLocaleString("id-ID")} kode diagnosis ICD-10 unik
          </p>
          <div className="flex flex-wrap items-center gap-4">
            <form action={changeReportStatus.bind(null, result.id, "submit")}>
              <Button>Kirim ke Dinas Kesehatan</Button>
            </form>
            <Link
              href={
                "/ringkasan?" +
                new URLSearchParams({ period: result.period, facility })
              }
            >
              Lihat analitik
            </Link>
          </div>
        </section>
      )}
    </>
  );
}
