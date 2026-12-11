import type { ReactNode } from "react";

export function Button({ children }: { children: ReactNode }) {
  return <button type="submit" className="ui-button">{children}</button>;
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
  return <span className="ui-badge">{label}</span>;
}