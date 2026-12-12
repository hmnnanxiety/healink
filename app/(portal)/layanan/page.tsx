import { ClinicalDashboard } from "@/components/clinical-dashboard";
export default function Page(props: PageProps<"/layanan">) {
  return <ClinicalDashboard {...props} section="layanan" />;
}
