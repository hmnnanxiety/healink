import type { Metadata } from "next";
import localFont from "next/font/local";
import "./globals.css";

const eudoxus = localFont({
  src: [
    { path: "./fonts/EudoxusSans-Regular.ttf", weight: "400" },
    { path: "./fonts/EudoxusSans-Medium.ttf", weight: "500" },
    { path: "./fonts/EudoxusSans-Bold.ttf", weight: "700" },
  ],
  variable: "--font-eudoxus",
  display: "swap",
});

export const metadata: Metadata = { title: "HEALINK" };
export default function RootLayout({ children }: LayoutProps<"/">) {
  return <html lang="id" className={eudoxus.variable}><body>{children}</body></html>;
}
