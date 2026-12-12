"use client";
import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  Activity,
  ChartNoAxesCombined,
  ClipboardCheck,
  ClipboardList,
  Hospital,
  House,
  MapPin,
  PanelLeft,
  Settings,
  Users,
} from "lucide-react";
import { AccountControls, type Notice } from "@/components/account-controls";
import { Button } from "@/components/ui/button";
import { TooltipProvider } from "@/components/ui/tooltip";
import {
  Sidebar,
  SidebarContent,
  SidebarHeader,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarProvider,
  useSidebar,
} from "@/components/ui/sidebar";
const navigation = [
  {
    title: "Ringkasan Utama",
    items: [
      { href: "/beranda", label: "Beranda", Icon: House },
      {
        href: "/ringkasan",
        label: "Ringkasan Kunjungan",
        Icon: ChartNoAxesCombined,
      },
    ],
  },
  {
    title: "Analisis Kesehatan",
    items: [
      { href: "/pasien", label: "Profil Pasien", Icon: Users },
      { href: "/wilayah", label: "Sebaran Wilayah", Icon: MapPin },
      { href: "/layanan", label: "Penyakit & Layanan", Icon: Activity },
      { href: "/mutu", label: "Program & Mutu", Icon: ClipboardCheck },
    ],
  },
  {
    title: "Pelaporan & Akun",
    items: [
      {
        href: "/laporan",
        label: "Pelaporan & Verifikasi",
        Icon: ClipboardList,
      },
      { href: "/pengguna", label: "Manajemen Pengguna", Icon: Users },
      { href: "/akun", label: "Pengaturan Akun", Icon: Settings },
    ],
  },
];
const roles = {
  admin: "Administrator",
  petugas: "Petugas Puskesmas",
  dinkes: "Dinas Kesehatan",
};
type Props = {
  role: keyof typeof roles;
  facility: string;
  name: string;
  accountId: string;
  notices: Notice[];
  children: React.ReactNode;
};
function Frame({ role, facility, name, accountId, notices, children }: Props) {
  const path = usePathname();
  const { open, openMobile, isMobile, toggleSidebar, setOpenMobile } =
    useSidebar();
  const group =
    navigation.find((g) =>
      g.items.some((item) => path.startsWith(item.href)),
    ) ?? navigation[0];
  const active =
    group.items.find((item) => path.startsWith(item.href)) ?? group.items[0];
  return (
    <>
      <a className="portal-skip" href="#utama">
        Lewati ke konten
      </a>
      <Sidebar collapsible="icon">
        <SidebarHeader className="px-5 py-6">
          <Link
            href="/beranda"
            aria-label="HEALINK Beranda"
            className="text-2xl font-bold tracking-tight"
            onClick={() => setOpenMobile(false)}
          >
            <Hospital className="hidden group-data-[collapsible=icon]:block" />
            <span className="group-data-[collapsible=icon]:hidden">
              HEALINK
            </span>
          </Link>
        </SidebarHeader>
        <SidebarContent className="px-3">
          <nav aria-label="Menu utama">
            {navigation.map((group) => {
              const links = group.items.filter((item) =>
                item.href === "/pengguna"
                  ? role !== "petugas"
                  : role !== "admin" ||
                    ["/beranda", "/akun"].includes(item.href),
              );
              return (
                links.length > 0 && (
                  <div key={group.title}>
                    <p className="group-label group-data-[collapsible=icon]:sr-only">
                      {group.title}
                    </p>
                    <SidebarMenu>
                      {links.map(({ label, href, Icon }) => (
                        <SidebarMenuItem key={href}>
                          <SidebarMenuButton
                            asChild
                            tooltip={label}
                            isActive={active.href === href}
                          >
                            <Link
                              href={href}
                              aria-label={label}
                              aria-current={
                                active.href === href ? "page" : undefined
                              }
                              onClick={() => setOpenMobile(false)}
                            >
                              <Icon aria-hidden />
                              <span>{label}</span>
                            </Link>
                          </SidebarMenuButton>
                        </SidebarMenuItem>
                      ))}
                    </SidebarMenu>
                  </div>
                )
              );
            })}
          </nav>
        </SidebarContent>
      </Sidebar>
      <div className="flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden">
        <header className="portal-topbar">
          <Button
            variant="outline"
            size="icon"
            id="portal-menu-toggle"
            onClick={toggleSidebar}
            aria-label="Tampilkan atau sembunyikan menu"
            aria-expanded={isMobile ? openMobile : open}
          >
            <PanelLeft />
          </Button>
          <div className="min-w-0 flex-1">
            <nav
              aria-label="Jejak navigasi"
              className="flex items-center gap-2 truncate"
            >
              <span className="helper hidden sm:inline">{group.title} /</span>
              <span aria-current="page" className="truncate font-medium">
                {active.label}
              </span>
            </nav>
            <p className="context-pill">{facility || roles[role]}</p>
          </div>
          <AccountControls
            name={name}
            accountId={accountId}
            notices={notices}
          />
        </header>
        <main className="portal-main" id="utama" tabIndex={-1}>
          {children}
        </main>
      </div>
    </>
  );
}
export function AppShell(props: Props) {
  return (
    <TooltipProvider>
      <SidebarProvider className="portal-shell h-dvh !min-h-0 overflow-hidden">
        <Frame {...props} />
      </SidebarProvider>
    </TooltipProvider>
  );
}
