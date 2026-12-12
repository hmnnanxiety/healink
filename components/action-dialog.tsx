"use client";
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
  DialogTrigger,
} from "./ui/dialog";
import { Button } from "./ui/button";
import { useState } from "react";
export function ActionDialog({
  title,
  description,
  action,
  note = false,
}: {
  title: string;
  description: string;
  action: (data: FormData) => Promise<void>;
  note?: boolean;
}) {
  const [open, setOpen] = useState(false);
  return (
    <Dialog open={open} onOpenChange={setOpen}>
      <DialogTrigger asChild>
        <Button variant="outline">{title}</Button>
      </DialogTrigger>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{title}</DialogTitle>
          <DialogDescription>{description}</DialogDescription>
        </DialogHeader>
        <form
          className="grid gap-4"
          action={async (data) => {
            await action(data);
            localStorage.setItem("healink.reports.updated", String(Date.now()));
            setOpen(false);
          }}
        >
          {note && (
            <label htmlFor="revision-note">
              Catatan revisi
              <textarea
                id="revision-note"
                name="note"
                rows={4}
                required
                maxLength={2000}
              />
            </label>
          )}
          <Button type="submit">{title}</Button>
        </form>
      </DialogContent>
    </Dialog>
  );
}
