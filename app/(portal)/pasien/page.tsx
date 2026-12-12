import { ClinicalDashboard } from "@/components/clinical-dashboard";
export default function Page(props: PageProps<"/pasien">) {
  return <ClinicalDashboard {...props} section="pasien" />;
}
