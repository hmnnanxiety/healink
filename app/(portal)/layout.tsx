import { PortalShell } from "@/components/portal-shell";
import { requireUser } from "@/lib/auth";

export default async function Layout({ children }: { children: React.ReactNode }) {
  const { name, role } = await requireUser();
  return <PortalShell name={name} role={role}>{children}</PortalShell>;
}
