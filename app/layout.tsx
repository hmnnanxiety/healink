import type { Metadata } from "next";
import "./globals.css";
export const metadata: Metadata = { title: "HEALINK" };
export default function RootLayout({ children }: LayoutProps<"/">) {
  return <html lang="id"><body className="flex min-h-screen flex-col">{children}</body></html>;
}
