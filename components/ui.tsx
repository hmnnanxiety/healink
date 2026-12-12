import { CircleCheck, Clock, CircleAlert, FileText } from "lucide-react";
import { PendingFilter } from "./pending-filter";
import { Button as ShadcnButton } from "./ui/button";
import { Badge } from "./ui/badge";
import type { ReactNode } from "react";

export function Button({ children }: { children: ReactNode }) {
  return (
    <ShadcnButton type="submit" className="min-h-11">
      {children}
    </ShadcnButton>
  );
}

export function FilterBar({
  action,
  children,
}: {
  action: string;
  children: ReactNode;
}) {
  return (
    <PendingFilter
      action={action}
      className="filters"
      aria-label="Filter laporan"
    >
      {children}
    </PendingFilter>
  );
}

export function DataTable({
  caption,
  columns,
  children,
}: {
  caption: string;
  columns: string[];
  children: ReactNode;
}) {
  return (
    <div
      className="table-region"
      role="region"
      aria-label={caption}
      tabIndex={0}
    >
      <table>
        <caption className="sr-only">{caption}</caption>
        <thead>
          <tr>
            {columns.map((label) => (
              <th key={label} scope="col">
                {label}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>{children}</tbody>
      </table>
    </div>
  );
}

export function StatusBadge({ label }: { label: string }) {
  const Icon = label.includes("Diterima")
    ? CircleCheck
    : /revisi|gagal/i.test(label)
      ? CircleAlert
      : /menunggu|diproses/i.test(label)
        ? Clock
        : FileText;
  return (
    <Badge
      data-tone={
        Icon === CircleCheck
          ? "success"
          : Icon === CircleAlert
            ? "attention"
            : Icon === Clock
              ? "waiting"
              : "neutral"
      }
      variant="secondary"
      className="whitespace-normal px-2 py-1"
    >
      <Icon aria-hidden="true" />
      {label}
    </Badge>
  );
}
