import { Button as ShadcnButton } from "./ui/button";
import { Badge } from "./ui/badge";
import type { ReactNode } from "react";

export function Button({ children }: { children: ReactNode }) {
  return <ShadcnButton type="submit" className="min-h-11">{children}</ShadcnButton>;
}

export function FilterBar({ action, children }: { action: string; children: ReactNode }) {
  return <form action={action} className="filters" aria-label="Filter laporan">{children}</form>;
}

export function DataTable({ caption, columns, children }: {
  caption: string; columns: string[]; children: ReactNode;
}) {
  return <div className="table-region" role="region" aria-label={caption} tabIndex={0}>
    <table><caption className="sr-only">{caption}</caption>
      <thead><tr>{columns.map(label => <th key={label} scope="col">{label}</th>)}</tr></thead>
      <tbody>{children}</tbody>
    </table>
  </div>;
}

export function StatusBadge({ label }: { label: string }) {
  return <Badge variant="secondary" className="whitespace-normal px-2 py-1">{label}</Badge>;
}