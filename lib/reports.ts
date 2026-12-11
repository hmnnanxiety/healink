import { notFound } from "next/navigation";
import { requireUser } from "./auth";

export const statusLabels = {
  processing: "Memproses backup", ready: "Siap dikirim", review: "Menunggu pemeriksaan",
  revision: "Perlu revisi", accepted: "Diterima", failed: "Gagal",
} as const;

export async function reportScope() {
  const user = await requireUser();
  if (user.role === "admin") notFound();
  return user.role === "petugas" ? { facilitySlug: user.facilitySlug! } : {};
}

export function uploadedAt(date: Date) {
  return new Intl.DateTimeFormat("id-ID", { timeZone: "Asia/Jakarta", dateStyle: "medium", timeStyle: "short" }).format(date) + " WIB";
}
