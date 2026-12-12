"use client";
import { useState } from "react";
import { useFormStatus } from "react-dom";
import { Button } from "./ui/button";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogTitle,
  DialogTrigger,
} from "./ui/dialog";

function Submit({ label }: { label: string }) {
  const { pending } = useFormStatus();
  return (
    <Button type="submit" disabled={pending}>
      {pending ? "Menyimpan…" : label}
    </Button>
  );
}

export function AccountDialog({
  label,
  subject,
  action,
  children,
}: {
  label: string;
  subject: string;
  action: (form: FormData) => Promise<{ error?: string; credentials?: string }>;
  children?: React.ReactNode;
}) {
  const [open, setOpen] = useState(false);
  const [result, setResult] = useState<{
    error?: string;
    credentials?: string;
  }>({});
  const [notice, setNotice] = useState("");
  return (
    <Dialog
      open={open}
      onOpenChange={(value) => {
        setOpen(value);
        setResult({});
        setNotice("");
      }}
    >
      <DialogTrigger asChild>
        <Button variant="outline">{label}</Button>
      </DialogTrigger>
      <DialogContent className="max-h-[90dvh] overflow-auto">
        <DialogTitle>{label}</DialogTitle>
        <DialogDescription>{subject}</DialogDescription>
        {result.credentials ? (
          <div className="grid gap-4">
            <label htmlFor="issued-credentials">
              Email dan kata sandi
              <textarea
                id="issued-credentials"
                readOnly
                value={result.credentials}
              />
            </label>
            <Button
              onClick={async () => {
                try {
                  await navigator.clipboard.writeText(result.credentials!);
                  setNotice("Email dan kata sandi disalin.");
                } catch {
                  setNotice("Pilih dan salin teks secara manual.");
                }
              }}
            >
              Salin kredensial
            </Button>
            <p role="status">{notice}</p>
          </div>
        ) : (
          <form
            className="grid gap-4"
            action={async (form) => {
              const next = await action(form);
              setResult(next);
              if (!next.error && !next.credentials) setOpen(false);
            }}
          >
            {result.error && <p role="alert">{result.error}</p>}
            {children}
            <Submit label={label} />
          </form>
        )}
      </DialogContent>
    </Dialog>
  );
}
