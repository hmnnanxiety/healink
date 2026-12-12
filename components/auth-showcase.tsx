import { Building2, ChartNoAxesCombined, ClipboardCheck } from "lucide-react";
import Image from "next/image";
import { HealinkLogo } from "@/src/components/brand/healink-logo";

const capabilities = [
  { icon: Building2, label: "Integrasi 21 Puskesmas" },
  { icon: ChartNoAxesCombined, label: "Analisis ICD-10 & Epidemiologi" },
  { icon: ClipboardCheck, label: "Verifikasi Mutu Terpadu" },
];

export function AuthShowcase() {
  return (
    <aside className="auth-showcase">
      <div className="auth-brand">
        <HealinkLogo />
        <p className="institution">Dinas Kesehatan Kabupaten Kulon Progo</p>
      </div>
      <div className="auth-story">
        <div className="grid gap-2">
          <h2>Pelaporan dan analitik kesehatan Kulon Progo</h2>
          <p>
            Pantau kunjungan pasien, periksa mutu data, dan tindak lanjuti
            laporan puskesmas.
          </p>
        </div>
        <div className="clinical-frame">
          <Image
            className="clinical-art"
            alt=""
            src="/images/ilustrasi-kesehatan.png"
            width={1000}
            height={750}
            sizes="(max-width: 472px) calc(100vw - 58px), 414px"
          />
        </div>
        <ul className="auth-capabilities">
          {capabilities.map(({ icon: Icon, label }) => (
            <li key={label}>
              <Icon size={20} aria-hidden="true" />
              {label}
            </li>
          ))}
        </ul>
      </div>
    </aside>
  );
}
