import { requireUser } from "./auth";

export const statusLabels = {
  processing: "Sedang Diproses",
  ready: "Siap dikirim",
  review: "Menunggu Verifikasi",
  revision: "Perlu Revisi",
  accepted: "Diterima Dinkes",
  failed: "Berkas gagal dibaca",
} as const;

export async function reportScope() {
  const user = await requireUser();

  return user.role === "petugas" ? { facilitySlug: user.facilitySlug! } : {};
}

export function uploadedAt(date: Date) {
  return (
    new Intl.DateTimeFormat("id-ID", {
      timeZone: "Asia/Jakarta",
      dateStyle: "medium",
      timeStyle: "short",
    }).format(date) + " WIB"
  );
}
