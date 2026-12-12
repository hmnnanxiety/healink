import { useState, type Ref } from "react";

import { X } from "lucide-react";
import type { Counts, Region } from "@/lib/region-analytics";
import { Button } from "./ui/button";

const count = new Intl.NumberFormat("id-ID");
const percent = new Intl.NumberFormat("id-ID", {
  style: "percent",
  maximumFractionDigits: 1,
});

function Distribution({
  label,
  values,
  total,
}: {
  label: string;
  values: Record<string, number>;
  total: number;
}) {
  return (
    <table>
      <thead>
        <tr>
          <th scope="col">{label}</th>
          <th scope="col">Jumlah</th>
          <th scope="col">%</th>
        </tr>
      </thead>
      <tbody>
        {Object.entries(values)
          .sort((a, b) => b[1] - a[1])
          .map(([key, value]) => (
            <tr key={key}>
              <th scope="row">{key}</th>
              <td>{count.format(value)}</td>
              <td>{total ? percent.format(value / total) : "—"}</td>
            </tr>
          ))}
      </tbody>
    </table>
  );
}
export function RegionDetail({
  row,
  rank,
  filter,
  share,
  nameFor,
  onClose,
  ref,
}: {
  row: Region & { visible: Counts; masked: boolean };
  rank?: number;
  filter: string;
  share: string;
  nameFor: (code: string) => string;
  onClose: () => void;
  ref: Ref<HTMLElement>;
}) {
  const [diagnoses, setDiagnoses] = useState(false);
  const top = Object.entries(row.diagnoses)
    .sort((a, b) => b[1].visits - a[1].visits)
    .slice(0, 10);
  return (
    <section
      className="region-detail"
      aria-labelledby="region-detail"
      tabIndex={-1}
      ref={ref}
    >
      <header>
        <div>
          <h3 id="region-detail">{row.name}</h3>
          <p>
            {row.district && "Kapanewon " + row.district}
            {rank && " · Peringkat #" + rank}
          </p>
        </div>
        <Button
          variant="ghost"
          size="icon"
          aria-label="Tutup detail wilayah"
          onClick={onClose}
        >
          <X />
        </Button>
      </header>
      {row.totals.visits > 0 && (
        <div
          className="detail-switch"
          role="group"
          aria-label="Tampilan rincian"
        >
          <button
            type="button"
            aria-pressed={!diagnoses}
            onClick={() => setDiagnoses(false)}
          >
            Ringkasan
          </button>
          <button
            type="button"
            aria-pressed={diagnoses}
            onClick={() => setDiagnoses(true)}
          >
            Diagnosis
          </button>
        </div>
      )}
      <div
        key={String(diagnoses)}
        className="detail-body"
        data-diagnoses={diagnoses}
        tabIndex={0}
        role="region"
        aria-label="Rincian wilayah"
      >
        <p className="detail-filter">
          {filter}
          {filter !== "Semua kunjungan" && " · " + nameFor(filter)}
        </p>
        <table>
          <thead className="sr-only">
            <tr>
              <th scope="col">Metrik</th>
              <th scope="col">Nilai</th>
            </tr>
          </thead>
          <tbody>
            {(!row.masked || !!row.visible.visits) && (
              <>
                <tr>
                  <th scope="row">Total kunjungan</th>
                  <td>{count.format(row.visible.visits)}</td>
                </tr>
                <tr>
                  <th scope="row">Pasien unik</th>
                  <td>{count.format(row.visible.patients)}</td>
                </tr>
                <tr>
                  <th scope="row">Kontribusi wilayah</th>
                  <td>{share}</td>
                </tr>
              </>
            )}
            {row.masked && (
              <tr>
                <td colSpan={2}>
                  Angka untuk laporan dengan kurang dari 10 pasien unik
                  dilindungi.
                </td>
              </tr>
            )}
          </tbody>
        </table>
        {row.totals.visits > 0 && (
          <>
            {filter !== "Semua kunjungan" && (
              <p className="detail-filter">Semua kunjungan di {row.name}</p>
            )}
            <Distribution
              label="Jenis kelamin"
              values={row.totals.sexes}
              total={row.totals.visits}
            />
            <Distribution
              label="Cara bayar"
              values={row.totals.payers}
              total={row.totals.visits}
            />
            <table className="detail-codes">
              <caption className="pb-2 text-left text-sm font-semibold">
                Diagnosis terbanyak · Semua kunjungan
              </caption>
              <thead>
                <tr>
                  <th scope="col">ICD-10</th>
                  <th scope="col">Diagnosis</th>
                  <th scope="col">Kasus</th>
                </tr>
              </thead>
              <tbody>
                {top.map(([code, n]) => (
                  <tr key={code}>
                    <th scope="row">{code}</th>
                    <td>{nameFor(code)}</td>
                    <td>{count.format(n.visits)}</td>
                  </tr>
                ))}
                {!!row.suppressed.length && (
                  <tr>
                    <td colSpan={3}>
                      Diagnosis dengan kurang dari 10 pasien unik dirahasiakan.
                    </td>
                  </tr>
                )}
                {!top.length && !row.suppressed.length && (
                  <tr>
                    <td colSpan={3}>Belum ada diagnosis yang tercatat.</td>
                  </tr>
                )}
              </tbody>
            </table>
          </>
        )}
      </div>
    </section>
  );
}
