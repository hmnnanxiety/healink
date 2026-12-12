import { FileText } from "lucide-react";
import { PendingFilter } from "@/components/pending-filter";
import { FacilityFilter } from "@/components/auth-controls";
import { ActionDialog } from "@/components/action-dialog";
import { remind } from "./remind";
import { ReportUpload } from "@/components/report-upload";
import { requireUser } from "@/lib/auth";
import { Button as OutlineButton } from "@/components/ui/button";
import { DataTable, StatusBadge } from "@/components/ui";
import Link from "next/link";
import { db } from "@/lib/db";
import { reportScope, statusLabels, uploadedAt } from "@/lib/reports";
import type { Prisma } from "@/generated/prisma/client";

export default async function Reports({ searchParams }: PageProps<"/laporan">) {
  const scope = await reportScope();
  const user = await requireUser();
  const params = await searchParams;
  const value = (key: string) =>
    typeof params[key] === "string" ? params[key].trim() : "";
  const facility = value("facility"),
    period = value("period"),
    search = value("search").slice(0, 150);
  const facilities = await db().facility.findMany({
    where: { slug: scope.facilitySlug },
    orderBy: { name: "asc" },
    select: { slug: true, name: true },
  });
  const statuses = (
    Object.keys(statusLabels) as (keyof typeof statusLabels)[]
  ).filter((s) => statusLabels[s].toLowerCase().includes(search.toLowerCase()));
  const rawId = search.replace(/^#/, "");
  const where: Prisma.ReportVersionWhereInput = {
    report: {
      ...scope,
      ...(period && { period }),
      ...(facility && { facility: { slug: facility } }),
    },
    ...(search && {
      OR: [
        {
          report: {
            facility: { name: { contains: search, mode: "insensitive" } },
          },
        },
        { report: { period: { contains: search } } },
        { status: { in: statuses } },
        ...(/^\d{1,19}$/.test(rawId) &&
        BigInt(rawId) <= BigInt("9223372036854775807")
          ? [{ id: BigInt(rawId) }]
          : []),
      ],
    }),
  };
  const officerView = user.role !== "dinkes" || params.view === "petugas";
  const total = await db().reportVersion.count({ where });
  const pages = Math.max(1, Math.ceil(total / 20));
  const page = Math.min(pages, Math.max(1, parseInt(value("p"), 10) || 1));
  const rows = await db().reportVersion.findMany({
    where,
    orderBy: { id: "desc" },
    skip: (page - 1) * 20,
    take: 20,
    select: {
      reminder: { select: { sentAt: true } },
      id: true,
      status: true,
      visits: true,
      createdAt: true,
      report: {
        select: { period: true, facility: { select: { name: true } } },
      },
    },
  });
  const href = (p: number) =>
    "/laporan?" +
    new URLSearchParams({
      view: officerView ? "petugas" : "dinkes",
      facility,
      period,
      search,
      p: String(p),
    });
  return (
    <section className="reports">
      <header>
        <p className="helper">
          {user.role === "admin"
            ? "Administrator"
            : officerView
              ? "Tampilan Petugas Puskesmas"
              : "Tampilan Verifikator Dinkes"}
        </p>
        <h1>Pelaporan &amp; Verifikasi</h1>
      </header>
      {user.role === "dinkes" && (
        <nav
          className="flex flex-wrap gap-4 no-print"
          aria-label="Tampilan pelaporan"
        >
          {[
            ["petugas", "Tampilan Petugas Puskesmas"],
            ["dinkes", "Tampilan Verifikator Dinkes"],
          ].map(([view, label]) => (
            <Link
              key={view}
              aria-current={
                officerView === (view === "petugas") ? "page" : undefined
              }
              href={
                "/laporan?" +
                new URLSearchParams({ facility, period, search, view })
              }
            >
              {label}
            </Link>
          ))}
        </nav>
      )}
      {user.role !== "dinkes" && (
        <ReportUpload facilities={facilities} locked={scope.facilitySlug} />
      )}
      <PendingFilter
        action="/laporan"
        aria-label="Filter laporan"
        className="filters grid! grid-cols-1 items-end gap-4 md:grid-cols-12"
      >
        <input
          type="hidden"
          name="view"
          value={officerView ? "petugas" : "dinkes"}
        />
        <div className="min-w-0 md:col-span-3">
          <FacilityFilter
            key={scope.facilitySlug ?? facility}
            facilities={facilities}
            initial={scope.facilitySlug ?? facility}
            locked={Boolean(scope.facilitySlug)}
          />
        </div>
        <label htmlFor="period" className="min-w-0 md:col-span-3">
          Periode
          <input id="period" type="month" name="period" defaultValue={period} />
        </label>
        <label htmlFor="search" className="min-w-0 md:col-span-4">
          Cari laporan
          <input
            id="search"
            type="search"
            name="search"
            defaultValue={search}
            maxLength={150}
            placeholder="Puskesmas, versi, atau status"
          />
        </label>
        <div className="flex flex-wrap justify-end gap-2 md:col-span-2">
          <OutlineButton
            type="submit"
            className="min-h-[44px] whitespace-nowrap"
          >
            Terapkan
          </OutlineButton>
          <OutlineButton
            variant="outline"
            className="min-h-[44px] whitespace-nowrap"
            asChild
          >
            <Link
              className="no-underline!"
              href={officerView ? "/laporan?view=petugas" : "/laporan"}
            >
              Reset filter
            </Link>
          </OutlineButton>
        </div>
      </PendingFilter>
      {rows.length ? (
        <DataTable
          caption="Versi laporan terbaru lebih dahulu"
          columns={[
            "Puskesmas",
            "Periode",
            "Status",
            "Kunjungan",
            "Diunggah",
            "Versi",
          ]}
        >
          {rows.map((v) => (
            <tr key={String(v.id)}>
              <th scope="row">{v.report.facility.name}</th>
              <td>{v.report.period}</td>
              <td>
                <StatusBadge label={statusLabels[v.status]} />
                {v.reminder && (
                  <p className="helper">
                    Pengingat dikirim {uploadedAt(v.reminder.sentAt)}
                  </p>
                )}
                {!officerView && ["ready", "revision"].includes(v.status) && (
                  <ActionDialog
                    title="Kirim Pengingat"
                    description={
                      "Ingatkan " +
                      v.report.facility.name +
                      " untuk menindaklanjuti laporan " +
                      v.report.period +
                      "."
                    }
                    action={remind.bind(null, String(v.id))}
                  />
                )}
              </td>
              <td>{v.visits?.toLocaleString("id-ID") ?? "—"}</td>
              <td>{uploadedAt(v.createdAt)}</td>
              <td>
                <Link href={"/laporan/" + v.id}>Detail #{String(v.id)}</Link>
              </td>
            </tr>
          ))}
        </DataTable>
      ) : (
        <section
          className="portal-panel grid justify-items-center gap-2 p-5 text-center"
          role="status"
        >
          <FileText aria-hidden="true" className="text-primary" />
          <h2>Belum ada laporan untuk filter ini</h2>
          <p className="text-muted-foreground">
            Ubah periode atau kata kunci untuk melihat laporan lain.
          </p>
        </section>
      )}
      {total > 0 && (
        <nav className="flex flex-wrap gap-4 py-4" aria-label="Halaman riwayat">
          {page > 1 && <Link href={href(page - 1)}>Sebelumnya</Link>}
          <span>
            Halaman {page} dari {pages} · {total} versi
          </span>
          {page < pages && <Link href={href(page + 1)}>Berikutnya</Link>}
        </nav>
      )}
    </section>
  );
}
