import { Building2, ChartNoAxesCombined, ClipboardCheck } from "lucide-react";
import Image from "next/image";
import { HealinkLogo } from "@/src/components/brand/healink-logo";
export function AuthShowcase() {
  return (
    <aside className="auth-showcase">
      <div className="auth-story">
        <HealinkLogo />
        <p className="institution">Dinas Kesehatan Kabupaten Kulon Progo</p>
        <h2>Pelaporan dan analitik kesehatan Kulon Progo</h2>
        <p>
          Pantau kunjungan pasien, periksa mutu data, dan tindak lanjuti laporan
          bulanan puskesmas.
        </p>
        <Image
          className="clinical-art"
          alt=""
          src="/images/ilustrasi-kesehatan.png"
          width={500}
          height={280}
          priority
        />
        <ul>
          {[
            [Building2, "Integrasi 21 Puskesmas Kulon Progo"],
            [ChartNoAxesCombined, "Analisis Epidemiologi & ICD-10"],
            [ClipboardCheck, "Verifikasi Laporan & Mutu Terpadu"],
          ].map(([Icon, label]) => {
            const Symbol = Icon as typeof Building2;
            return (
              <li key={String(label)}>
                <Symbol size={20} />
                {String(label)}
              </li>
            );
          })}
        </ul>
      </div>
    </aside>
  );
}
