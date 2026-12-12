import { AppShell } from "@/components/layout/app-shell";
import { requireUser } from "@/lib/auth";
import { db } from "@/lib/db";
export default async function Layout({
  children,
}: {
  children: React.ReactNode;
}) {
  const user = await requireUser();
  const facility = user.facilitySlug
    ? await db().facility.findUnique({
        where: { slug: user.facilitySlug },
        select: { name: true },
      })
    : null;
  const reminders =
    user.role === "admin"
      ? []
      : await db().reportReminder.findMany({
          where: {
            version: {
              report: {
                facilitySlug:
                  user.role === "petugas" ? user.facilitySlug! : undefined,
              },
            },
          },
          orderBy: { sentAt: "desc" },
          take: 20,
          select: {
            sentAt: true,
            version: {
              select: {
                id: true,
                report: {
                  select: {
                    period: true,
                    facility: { select: { name: true } },
                  },
                },
              },
            },
          },
        });
  const notices = reminders.map((r) => ({
    href: "/laporan/" + r.version.id,
    label: r.version.report.facility.name + " · " + r.version.report.period,
    stamp: r.sentAt.toISOString(),
  }));
  return (
    <AppShell
      name={user.name}
      role={user.role}
      accountId={String(user.id)}
      notices={notices}
      facility={facility?.name ?? ""}
    >
      {children}
    </AppShell>
  );
}
