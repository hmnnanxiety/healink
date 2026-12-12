"use client";
import { Download, Printer } from "lucide-react";
import dynamic from "next/dynamic";
import { Button } from "./ui/button";
const Chart = dynamic(() => import("./chart"), { ssr: false });
export function ClinicalChart({ rows }: { rows: [string, number][] }) {
  return (
    <div className="h-[320px] w-full">
      <Chart rows={rows} />
    </div>
  );
}
export function ExportSummary({
  title,
  rows,
}: {
  title: string;
  rows: (string | number)[][];
}) {
  function download() {
    const csv = rows
      .map((row) =>
        row
          .map((cell) => {
            let s = String(cell);
            if (/^[=+@\-\t\r]/.test(s)) s = "'" + s;
            return '"' + s.replaceAll('"', '""') + '"';
          })
          .join(","),
      )
      .join("\r\n");
    const url = URL.createObjectURL(
      new Blob(["\uFEFF", csv], { type: "text/csv;charset=utf-8" }),
    );
    const link = document.createElement("a");
    link.href = url;
    link.download = title + ".csv";
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }
  return (
    <div className="no-print flex flex-wrap gap-2">
      <Button type="button" variant="outline" onClick={download}>
        <Download aria-hidden /> Unduh CSV
      </Button>
      <Button type="button" variant="outline" onClick={() => window.print()}>
        <Printer aria-hidden /> Cetak Ringkasan
      </Button>
    </div>
  );
}
