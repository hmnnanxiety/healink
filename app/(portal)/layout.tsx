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
  if (user.role === "dinkes") {
    const submissions = await db().reportVersion.findMany({
      where: { status: "review", submittedAt: { not: null } },
      orderBy: { submittedAt: "desc" },
      take: 20,
      select: {
        id: true,
        submittedAt: true,
        report: {
          select: { period: true, facility: { select: { name: true } } },
        },
      },
    });
    for (const v of submissions)
      notices.push({
        href: "/laporan/" + v.id,
        label:
          "Menunggu verifikasi · " +
          v.report.facility.name +
          " · " +
          v.report.period,
        stamp: v.submittedAt!.toISOString(),
      });
    notices.sort((a, b) => b.stamp.localeCompare(a.stamp));
  }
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
