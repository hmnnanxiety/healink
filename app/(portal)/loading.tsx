import { Skeleton } from "@/components/ui/skeleton";
export default function Loading() {
  return (
    <section aria-busy="true" aria-label="Memuat laporan" className="reports">
      <Skeleton className="h-12" />
      <Skeleton className="h-28" />
      <div className="grid gap-4 sm:grid-cols-3">
        {[1, 2, 3].map((n) => (
          <Skeleton className="h-28" key={n} />
        ))}
      </div>
      <Skeleton className="h-[320px]" />
    </section>
  );
}
