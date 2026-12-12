import { ClinicalDashboard } from "@/components/clinical-dashboard";
export default function Page(props: PageProps<"/mutu">) {
  return <ClinicalDashboard {...props} section="mutu" />;
}
