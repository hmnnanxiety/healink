"use client";
import { useState, useEffect, useRef } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { CheckCircle2, Circle, FileArchive, UploadCloud } from "lucide-react";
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
type Summary = {
  id: string;
  period: string;
  visits: number;
  codes: number;
  status: string;
};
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
  const fileInputRef = useRef<HTMLInputElement>(null);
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
      if (xhr.status === 413)
        return fail("Berkas melebihi batas unggahan server.");
      if (xhr.status === 401)
        return fail("Sesi masuk berakhir. Masuk kembali untuk mengunggah.");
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
        <header className="grid gap-1">
          <h2 className="text-[18px] font-bold">Unggah Arsip SIMPUS</h2>
          <p className="text-[14px] text-[#2D4C56]">
            Pilih berkas cadangan SIMPUS (.sql atau .sql.gz) untuk dibaca dan
            dirangkum otomatis.
          </p>
        </header>
        <form
          onSubmit={(e) => {
            e.preventDefault();
            upload();
          }}
        >
          <fieldset disabled={busy} className="grid gap-4">
            <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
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
                    className="mt-1 min-h-[44px] w-full disabled:opacity-100"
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
            <input
              ref={fileInputRef}
              id="archive"
              type="file"
              accept=".sql,.gz,.sql.gz,application/sql,application/gzip,application/x-gzip"
              hidden
              onChange={(event) => {
                choose(event.currentTarget.files?.[0]);
                event.currentTarget.value = "";
              }}
            />
            <div
              className={
                "flex min-h-[210px] flex-col items-center justify-center gap-3 rounded-xl border-2 border-dashed border-[#8FB3BE] bg-[#F6FAFB] p-6 text-center motion-safe:transition-colors motion-safe:duration-150 " +
                (busy
                  ? ""
                  : "cursor-pointer hover:border-[#0F5C56] hover:bg-[#EBF3F5] ") +
                (drag ? "border-[#0F5C56]! bg-[#EBF3F5]!" : "")
              }
              onClick={() => {
                if (!busy) fileInputRef.current?.click();
              }}
              onDragOver={(event) => {
                event.preventDefault();
                event.stopPropagation();
                if (!busy) setDrag(true);
              }}
              onDragLeave={(event) => {
                event.preventDefault();
                event.stopPropagation();
                if (
                  event.relatedTarget instanceof Node &&
                  event.currentTarget.contains(event.relatedTarget)
                )
                  return;
                setDrag(false);
              }}
              onDrop={(event) => {
                event.preventDefault();
                event.stopPropagation();
                choose(event.dataTransfer.files[0]);
              }}
            >
              {file ? (
                <div className="grid w-full min-w-0 max-w-xl justify-items-center gap-3 rounded-lg border bg-white p-5">
                  <FileArchive aria-hidden="true" className="text-primary" />
                  <p className="min-w-0 break-all font-semibold">{file.name}</p>
                  <p className="text-sm tabular-nums text-muted-foreground">
                    {size(file.size)}{" "}
                    <span className="ml-2 rounded-md bg-[#DCE9ED] px-2 py-1 font-semibold">
                      {/\.gz$/i.test(file.name) ? "GZIP" : "SQL"}
                    </span>
                  </p>
                  <div className="flex flex-wrap justify-center gap-2">
                    <Button
                      type="button"
                      variant="outline"
                      className="min-h-[44px] whitespace-nowrap"
                    >
                      Ganti Berkas
                    </Button>
                    <Button
                      type="button"
                      variant="outline"
                      className="min-h-[44px]"
                      onClick={(event) => {
                        event.stopPropagation();
                        choose();
                      }}
                    >
                      Hapus
                    </Button>
                  </div>
                </div>
              ) : (
                <>
                  <span className="grid size-12 place-items-center rounded-full bg-[#DCE9ED] text-[#0F5C56]">
                    <UploadCloud aria-hidden="true" />
                  </span>
                  <p className="text-[16px] font-semibold text-[#102A32]">
                    Seret &amp; lepaskan arsip SIMPUS (.sql atau .sql.gz) ke
                    sini
                  </p>
                  <p className="text-[13px] text-[#2D4C56]">
                    Mendukung arsip terkompresi .sql.gz maupun .sql mentah dari
                    SIMPUS Puskesmas
                  </p>
                  <button
                    type="button"
                    className="inline-flex items-center justify-center text-center whitespace-nowrap min-h-[44px] px-5 rounded-lg border border-[#0F5C56] bg-white text-[#0F5C56] font-semibold"
                  >
                    Pilih Berkas dari Komputer
                  </button>
                </>
              )}
            </div>
            <div className="flex justify-end">
              <Button
                type="submit"
                className="min-h-[44px] w-full min-w-[220px] bg-[#0F5C56] px-6 text-white sm:w-auto disabled:pointer-events-auto disabled:cursor-not-allowed disabled:bg-[#D8E5E9] disabled:text-[#3B5962] disabled:opacity-100"
                disabled={!file || !facility || !period || busy || !!result}
              >
                Unggah &amp; Proses Arsip
              </Button>
            </div>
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
            {result.status === "ready" ? (
              <form action={changeReportStatus.bind(null, result.id, "submit")}>
                <Button>Kirim ke Dinas Kesehatan</Button>
              </form>
            ) : (
              <Link href={"/laporan/" + result.id}>
                Lihat laporan yang diperbarui
              </Link>
            )}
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
