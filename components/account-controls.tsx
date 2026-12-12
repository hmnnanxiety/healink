"use client";
import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { Bell, UserRound } from "lucide-react";
import { logout } from "@/app/actions";
import { Popover, PopoverTrigger, PopoverContent } from "./ui/popover";
import {
  DropdownMenu,
  DropdownMenuTrigger,
  DropdownMenuContent,
  DropdownMenuItem,
} from "./ui/dropdown-menu";
import {
  Dialog,
  DialogTitle,
  DialogDescription,
  DialogContent,
} from "./ui/dialog";
import { Button } from "./ui/button";
export type Notice = { href: string; label: string; stamp: string };
export function AccountControls({
  name,
  notices,
  accountId,
}: {
  name: string;
  notices: Notice[];
  accountId: string;
}) {
  const router = useRouter(),
    key = "healink.notices." + accountId;
  const [seen, setSeen] = useState(""),
    [confirm, setConfirm] = useState(false);
  useEffect(() => {
    const t = setTimeout(() => setSeen(localStorage.getItem(key) ?? ""), 0);
    const refresh = () => {
      if (document.visibilityState === "visible") router.refresh();
    };
    const onStorage = (event: StorageEvent) => {
      if (event.key === "healink.reports.updated") refresh();
    };
    window.addEventListener("storage", onStorage);
    document.addEventListener("visibilitychange", refresh);
    const poll = setInterval(() => {
      if (document.visibilityState === "visible") router.refresh();
    }, 30000);
    return () => {
      clearTimeout(t);
      clearInterval(poll);
      window.removeEventListener("storage", onStorage);
      document.removeEventListener("visibilitychange", refresh);
    };
  }, [key, router]);
  const unread = notices.filter((n) => n.stamp > seen).length;
  return (
    <>
      <Popover
        onOpenChange={(open) => {
          if (open && notices[0]) {
            setSeen(notices[0].stamp);
            localStorage.setItem(key, notices[0].stamp);
          }
        }}
      >
        <PopoverTrigger asChild>
          <Button
            variant="outline"
            aria-label={"Notifikasi, " + unread + " belum dibaca"}
          >
            <Bell />
            {unread > 0 && unread}
          </Button>
        </PopoverTrigger>
        <PopoverContent align="end">
          <h3>Notifikasi laporan</h3>
          {notices.length ? (
            <ul>
              {notices.map((n) => (
                <li key={n.href + n.stamp}>
                  <Link className="block py-3 underline" href={n.href}>
                    {n.label}
                  </Link>
                </li>
              ))}
            </ul>
          ) : (
            <p>Belum ada notifikasi laporan.</p>
          )}
        </PopoverContent>
      </Popover>
      <DropdownMenu>
        <DropdownMenuTrigger asChild>
          <Button variant="outline" aria-label={"Profil " + name}>
            <UserRound />
            <span className="hidden sm:inline">{name}</span>
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
          <DropdownMenuItem asChild>
            <Link href="/akun">Pengaturan Akun</Link>
          </DropdownMenuItem>
          <DropdownMenuItem onSelect={() => setConfirm(true)}>
            Keluar
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
      <Dialog open={confirm} onOpenChange={setConfirm}>
        <DialogContent>
          <DialogTitle>Keluar dari HEALINK?</DialogTitle>
          <DialogDescription>
            Sesi pada perangkat ini akan diakhiri.
          </DialogDescription>
          <form action={logout}>
            <Button>Keluar</Button>
          </form>
        </DialogContent>
      </Dialog>
    </>
  );
}
