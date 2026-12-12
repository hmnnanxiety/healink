import { notFound } from "next/navigation";
import Link from "next/link";
import { requireUser } from "@/lib/auth";
import { db } from "@/lib/db";
import { AccountDialog } from "@/components/account-dialog";
import { FacilityFields, IdentityFields } from "@/components/account-fields";
import { MetricCard } from "@/components/analytics";
import { DataTable, StatusBadge } from "@/components/ui";
import { manageAccount } from "./actions";

const roles = {
  admin: "Administrator",
  dinkes: "Dinas Kesehatan",
  petugas: "Petugas Puskesmas",
};
const labels = {
  active: "Aktif",
  pending: "Menunggu Persetujuan",
  inactive: "Nonaktif",
};

export default async function Users({ searchParams }: PageProps<"/pengguna">) {
  const actor = await requireUser();
  if (actor.role === "petugas") notFound();
  const params = await searchParams;
  const requested = Number(params.halaman);
  const [counts, facilities] = await Promise.all([
    db().user.groupBy({ by: ["status"], _count: true }),
    db().facility.findMany({
      where: { active: true },
      select: { slug: true, name: true },
      orderBy: { name: "asc" },
    }),
  ]);
  const count = (status: keyof typeof labels) =>
    counts.find((row) => row.status === status)?._count ?? 0;
  const total = counts.reduce((sum, row) => sum + row._count, 0);
  const pages = Math.max(1, Math.ceil(total / 20));
  const page = Number.isSafeInteger(requested)
    ? Math.max(1, Math.min(pages, requested))
    : 1;
  const users = await db().user.findMany({
    orderBy: [{ status: "desc" }, { id: "desc" }],
    skip: (page - 1) * 20,
    take: 20,
    select: {
      id: true,
      name: true,
      email: true,
      role: true,
      facility: { select: { name: true } },
      qualityTeam: true,
      status: true,
    },
  });
  return (
    <section className="reports account-admin">
      <header>
        <h1>Manajemen Pengguna</h1>
        <p>Kelola pendaftaran dan akses petugas puskesmas.</p>
      </header>
      <dl className="grid gap-4 sm:grid-cols-3">
        <MetricCard
          detail="Direktori pengguna"
          label="Total Akun"
          value={total}
        />
        <MetricCard
          detail="Direktori pengguna"
          label="Menunggu Persetujuan"
          value={count("pending")}
        />
        <MetricCard
          detail="Direktori pengguna"
          label="Aktif"
          value={count("active")}
        />
      </dl>
      <div className="flex flex-wrap gap-4">
        <AccountDialog
          label="Tambah Akun Nakes"
          subject="Akun langsung aktif. Salin kata sandi awal untuk disampaikan kepada petugas."
          action={manageAccount.bind(null, "create", "")}
        >
          <IdentityFields />
          <FacilityFields facilities={facilities} />
        </AccountDialog>
        {actor.role === "admin" && (
          <AccountDialog
            label="Tambah Akun Dinkes"
            subject="Akun langsung aktif dan dapat memverifikasi laporan."
            action={manageAccount.bind(null, "create-dinkes", "")}
          >
            <IdentityFields />
          </AccountDialog>
        )}
      </div>
      <DataTable
        caption="Daftar pengguna HEALINK"
        columns={[
          "Nama",
          "Email",
          "Peran",
          "Puskesmas",
          "Tim Mutu",
          "Status",
          "Tindakan",
        ]}
      >
        {users.map((user) => (
          <tr key={String(user.id)}>
            <th scope="row">{user.name}</th>
            <td>{user.email}</td>
            <td>{roles[user.role]}</td>
            <td>{user.facility?.name ?? "—"}</td>
            <td>{user.qualityTeam ? "Ya" : "—"}</td>
            <td>
              <StatusBadge label={labels[user.status]} />
            </td>
            <td>
              {(user.role === "petugas" ||
                (user.role === "dinkes" && actor.role === "admin")) && (
                <div className="flex flex-wrap gap-2">
                  <AccountDialog
                    label={
                      user.status === "pending"
                        ? "Setujui Pendaftaran"
                        : user.status === "active"
                          ? "Nonaktifkan"
                          : "Aktifkan"
                    }
                    subject={user.name + " · " + user.email}
                    action={manageAccount.bind(
                      null,
                      user.status === "pending"
                        ? "approve"
                        : user.status === "active"
                          ? "deactivate"
                          : "activate",
                      String(user.id),
                    )}
                  />
                  {user.status === "active" && (
                    <AccountDialog
                      label="Reset Kata Sandi"
                      subject={
                        "Kata sandi sementara akan menggantikan kata sandi " +
                        user.name +
                        " dan mengakhiri sesi perangkatnya."
                      }
                      action={manageAccount.bind(
                        null,
                        "reset",
                        String(user.id),
                      )}
                    />
                  )}
                </div>
              )}
            </td>
          </tr>
        ))}
      </DataTable>
      {pages > 1 && (
        <nav aria-label="Halaman pengguna" className="flex items-center gap-4">
          {page > 1 && (
            <Link href={"/pengguna?halaman=" + (page - 1)}>Sebelumnya</Link>
          )}
          <span>
            Halaman {page} dari {pages}
          </span>
          {page < pages && (
            <Link href={"/pengguna?halaman=" + (page + 1)}>Berikutnya</Link>
          )}
        </nav>
      )}
    </section>
  );
}
