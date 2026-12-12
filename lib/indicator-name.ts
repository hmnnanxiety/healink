const indicators: Record<string, string> = {
  patient_id: "Nomor pasien",
  nama: "Nama pasien",
  sex_id: "Jenis kelamin",
  keluhan_utama: "Keluhan utama",
  diagnosis_fisik: "Hasil pemeriksaan fisik",
  disease_id: "Diagnosis",
  visit_worker_id: "Petugas kunjungan",
  anamnesis_worker_id: "Petugas anamnesis",
  tanggal: "Tanggal kunjungan",
  unit_id: "Unit layanan",
};
export function indicatorName(key: string) {
  return Object.hasOwn(indicators, key)
    ? indicators[key]
    : key.replaceAll("_", " ");
}
