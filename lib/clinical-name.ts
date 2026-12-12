export const terms: Record<string, string> = {
  "J06.9": "Infeksi saluran napas atas akut",
  J00: "Nasofaringitis akut (selesma)",
  I11: "Penyakit jantung hipertensif",
  G44: "Sindrom nyeri kepala lainnya",
  "E11.4": "Diabetes melitus tipe 2 dengan komplikasi saraf",
  M19: "Artrosis lainnya",
  "M79.0": "Rematik yang tidak dirinci",
  "M79.1": "Nyeri otot",
  I10: "Hipertensi primer",
  E11: "Diabetes melitus tipe 2",
  K30: "Dispepsia atau gangguan pencernaan",
  K1: "Kunjungan antenatal pertama",
  K4: "Cakupan empat kunjungan antenatal",
  RCA: "Analisis akar penyebab",
};

const diagnosisGroups = [
  ["AB", "Penyakit infeksi dan parasit"],
  ["C", "Neoplasma ganas"],
  ["D", "Neoplasma atau gangguan darah dan kekebalan"],
  ["E", "Gangguan hormon, gizi, atau metabolisme"],
  ["F", "Gangguan kesehatan jiwa dan perilaku"],
  ["G", "Penyakit sistem saraf"],
  ["H", "Gangguan mata atau telinga"],
  ["I", "Penyakit jantung dan pembuluh darah"],
  ["J", "Penyakit saluran pernapasan"],
  ["K", "Penyakit sistem pencernaan"],
  ["L", "Penyakit kulit"],
  ["M", "Gangguan otot, sendi, atau jaringan ikat"],
  ["N", "Gangguan sistem kemih atau reproduksi"],
  ["O", "Kondisi terkait kehamilan dan persalinan"],
  ["P", "Kondisi sekitar kelahiran"],
  ["Q", "Kelainan bawaan"],
  ["R", "Gejala atau temuan pemeriksaan"],
  ["ST", "Cedera atau keracunan"],
  ["VWXY", "Penyebab luar cedera atau penyakit"],
  ["Z", "Faktor yang memengaruhi layanan kesehatan"],
];
export function termDescription(label: string) {
  if (Object.hasOwn(terms, label)) return terms[label];
  if (/^[A-Z][0-9]{2}(?:\.[A-Z0-9]+)?$/.test(label)) {
    const group = diagnosisGroups.find(([letters]) =>
      letters.includes(label[0]),
    );
    return group
      ? "Kelompok diagnosis: " + group[1].toLowerCase()
      : "Kode diagnosis pada laporan SIMPUS";
  }
  return null;
}
export function clinicalName(label: string) {
  const description = termDescription(label);
  return description ? description + " (" + label + ")" : label;
}
