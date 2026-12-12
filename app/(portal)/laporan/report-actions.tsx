import { ActionDialog } from "@/components/action-dialog";
import { Button } from "@/components/ui";
import { changeReportStatus } from "./actions";

export function ReportActions({
  id,
  role,
  status,
}: {
  id: string;
  role: string;
  status: string;
}) {
  if ((role === "petugas" || role === "admin") && status === "ready") {
    return (
      <form
        className="my-6"
        action={changeReportStatus.bind(null, id, "submit")}
      >
        <Button>Kirim ke Dinas Kesehatan</Button>
      </form>
    );
  }

  if (role !== "dinkes" || status !== "review") return null;
  return (
    <section
      className="my-6 grid max-w-xl gap-4"
      aria-labelledby="review-heading"
    >
      <h2 id="review-heading" className="text-xl font-semibold">
        Tinjau laporan
      </h2>
      <ActionDialog
        title="Terima Laporan"
        description="Laporan yang diterima akan masuk ke analitik."
        action={changeReportStatus.bind(null, id, "accept")}
      />
      <ActionDialog
        title="Minta Revisi"
        description="Jelaskan bagian yang perlu diperbaiki petugas."
        note
        action={changeReportStatus.bind(null, id, "revise")}
      />
    </section>
  );
}
