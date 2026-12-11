"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { ChartNoAxesCombined, ClipboardList, House, LogOut, PanelLeft } from "lucide-react";
import { logout } from "@/app/actions";
import { Button } from "@/components/ui/button";
import { Sidebar, SidebarContent, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem, SidebarProvider, useSidebar } from "@/components/ui/sidebar";

const items = [
  { href: "/", label: "Beranda", icon: House },
  { href: "/laporan", label: "Laporan", icon: ClipboardList },
  { href: "/laporan/analitik", label: "Analitik", icon: ChartNoAxesCombined },
];
const roles = { petugas: "Petugas Puskesmas", dinkes: "Dinas Kesehatan", admin: "Admin HEALINK" };

function PortalFrame({ name, role, children }: { name: string; role: keyof typeof roles; children: React.ReactNode }) {
  const path = usePathname();
  const { toggleSidebar, open, openMobile, isMobile, setOpenMobile } = useSidebar();
  const links = role === "admin" ? items.slice(0, 1) : items;
  const active = path === "/laporan/analitik" ? items[2] : path.startsWith("/laporan") ? items[1] : items[0];

  return <>
    <a className="portal-skip" href="#utama">Lewati ke konten</a>
    <Sidebar collapsible="offcanvas">
      <SidebarHeader className="px-5 pb-6 pt-6">
        <Link href="/" className="text-2xl font-bold tracking-tight" onClick={() => setOpenMobile(false)}>HEALINK</Link>
      </SidebarHeader>
      <SidebarContent className="px-3">
        <nav aria-label="Menu utama">
          <SidebarMenu>
            {links.map(({ href, label, icon: Icon }) => <SidebarMenuItem key={href}>
              <SidebarMenuButton asChild isActive={active.href === href} className="min-h-11 px-3">
                <Link href={href} aria-current={active.href === href ? "page" : undefined} onClick={() => setOpenMobile(false)}>
                  <Icon aria-hidden="true" /><span>{label}</span>
                </Link>
              </SidebarMenuButton>
            </SidebarMenuItem>)}
          </SidebarMenu>
        </nav>
      </SidebarContent>
    </Sidebar>
    <div className="flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden">
      <header className="portal-topbar">
        <Button id="portal-menu-toggle" variant="outline" size="icon" className="size-11 shrink-0" type="button" onClick={toggleSidebar}
          aria-label="Tampilkan atau sembunyikan menu" aria-expanded={isMobile ? openMobile : open}>
          <PanelLeft aria-hidden="true" />
        </Button>
        <div className="min-w-0 flex-1">
          <p className="font-bold">{active.label}</p>
          <p className="portal-muted text-sm">{roles[role]}</p>
        </div>
        <span className="hidden max-w-40 truncate text-sm sm:block">{name}</span>
        <form action={logout}>
          <Button type="submit" variant="outline" className="min-h-11" aria-label="Keluar">
            <LogOut aria-hidden="true" /><span className="hidden sm:inline">Keluar</span>
          </Button>
        </form>
      </header>
      <main id="utama" tabIndex={-1} className="portal-main">{children}</main>
    </div>
  </>;
}

export function PortalShell(props: { name: string; role: keyof typeof roles; children: React.ReactNode }) {
  return <SidebarProvider className="portal-shell h-dvh !min-h-0 overflow-hidden"><PortalFrame {...props} /></SidebarProvider>;
}
