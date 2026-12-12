"use client";
import {
  BarChart,
  Bar,
  XAxis,
  YAxis,
  Tooltip,
  ResponsiveContainer,
  CartesianGrid,
} from "recharts";
export default function Chart({ rows }: { rows: [string, number][] }) {
  return (
    <ResponsiveContainer width="100%" height="100%">
      <BarChart
        layout="vertical"
        data={rows.map(([label, total]) => ({ label, total }))}
        margin={{ right: 24 }}
      >
        <CartesianGrid horizontal={false} stroke="var(--border)" />
        <XAxis
          type="number"
          allowDecimals={false}
          tick={{ fill: "var(--muted-foreground)", fontSize: 13 }}
          tickFormatter={(n) => n.toLocaleString("id-ID")}
        />
        <YAxis
          type="category"
          dataKey="label"
          width={105}
          tick={{ fill: "var(--foreground)", fontSize: 13 }}
          tickFormatter={(s) => (s.length > 14 ? s.slice(0, 13) + "…" : s)}
        />
        <Tooltip
          formatter={(n) => [Number(n).toLocaleString("id-ID"), "Jumlah"]}
        />
        <Bar
          dataKey="total"
          fill="var(--primary)"
          maxBarSize={24}
          isAnimationActive={false}
        />
      </BarChart>
    </ResponsiveContainer>
  );
}
