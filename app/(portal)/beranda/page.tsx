import { FacilityFilter } from "@/components/auth-controls";
import Link from "next/link";
import { requireUser, accessibleFacilities } from "@/lib/auth";
import { db } from "@/lib/db";
import { statusLabels, uploadedAt } from "@/lib/reports";
import { MetricCard } from "@/components/analytics";
import { Button, FilterBar, DataTable, StatusBadge } from "@/components/ui";
export default async function Home({ searchParams }: PageProps<"/beranda">) {
  const user = await requireUser(),
    facilities = await accessibleFacilities(),
    params = await searchParams;
  const period =
    typeof params.period === "string" &&
    /^\d{4}-(0[1-9]|1[0-2])$/.test(params.period)
      ? params.period
      : new Intl.DateTimeFormat("sv-SE", {
          timeZone: "Asia/Jakarta",
          year: "numeric",
          month: "2-digit",
        }).format(new Date());
  const slug =
    user.facilitySlug ??
    (typeof params.facility === "string" ? params.facility : "");
  const visible = facilities.filter((f) => !slug || f.slug === slug);
  if (user.role === "admin")
    return (
      <section className="reports">
        <h1>Beranda HEALINK</h1>
        <p>Selamat datang, {user.name}.</p>
        <section className="portal-panel">
          <h2>Puskesmas dalam cakupan akun</h2>
          <ul>
            {visible.map((f) => (
              <li key={f.slug}>{f.name}</li>
            ))}
          </ul>
        </section>
      </section>
    );
  const reports = await db().report.findMany({
    where: { period, facilitySlug: { in: visible.map((f) => f.slug) } },
    select: {
      facilitySlug: true,
      versions: {
        orderBy: { id: "desc" },
        take: 1,
        select: { id: true, status: true, updatedAt: true },
      },
    },
  });
  const latest = new Map(reports.map((r) => [r.facilitySlug, r.versions[0]]));
  const activity = visible
    .flatMap((f) => {
      const v = latest.get(f.slug);
      return v ? [{ ...v, name: f.name }] : [];
    })
    .sort((a, b) => b.updatedAt.getTime() - a.updatedAt.getTime());
  return (
    <section className="reports">
      <header>
        <p className="helper">Kabupaten Kulon Progo</p>
        <h1>Beranda HEALINK</h1>
        <p>Selamat datang, {user.name}. Pantau pelaporan bulanan puskesmas.</p>
      </header>
      <FilterBar action="/beranda">
        <FacilityFilter
          key={slug}
          facilities={facilities}
          initial={slug}
          locked={Boolean(user.facilitySlug)}
        />
        <label htmlFor="period">
          Periode
          <input
            id="period"
            type="month"
            name="period"
            defaultValue={period}
            required
          />
        </label>
        <Button>Terapkan</Button>
      </FilterBar>
      <dl className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <MetricCard
          detail={new Intl.DateTimeFormat("id-ID", {
            month: "long",
            year: "numeric",
            timeZone: "UTC",
          }).format(new Date(period + "-01T00:00:00Z"))}
          label="Puskesmas dalam cakupan"
          value={visible.length}
        />
        <MetricCard
          detail={new Intl.DateTimeFormat("id-ID", {
            month: "long",
            year: "numeric",
            timeZone: "UTC",
          }).format(new Date(period + "-01T00:00:00Z"))}
          label="Belum mengunggah"
          value={visible.length - activity.length}
        />
        <MetricCard
          detail={new Intl.DateTimeFormat("id-ID", {
            month: "long",
            year: "numeric",
            timeZone: "UTC",
          }).format(new Date(period + "-01T00:00:00Z"))}
          label="Menunggu verifikasi"
          value={activity.filter((v) => v.status === "review").length}
        />
        <MetricCard
          detail={new Intl.DateTimeFormat("id-ID", {
            month: "long",
            year: "numeric",
            timeZone: "UTC",
          }).format(new Date(period + "-01T00:00:00Z"))}
          label="Diterima Dinkes"
          value={activity.filter((v) => v.status === "accepted").length}
        />
      </dl>
      <div className="grid items-start gap-4 xl:grid-cols-[3fr_2fr]">
        <section className="grid gap-4">
          <h2>Kepatuhan pelaporan</h2>
          <DataTable
            caption={"Status puskesmas periode " + period}
            columns={["Puskesmas", "Status laporan"]}
          >
            {visible.map((f) => {
              const v = latest.get(f.slug);
              return (
                <tr key={f.slug}>
                  <th scope="row">{f.name}</th>
                  <td>
                    <StatusBadge
                      label={v ? statusLabels[v.status] : "Belum mengunggah"}
                    />
                  </td>
                </tr>
              );
            })}
          </DataTable>
        </section>
        <section className="portal-panel grid gap-4">
          <h2>Aktivitas terakhir</h2>
          {activity.length ? (
            <ol>
              {activity.slice(0, 6).map((v) => (
                <li className="border-b py-3" key={String(v.id)}>
                  <Link className="activity-row" href={"/laporan/" + v.id}>
                    <span>
                      {v.name}
                      <small className="block helper">
                        {uploadedAt(v.updatedAt)}
                      </small>
                    </span>
                    <StatusBadge label={statusLabels[v.status]} />
                  </Link>
                </li>
              ))}
            </ol>
          ) : (
            <p>Belum ada laporan untuk periode ini.</p>
          )}
          <Link href="/laporan">Buka pelaporan dan verifikasi</Link>
        </section>
      </div>
    </section>
  );
}
