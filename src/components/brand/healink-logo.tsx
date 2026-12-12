import Image from "next/image";
export function HealinkLogo({ subtitle = false }: { subtitle?: boolean }) {
  return (
    <span className="healink-lockup">
      <Image src="/images/healink-logo.svg" width={48} height={36} alt="" />
      <span className="brand-type group-data-[collapsible=icon]:hidden">
        HEALINK{subtitle && <small>Kab. Kulon Progo</small>}
      </span>
    </span>
  );
}
