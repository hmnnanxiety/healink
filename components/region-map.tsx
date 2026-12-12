"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import { Button } from "./ui/button";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "./ui/select";
import type { Counts, Region } from "@/lib/region-analytics";

type Feature = {
  properties: { code: string };
  geometry: { type: "Polygon"; coordinates: [number, number][][] };
};
type Shape = { code: string; path: string };
const number = new Intl.NumberFormat("id-ID");
const percentage = new Intl.NumberFormat("id-ID", {
  style: "percent",
  maximumFractionDigits: 1,
});
const empty: Counts = { visits: 0, patients: 0 };
const colors = ["#7ABBC0", "#408F8E", "#21716C", "#0F5C56"];
const neutral = "#E2EBEF";

function project(features: Feature[]) {
  const points = features.flatMap((feature) =>
    feature.geometry.coordinates.flat(),
  );
  let west = Infinity,
    east = -Infinity,
    north = -Infinity,
    south = Infinity;
  for (const [x, y] of points) {
    west = Math.min(west, x);
    east = Math.max(east, x);
    north = Math.max(north, y);
    south = Math.min(south, y);
  }
  const correction = Math.cos(((north + south) * Math.PI) / 360);
  const scale = Math.min(
    576 / ((east - west) * correction),
    436 / (north - south),
  );
  const offsetX = (600 - (east - west) * correction * scale) / 2;
  const offsetY = (460 - (north - south) * scale) / 2;
  return features.map(({ properties, geometry }) => ({
    code: properties.code,
    path: geometry.coordinates
      .map(
        (ring) =>
          "M" +
          ring
            .map(
              ([x, y]) =>
                `${(offsetX + (x - west) * correction * scale).toFixed(2)},${(offsetY + (north - y) * scale).toFixed(2)}`,
            )
            .join("L") +
          "Z",
      )
      .join(" "),
  }));
}

export function RegionMap({
  regions,
  codes,
  hasLegacy,
}: {
  regions: Region[];
  codes: string[];
  hasLegacy: boolean;
}) {
  const [diagnosis, setDiagnosis] = useState("all");
  const [selected, setSelected] = useState<string>();
  const [hovered, setHovered] = useState<string>();
  const [zoom, setZoom] = useState(1);
  const [shapes, setShapes] = useState<Shape[]>([]);
  const [mapError, setMapError] = useState(false);
  const viewport = useRef<HTMLDivElement>(null);
  useEffect(() => {
    const controller = new AbortController();
    fetch("/geo/kulon-progo.geojson", { signal: controller.signal })
      .then(async (response) => {
        if (!response.ok) throw new Error("Peta gagal dimuat");
        const { features } = await response.json();
        setShapes(project(features));
      })
      .catch(() => {
        if (!controller.signal.aborted) setMapError(true);
      });
    return () => controller.abort();
  }, []);

  const rows = useMemo(
    () =>
      regions.map((region) => ({
        ...region,
        visible:
          diagnosis === "all"
            ? region.totals
            : (region.diagnoses[diagnosis] ?? empty),
        masked: diagnosis !== "all" && region.suppressed.includes(diagnosis),
      })),
    [diagnosis, regions],
  );
  const byCode = new Map(rows.map((row) => [row.code, row]));
  const ranked = rows
    .filter((row) => row.district && row.visible.visits)
    .sort(
      (a, b) =>
        b.visible.visits - a.visible.visits ||
        a.name.localeCompare(b.name, "id"),
    );
  const maximum = ranked[0]?.visible.visits ?? 0;
  const total = rows.reduce((sum, row) => sum + row.visible.visits, 0);
  const detail = selected ? byCode.get(selected) : undefined;
  const preview = hovered ? byCode.get(hovered) : undefined;
  const share = (visits: number) =>
    percentage.format(total ? visits / total : 0);
  const maskedOnly = (row: (typeof rows)[number]) =>
    row.masked && !row.visible.visits;
  function describe(row: (typeof rows)[number]) {
    if (maskedOnly(row))
      return "Angka dirahasiakan karena jumlah pasien unik kurang dari 10.";
    return `${number.format(row.visible.visits)} kunjungan · ${number.format(row.visible.patients)} pasien unik per laporan · ${share(row.visible.visits)}`;
  }
  function resetZoom() {
    setZoom(1);
    viewport.current?.scrollTo({ top: 0, left: 0 });
  }

  return (
    <div className="grid min-w-0 gap-4 text-[#102A32]">
      {hasLegacy && (
        <p className="portal-panel" role="status">
          Sebagian laporan lama belum memuat rincian lokasi. Unggah ulang berkas
          SIMPUS yang sama pada fasilitas dan periode asal untuk melengkapi
          peta. Rekap pasien per desa di bawah tetap mencakup laporan lama.
        </p>
      )}
      <div className="grid min-w-0 gap-4 lg:grid-cols-12">
        <section className="portal-panel grid min-w-0 content-start gap-4 lg:col-span-7">
          <div className="grid gap-2">
            <h2>Peta Sebaran Kulon Progo</h2>
            <label htmlFor="map-diagnosis">Diagnosis ICD-10</label>
            <Select value={diagnosis} onValueChange={setDiagnosis}>
              <SelectTrigger
                id="map-diagnosis"
                className="min-h-[44px] w-full max-w-xs"
              >
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="all">Semua Kunjungan</SelectItem>
                {codes.map((code) => (
                  <SelectItem key={code} value={code}>
                    {code}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
          <div className="flex flex-wrap gap-2">
            <Button
              type="button"
              variant="outline"
              disabled={zoom >= 3}
              onClick={() => setZoom((value) => Math.min(3, value + 0.5))}
            >
              Perbesar peta
            </Button>
            <Button type="button" variant="outline" onClick={resetZoom}>
              Reset Zoom
            </Button>
          </div>
          <div
            ref={viewport}
            role="region"
            aria-label="Peta sebaran per kalurahan"
            tabIndex={zoom > 1 ? 0 : undefined}
            className="max-h-[480px] overflow-auto rounded-lg border border-[#64748B] bg-[#F1F6F7]"
          >
            {mapError && (
              <p className="p-5">
                Peta gagal dimuat. Gunakan daftar wilayah di sebelah peta atau
                muat ulang halaman.
              </p>
            )}
            {!mapError && !shapes.length && (
              <p className="grid min-h-64 place-items-center p-5" role="status">
                Memuat batas kalurahan…
              </p>
            )}
            {!!shapes.length && (
              <svg
                viewBox="0 0 600 460"
                style={{ width: `${zoom * 100}%` }}
                className="block max-w-none"
                aria-label="Batas kalurahan Kabupaten Kulon Progo"
              >
                <defs>
                  <pattern
                    id="private-region"
                    width="7"
                    height="7"
                    patternUnits="userSpaceOnUse"
                    patternTransform="rotate(45)"
                  >
                    <rect width="7" height="7" fill={neutral} />
                    <path d="M0 0V7" stroke="#64748B" strokeWidth="2" />
                  </pattern>
                </defs>
                {shapes.map((shape) => {
                  const row = byCode.get(shape.code);
                  if (!row) return null;
                  const visits = row.visible.visits;
                  const fill = maskedOnly(row)
                    ? "url(#private-region)"
                    : visits
                      ? colors[
                          Math.min(3, Math.ceil((4 * visits) / maximum) - 1)
                        ]
                      : neutral;
                  return (
                    <path
                      key={row.code}
                      d={shape.path}
                      fill={fill}
                      fillRule="evenodd"
                      stroke={
                        selected === row.code || hovered === row.code
                          ? "#102A32"
                          : "#64748B"
                      }
                      strokeWidth={
                        selected === row.code || hovered === row.code ? 3 : 1
                      }
                      vectorEffect="non-scaling-stroke"
                      className="cursor-pointer focus-visible:stroke-[#102A32] focus-visible:stroke-[3px]"
                      role="button"
                      tabIndex={0}
                      aria-label={`${row.name}, ${row.district}. ${describe(row)}`}
                      aria-pressed={selected === row.code}
                      onFocus={() => setHovered(row.code)}
                      onBlur={() => setHovered(undefined)}
                      onPointerEnter={() => setHovered(row.code)}
                      onPointerLeave={() => setHovered(undefined)}
                      onClick={() => setSelected(row.code)}
                      onKeyDown={(event) => {
                        if (event.key === "Enter" || event.key === " ") {
                          event.preventDefault();
                          setSelected(row.code);
                        }
                      }}
                    />
                  );
                })}
              </svg>
            )}
          </div>
          <div className="min-h-16 rounded-lg bg-[#F1F6F7] px-3 py-2 text-sm tabular-nums">
            {preview ? (
              <>
                <strong>
                  {preview.name} · Kapanewon {preview.district}
                </strong>
                <p>{describe(preview)}</p>
              </>
            ) : (
              <p>
                Arahkan kursor atau fokuskan kalurahan untuk melihat angkanya.
                Pilih wilayah untuk membuka detail.
              </p>
            )}
          </div>
          <ul
            className="flex flex-wrap gap-3 text-sm tabular-nums"
            aria-label="Legenda jumlah kunjungan"
          >
            <li className="flex items-center gap-2">
              <span
                className="size-4 rounded border border-[#64748B]"
                style={{ background: neutral }}
              />
              0
            </li>
            {colors.map((color, i) => {
              const start = Math.floor((maximum * i) / 4) + 1;
              const end = Math.floor((maximum * (i + 1)) / 4);
              return (
                start <= end && (
                  <li key={color} className="flex items-center gap-2">
                    <span
                      className="size-4 rounded border border-[#64748B]"
                      style={{ background: color }}
                    />
                    {number.format(start)}–{number.format(end)}
                  </li>
                )
              );
            })}
            {diagnosis !== "all" && <li>Arsir · Dilindungi</li>}
          </ul>
          <div className="flex flex-wrap gap-2">
            {rows
              .filter((row) => !row.district)
              .map((row) => (
                <Button
                  key={row.code}
                  type="button"
                  variant="outline"
                  aria-pressed={selected === row.code}
                  className="whitespace-normal tabular-nums"
                  onClick={() => setSelected(row.code)}
                >
                  {row.name} ·{" "}
                  {maskedOnly(row)
                    ? "Dilindungi"
                    : number.format(row.visible.visits)}
                </Button>
              ))}
          </div>
          <p className="text-sm text-[#2D4C56]">
            Batas kalurahan dari Peta Nusa. Tampilan diagnosis mencakup kode
            non-Z dan menyembunyikan angka dengan kurang dari 10 pasien unik per
            kalurahan, puskesmas, dan periode.
          </p>
        </section>

        <section className="portal-panel grid min-w-0 content-start gap-4 lg:col-span-5">
          <h2>Kunjungan menurut wilayah</h2>
          <ol className="grid max-h-[600px] gap-2 overflow-y-auto pr-1">
            {[
              ...ranked,
              ...rows.filter((row) => !row.visible.visits && row.district),
              ...rows.filter((row) => !row.district),
            ].map((row) => (
              <li key={row.code}>
                <button
                  type="button"
                  aria-pressed={selected === row.code}
                  onClick={() => setSelected(row.code)}
                  className="grid min-h-[44px] w-full min-w-0 gap-1 rounded-lg border border-transparent px-2 py-1.5 text-left hover:bg-[#EBF3F5] aria-pressed:border-[#0F5C56] aria-pressed:bg-[#EBF3F5]"
                >
                  <span className="flex flex-wrap justify-between gap-x-2 text-sm font-semibold tabular-nums">
                    <span>{row.name}</span>
                    <span>
                      {maskedOnly(row)
                        ? "Dilindungi"
                        : number.format(row.visible.visits)}
                    </span>
                  </span>
                  {!!row.visible.visits && (
                    <span
                      aria-hidden="true"
                      className="h-2 rounded bg-[#0F5C56]"
                      style={{
                        width: `${Math.min(100, (row.visible.visits / (maximum || total)) * 100)}%`,
                      }}
                    />
                  )}
                </button>
              </li>
            ))}
          </ol>
        </section>
      </div>

      <section
        className="portal-panel grid min-w-0 gap-4"
        aria-labelledby="region-detail"
      >
        <h2 id="region-detail">Detail Wilayah Terpilih</h2>
        {detail ? (
          <>
            <p role="status" className="font-semibold">
              {detail.name}
              {detail.district && ` · Kapanewon ${detail.district}`} ·{" "}
              {diagnosis === "all" ? "Semua Kunjungan" : diagnosis}
            </p>
            {maskedOnly(detail) ? (
              <p>{describe(detail)}</p>
            ) : (
              <dl className="grid grid-cols-2 gap-4 tabular-nums sm:grid-cols-4">
                {[
                  ["Kunjungan", number.format(detail.visible.visits)],
                  [
                    "Pasien unik per laporan",
                    number.format(detail.visible.patients),
                  ],
                  [
                    "Kontribusi dari kunjungan yang ditampilkan",
                    share(detail.visible.visits),
                  ],
                  [
                    "Peringkat kalurahan",
                    detail.district && detail.visible.visits
                      ? number.format(
                          ranked.findIndex((row) => row.code === detail.code) +
                            1,
                        )
                      : "—",
                  ],
                ].map(([label, value]) => (
                  <div key={label}>
                    <dt className="text-sm text-[#2D4C56]">{label}</dt>
                    <dd className="text-xl font-bold">{value}</dd>
                  </div>
                ))}
              </dl>
            )}
            {detail.masked && !maskedOnly(detail) && (
              <p>
                Sebagian angka dilindungi karena jumlah pasien unik pada laporan
                terkait kurang dari 10.
              </p>
            )}
            <div className="grid gap-5 sm:grid-cols-3">
              <Distribution
                title="Jenis kelamin (semua kunjungan)"
                counts={detail.totals.sexes}
              />
              <Distribution
                title="Cara bayar (semua kunjungan)"
                counts={detail.totals.payers}
              />
              <Distribution
                title="Diagnosis terbanyak"
                counts={Object.fromEntries(
                  Object.entries(detail.diagnoses)
                    .sort((a, b) => b[1].visits - a[1].visits)
                    .slice(0, 10)
                    .map(([code, counts]) => [code, counts.visits]),
                )}
              />
            </div>
            {!!detail.suppressed.length && (
              <p className="text-sm text-[#2D4C56]">
                Diagnosis yang belum mencapai ambang privasi tidak disertakan
                dalam daftar diagnosis terbanyak.
              </p>
            )}
          </>
        ) : (
          <p>
            Pilih kalurahan pada peta atau pada grafik batang untuk melihat
            rinciannya.
          </p>
        )}
      </section>
    </div>
  );
}
function Distribution({
  title,
  counts,
}: {
  title: string;
  counts: Record<string, number>;
}) {
  return (
    <div className="grid content-start gap-1">
      <h3 className="font-semibold">{title}</h3>
      {Object.keys(counts).length ? (
        <dl className="tabular-nums">
          {Object.entries(counts).map(([label, value]) => (
            <div
              key={label}
              className="flex justify-between gap-3 border-b py-1"
            >
              <dt className="break-words">{label}</dt>
              <dd>{number.format(value)}</dd>
            </div>
          ))}
        </dl>
      ) : (
        <p className="text-sm text-[#2D4C56]">
          Tidak ada angka yang dapat ditampilkan.
        </p>
      )}
    </div>
  );
}
