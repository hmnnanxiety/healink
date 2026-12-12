import type { Metadata } from "next";
import localFont from "next/font/local";
import NextTopLoader from "nextjs-toploader";
import "./globals.css";

const eudoxus = localFont({
  src: [
    { path: "./fonts/EudoxusSans-Regular.ttf", weight: "400" },
    { path: "./fonts/EudoxusSans-Medium.ttf", weight: "500" },
    { path: "./fonts/EudoxusSans-Bold.ttf", weight: "700" },
  ],
  variable: "--font-eudoxus",
  display: "swap",
  adjustFontFallback: false,
});

export const metadata: Metadata = { title: "HEALINK" };
export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html lang="id" className={eudoxus.variable}>
      <body>
        <NextTopLoader
          color="#0f5c56"
          height={3}
          showSpinner={false}
          shadow="0 0 8px #0d9488"
        />
        {children}
      </body>
    </html>
  );
}
