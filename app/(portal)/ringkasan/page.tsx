import { ClinicalDashboard } from "@/components/clinical-dashboard";
export default function Page(props: PageProps<"/ringkasan">) {
  return <ClinicalDashboard {...props} section="ringkasan" />;
}
