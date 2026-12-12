"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import { Maximize2, Minus, Plus, Search } from "lucide-react";
import { terms } from "@/lib/clinical-name";
import { Button } from "./ui/button";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "./ui/select";
import { RegionDetail } from "./region-detail";
import type { Counts, Region } from "@/lib/region-analytics";

type Feature = {
  properties: { code: string };
  geometry: { type: "Polygon"; coordinates: [number, number][][] };
};
type Shape = {
  code: string;
  path: string;
  bounds: number[];
  center: [number, number];
};
const number = new Intl.NumberFormat("id-ID");
const percentage = new Intl.NumberFormat("id-ID", {
  style: "percent",
  maximumFractionDigits: 1,
});
const empty: Counts = { visits: 0, patients: 0 };
const colors = ["#A0DCD8", "#51B6B0", "#22817D", "#0F5C56"];
const neutral = "#E2EBEF";

// Pick the middle of an interior span so labels also sit inside concave villages.
function labelPoint(ring: [number, number][]): [number, number] {
  const ys = ring.map((point) => point[1]);
  const top = Math.min(...ys),
    bottom = Math.max(...ys);
  let best: [number, number] = ring[0],
    score = 0;
  for (let i = 2; i <= 8; i++) {
    const y = top + ((bottom - top) * i) / 10;
    const intersections: number[] = [];
    for (let k = 1; k < ring.length; k++) {
      const [x1, y1] = ring[k - 1],
        [x2, y2] = ring[k];
      if (y1 > y !== y2 > y)
        intersections.push(x1 + ((x2 - x1) * (y - y1)) / (y2 - y1));
    }
    intersections.sort((a, b) => a - b);
    for (let k = 1; k < intersections.length; k += 2) {
      const value =
        (intersections[k] - intersections[k - 1]) *
        (1 - Math.abs(i - 5) * 0.13);
      if (value > score) {
        score = value;
        best = [(intersections[k] + intersections[k - 1]) / 2, y];
      }
    }
  }
  return best;
}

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
    center: labelPoint(
      geometry.coordinates[0].map(([x, y]) => [
        offsetX + (x - west) * correction * scale,
        offsetY + (north - y) * scale,
      ]),
    ),
    bounds: geometry.coordinates.flat().reduce(
      ([left, top, right, bottom], [x, y]) => {
        const px = offsetX + (x - west) * correction * scale,
          py = offsetY + (north - y) * scale;
        return [
          Math.min(left, px),
          Math.min(top, py),
          Math.max(right, px),
          Math.max(bottom, py),
        ];
      },
      [Infinity, Infinity, -Infinity, -Infinity],
    ),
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
  names,
}: {
  regions: Region[];
  codes: string[];
  hasLegacy: boolean;
  names: Record<string, string>;
}) {
  const [diagnosis, setDiagnosis] = useState("all");
  const [selected, setSelected] = useState<string>();
  const [hovered, setHovered] = useState<string>();
  const [zoom, setZoom] = useState(1);
  const [shapes, setShapes] = useState<Shape[]>([]);
  const [mapError, setMapError] = useState(false);
  const [whole, setWhole] = useState(false);
  const trigger = useRef<Element | null>(null);
  const [search, setSearch] = useState("");
  const [includeEmpty, setIncludeEmpty] = useState(false);
  const [size, setSize] = useState({ width: 0, height: 0 });
  const svgRef = useRef<SVGSVGElement>(null);
  const cardRef = useRef<HTMLElement>(null);
  const listRef = useRef<HTMLOListElement>(null);
  const [filterOpen, setFilterOpen] = useState(false);
  const [activeZoom, setActiveZoom] = useState(1);
  function inspect(code: string, element: Element) {
    trigger.current = element;
    if (selected === code) {
      cardRef.current?.focus({ preventScroll: true });
      cardRef.current?.scrollIntoView({ block: "nearest" });
    }
    setSelected(code);
    setActiveZoom(1);
    setHovered(undefined);
    if (element instanceof SVGElement) {
      setSearch("");
      if (!byCode.get(code)?.visible.visits) setIncludeEmpty(true);
    }
  }
  useEffect(() => {
    if (!selected) return;
    const card = cardRef.current;
    card?.focus({ preventScroll: true });
    card?.scrollIntoView({ block: "nearest" });
    const list = listRef.current;
    const active = list?.querySelector<HTMLElement>('[aria-pressed="true"]');
    if (list && active) {
      const top =
        active.getBoundingClientRect().top - list.getBoundingClientRect().top;
      if (top < 0 || top + active.offsetHeight > list.clientHeight)
        list.scrollTop += top - list.clientHeight / 2;
    }
  }, [selected]);
  useEffect(() => {
    const svg = svgRef.current;
    if (!svg) return;
    const observer = new ResizeObserver(([entry]) => {
      const { width, height } = entry.contentRect;
      setSize({ width, height });
    });
    observer.observe(svg);
    return () => observer.disconnect();
  }, []);
  function closeDetail() {
    setSelected(undefined);
    setHovered(undefined);
    if (
      trigger.current instanceof HTMLElement ||
      trigger.current instanceof SVGElement
    )
      trigger.current.focus({ preventScroll: true });
  }
  useEffect(() => {
    if (!selected || filterOpen) return;
    const close = (event: KeyboardEvent) => {
      if (event.key === "Escape" && !event.defaultPrevented) closeDetail();
    };
    window.addEventListener("keydown", close);
    return () => window.removeEventListener("keydown", close);
  }, [selected, filterOpen]);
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
  const activeShapes = shapes.filter(
    (shape) => byCode.get(shape.code)?.visible.visits,
  );
  const focus = shapes.find((shape) => shape.code === selected);
  const boxes = focus ? [focus] : whole ? [] : activeShapes;
  const bounds = boxes.length
    ? [
        Math.min(...boxes.map((s) => s.bounds[0])),
        Math.min(...boxes.map((s) => s.bounds[1])),
        Math.max(...boxes.map((s) => s.bounds[2])),
        Math.max(...boxes.map((s) => s.bounds[3])),
      ]
    : [0, 0, 600, 460];
  const scale = selected ? activeZoom : zoom;
  const width =
    (Math.max(25, bounds[2] - bounds[0]) * (boxes.length ? 1.22 : 1)) / scale;
  const height =
    (Math.max(25, bounds[3] - bounds[1]) * (boxes.length ? 1.22 : 1)) / scale;
  const viewBox = [
    (bounds[0] + bounds[2] - width) / 2,
    (bounds[1] + bounds[3] - height) / 2,
    width,
    height,
  ].join(" ");
  const density = Math.min(size.width / width, size.height / height);
  const visibleRows = rows
    .filter(
      (row) =>
        row.district &&
        (row.visible.visits || row.masked || includeEmpty || search.trim()) &&
        row.name.toLowerCase().includes(search.trim().toLowerCase()),
    )
    .sort(
      (a, b) =>
        b.visible.visits - a.visible.visits ||
        Number(b.masked) - Number(a.masked) ||
        a.name.localeCompare(b.name, "id"),
    );
  const placement = new Map(ranked.map((row, i) => [row.code, i + 1]));
  const diagnosisName = (code: string) => terms[code] ?? names[code] ?? "—";
  const filterLabel = diagnosis === "all" ? "Semua kunjungan" : diagnosis;
  const maskedText =
    "Angka dilindungi karena jumlah pasien unik kurang dari 10.";
  const zoomTo = (next: number) =>
    selected ? setActiveZoom(next) : setZoom(next);
  const markers: { x: number; y: number; rank: number; code: string }[] = [];
  if (density > 0) {
    for (const row of ranked) {
      const shape = shapes.find((s) => s.code === row.code);
      if (!shape || (focus && row.code !== selected)) continue;
      const [x, y] = shape.center;
      if (markers.some((m) => Math.hypot(m.x - x, m.y - y) * density < 28))
        continue;
      markers.push({ x, y, rank: placement.get(row.code)!, code: row.code });
    }
  }
  return (
    <div className="region-module">
      {hasLegacy && (
        <p className="portal-panel" role="status">
          Sebagian laporan lama belum memiliki rincian wilayah. Unggah ulang
          arsip yang sama untuk melengkapi peta.
        </p>
      )}
      <div className="region-layout">
        <section className="portal-panel region-map-panel">
          <div className="map-tools">
            <h2>Peta Sebaran Kulon Progo</h2>
            <div className="map-filter">
              <label className="sr-only" htmlFor="map-diagnosis">
                Diagnosis ICD-10
              </label>
              <Select
                value={diagnosis}
                onOpenChange={setFilterOpen}
                onValueChange={(value) => {
                  setDiagnosis(value);
                  setSelected(undefined);
                  setHovered(undefined);
                  setWhole(false);
                  setZoom(1);
                }}
              >
                <SelectTrigger id="map-diagnosis" className="w-full min-h-11">
                  <SelectValue>
                    {diagnosis === "all"
                      ? "Semua Kunjungan"
                      : diagnosis + " · " + diagnosisName(diagnosis)}
                  </SelectValue>
                </SelectTrigger>
                <SelectContent
                  position="popper"
                  align="end"
                  className="max-h-80 max-w-[min(90vw,380px)] [&_[role=option]]:min-h-11"
                >
                  <SelectItem value="all">Semua Kunjungan</SelectItem>
                  {codes.map((code) => (
                    <SelectItem
                      key={code}
                      value={code}
                      textValue={code + " " + diagnosisName(code)}
                      className="min-h-11 whitespace-normal"
                    >
                      <strong>{code}</strong> · {diagnosisName(code)}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
          </div>
          <div className="map-frame" data-detail={!!detail}>
            <div className="map-canvas">
              {!mapError && !shapes.length && <p role="status">Memuat peta…</p>}
              {mapError && (
                <p role="alert">
                  Peta gagal dimuat. Pilih kalurahan dari daftar wilayah.
                </p>
              )}
              <svg
                ref={svgRef}
                viewBox={viewBox}
                aria-label="Batas kalurahan Kabupaten Kulon Progo"
              >
                <defs>
                  <pattern
                    id="private-region"
                    width={8 / (density || 1)}
                    height={8 / (density || 1)}
                    patternUnits="userSpaceOnUse"
                    patternTransform="rotate(45)"
                  >
                    <rect width="100%" height="100%" fill={neutral} />
                    <path
                      d="M0 0V500"
                      stroke="#64748B"
                      strokeWidth={2 / (density || 1)}
                    />
                  </pattern>
                </defs>
                {shapes.map((shape) => {
                  const row = byCode.get(shape.code);
                  if (!row) return null;
                  const visits = row.visible.visits;
                  const fill = maskedOnly(row)
                    ? "url(#private-region)"
                    : visits
                      ? colors[Math.ceil((4 * visits) / maximum) - 1]
                      : neutral;
                  const highlighted =
                    selected === row.code || hovered === row.code;
                  return (
                    <path
                      key={row.code}
                      id={`region-${row.code}`}
                      d={shape.path}
                      fill={fill}
                      fillRule="evenodd"
                      stroke={highlighted ? "#102A32" : "#64748B"}
                      strokeWidth={highlighted ? 3 : 1}
                      opacity={focus && !highlighted ? 0.46 : 1}
                      vectorEffect="non-scaling-stroke"
                      className="map-region cursor-pointer"
                      role="button"
                      tabIndex={visits && (!focus || highlighted) ? 0 : -1}
                      aria-label={
                        row.name + ", " + row.district + ". " + describe(row)
                      }
                      aria-pressed={selected === row.code}
                      onPointerEnter={() => setHovered(row.code)}
                      onPointerLeave={() => setHovered(undefined)}
                      onFocus={() => setHovered(row.code)}
                      onBlur={() => setHovered(undefined)}
                      onClick={(event) =>
                        inspect(row.code, event.currentTarget)
                      }
                      onKeyDown={(event) => {
                        if (event.key === " " || event.key === "Enter") {
                          event.preventDefault();
                          inspect(row.code, event.currentTarget);
                        }
                      }}
                    />
                  );
                })}
                {hovered &&
                  (() => {
                    const shape = shapes.find(
                      (entry) => entry.code === hovered,
                    );
                    if (!shape) return null;
                    const [x, y] = shape.center;
                    return (
                      <use
                        href={`#region-${shape.code}`}
                        className="map-hover"
                        style={{ transformOrigin: `${x}px ${y}px` }}
                        aria-hidden="true"
                        pointerEvents="none"
                      />
                    );
                  })()}
                {markers.map(({ x, y, rank, code }) => (
                  <g
                    aria-hidden
                    key={code}
                    pointerEvents="none"
                    transform={`translate(${x} ${y}) scale(${1 / density})`}
                  >
                    <circle
                      r="12"
                      stroke="#0F5C56"
                      strokeWidth="1.4"
                      fill="#fff"
                    />
                    <text
                      textAnchor="middle"
                      y="4.5"
                      fontWeight="700"
                      fontSize="13"
                      fill="#102A32"
                    >
                      {rank}
                    </text>
                  </g>
                ))}
              </svg>
              <div className="map-zoom no-print">
                <Button
                  size="icon"
                  variant="outline"
                  disabled={scale >= 3}
                  aria-label="Perbesar peta"
                  onClick={() => zoomTo(scale + 0.5)}
                >
                  <Plus />
                </Button>
                <Button
                  size="icon"
                  variant="outline"
                  disabled={scale <= 0.5}
                  aria-label="Perkecil peta"
                  onClick={() => zoomTo(scale - 0.5)}
                >
                  <Minus />
                </Button>
              </div>
            </div>
            {detail && (
              <RegionDetail
                key={detail.code}
                ref={cardRef}
                row={detail}
                rank={placement.get(detail.code)}
                filter={filterLabel}
                share={share(detail.visible.visits)}
                nameFor={diagnosisName}
                onClose={closeDetail}
              />
            )}
          </div>
          <div className="map-readout">
            <div>
              {preview ? (
                <>
                  <strong>
                    {preview.name}
                    {preview.district && " · " + preview.district}
                  </strong>
                  <p>{maskedOnly(preview) ? maskedText : describe(preview)}</p>
                </>
              ) : (
                <>
                  <strong>{number.format(total)} kunjungan ditampilkan</strong>
                  <p>Angka di peta menunjukkan peringkat kalurahan.</p>
                </>
              )}
            </div>
            <Button
              variant="outline"
              onClick={() => {
                setWhole(!whole);
                setSelected(undefined);
                setZoom(1);
                setHovered(undefined);
              }}
            >
              <Maximize2 aria-hidden />
              {whole ? "Wilayah aktif" : "Seluruh Kulon Progo"}
            </Button>
          </div>
          <ul className="map-key" aria-label="Legenda jumlah kunjungan">
            <li>
              <i style={{ background: neutral }} />0
            </li>
            {colors.map((color, i) => {
              const low = Math.floor((maximum * i) / 4) + 1,
                high = Math.floor((maximum * (i + 1)) / 4);
              return (
                low <= high && (
                  <li key={color}>
                    <i style={{ background: color }} />
                    {number.format(low)}
                    {low !== high && "–" + number.format(high)}
                  </li>
                )
              );
            })}
            {diagnosis !== "all" && (
              <li>
                <i className="hatched" />
                Dilindungi
              </li>
            )}
          </ul>
          {diagnosis !== "all" && (
            <p className="region-note">
              Angka dengan kurang dari 10 pasien unik per kalurahan, puskesmas,
              dan bulan dilindungi. Persentase dihitung dari kunjungan yang
              ditampilkan.
            </p>
          )}
        </section>
        <section className="portal-panel ranking">
          <h2>Kunjungan menurut wilayah</h2>
          <div className="region-search">
            <Search size={17} aria-hidden />
            <input
              type="search"
              aria-label="Cari kalurahan"
              placeholder="Cari kalurahan"
              value={search}
              onChange={(event) => setSearch(event.target.value)}
            />
          </div>
          <div className="rank-head">
            <span>Kalurahan</span>
            <span>Kunjungan</span>
            <span>Kontribusi</span>
          </div>
          <ol ref={listRef} aria-label="Peringkat kalurahan">
            {visibleRows.map((row) => (
              <li key={row.code}>
                <button
                  type="button"
                  aria-pressed={selected === row.code}
                  data-hover={hovered === row.code}
                  onPointerEnter={() => setHovered(row.code)}
                  onPointerLeave={() => setHovered(undefined)}
                  onClick={(event) => inspect(row.code, event.currentTarget)}
                >
                  <span className="rank-name">
                    <span>{placement.get(row.code) ?? "–"}</span>
                    {row.name}
                  </span>
                  {maskedOnly(row) ? (
                    <span className="col-span-2">Dilindungi</span>
                  ) : (
                    <>
                      <strong>{number.format(row.visible.visits)}</strong>
                      <span>{share(row.visible.visits)}</span>
                      <span className="rank-track" aria-hidden>
                        <span
                          style={{
                            width:
                              (maximum
                                ? (100 * row.visible.visits) / maximum
                                : 0) + "%",
                          }}
                        />
                      </span>
                    </>
                  )}
                </button>
              </li>
            ))}
          </ol>
          {!visibleRows.length && (
            <p className="region-note">
              {search
                ? "Kalurahan tidak ditemukan."
                : "Belum ada angka yang dapat ditampilkan."}
            </p>
          )}
          {!search && (
            <button
              type="button"
              className="rank-expand"
              aria-expanded={includeEmpty}
              onClick={() => setIncludeEmpty(!includeEmpty)}
            >
              {includeEmpty
                ? "Sembunyikan kalurahan tanpa kunjungan"
                : "Tampilkan semua kalurahan (" +
                  rows.filter((row) => row.district).length +
                  ")"}
            </button>
          )}
          <div className="other-regions">
            {rows
              .filter((row) => !row.district)
              .map((row) => (
                <button
                  key={row.code}
                  type="button"
                  aria-pressed={selected === row.code}
                  onClick={(event) => inspect(row.code, event.currentTarget)}
                >
                  {row.name}
                  <strong>
                    {maskedOnly(row)
                      ? "Dilindungi"
                      : number.format(row.visible.visits)}
                  </strong>
                </button>
              ))}
          </div>
        </section>
      </div>
      <p className="region-note">
        Batas wilayah dari Peta Nusa. Filter diagnosis menggunakan kode ICD-10
        non-Z.
      </p>
    </div>
  );
}
