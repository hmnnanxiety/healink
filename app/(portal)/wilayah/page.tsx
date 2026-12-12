import { ClinicalDashboard } from "@/components/clinical-dashboard";
export default function Page(props: PageProps<"/wilayah">) {
  return <ClinicalDashboard {...props} section="wilayah" />;
}
