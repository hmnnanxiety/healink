import { Button } from "@/components/ui";
import { changeReportStatus } from "./actions";

export function ReportActions({ id, role, status }: { id: string; role: string; status: string }) {
  if (role === "petugas" && status === "ready") {
    return <form className="my-6" action={changeReportStatus.bind(null, id, "submit")}>
      <Button>Kirim ke Dinas Kesehatan</Button>
    </form>;
  }

  if (role !== "dinkes" || status !== "review") return null;
  return <section className="my-6 grid max-w-xl gap-4" aria-labelledby="review-heading">
    <h2 id="review-heading" className="text-xl font-semibold">Tinjau laporan</h2>
    <form action={changeReportStatus.bind(null, id, "accept")}>
      <Button>Terima laporan</Button>
    </form>
    <form className="grid gap-3 rounded-lg border p-4" action={changeReportStatus.bind(null, id, "revise")}>
      <label htmlFor="revision-note" className="font-semibold">Catatan revisi</label>
      <p id="revision-help">Jelaskan yang perlu diperbaiki. Maksimal 2.000 karakter.</p>
      <textarea id="revision-note" name="note" rows={4} required maxLength={2000}
        aria-describedby="revision-help" className="w-full rounded border p-3" />
      <div><Button>Minta revisi</Button></div>
    </form>
  </section>;
}
