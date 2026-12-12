"use client";
import { clinicalName, termDescription } from "@/lib/clinical-name";
import { Popover, PopoverContent, PopoverTrigger } from "./ui/popover";
export function ClinicalLabel({ label }: { label: string }) {
  const description = termDescription(label);
  if (!description) return label;
  return (
    <Popover>
      <PopoverTrigger className="underline decoration-dotted">
        {clinicalName(label)}
      </PopoverTrigger>
      <PopoverContent>
        Apa artinya ini? {description}. Kode pada laporan SIMPUS adalah {label}.
      </PopoverContent>
    </Popover>
  );
}
