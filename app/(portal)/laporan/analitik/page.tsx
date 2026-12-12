import { ClinicalDashboard } from "@/components/clinical-dashboard";
export default function Page(props: PageProps<"/laporan/analitik">) {
  return <ClinicalDashboard {...props} section="semua" />;
}
