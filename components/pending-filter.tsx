"use client";
import { useTransition } from "react";
import { useRouter } from "nextjs-toploader/app";
import { Skeleton } from "./ui/skeleton";
export function PendingFilter({
  action,
  children,
  ...props
}: React.ComponentProps<"form"> & { action: string }) {
  const [pending, start] = useTransition();
  const router = useRouter();
  return (
    <>
      <form
        action={action}
        {...props}
        onSubmit={(e) => {
          e.preventDefault();
          const search = new URLSearchParams();
          new FormData(e.currentTarget).forEach((v, k) => {
            if (typeof v === "string" && v) search.set(k, v);
          });
          start(() => router.push(action + "?" + search.toString()));
        }}
      >
        {children}
      </form>
      {pending && (
        <div
          role="status"
          className="pointer-events-none sticky top-0 z-10 h-0"
        >
          <div className="grid gap-4 bg-canvas">
            <span className="sr-only">Menerapkan filter</span>
            <div className="grid grid-cols-3 gap-4">
              {[1, 2, 3].map((i) => (
                <Skeleton className="h-28" key={i} />
              ))}
            </div>
            <Skeleton className="h-[320px]" />
          </div>
        </div>
      )}
    </>
  );
}
