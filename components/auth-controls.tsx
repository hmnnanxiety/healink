"use client";
import { useState } from "react";
import { Eye, EyeOff } from "lucide-react";
import { Input } from "./ui/input";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "./ui/select";
export function Choice({
  id,
  name,
  label,
  options,
  value,
  onChange,
  placeholder,
}: {
  id: string;
  name: string;
  label: string;
  options: { slug: string; name: string }[];
  value?: string;
  onChange?: (v: string) => void;
  placeholder?: string;
}) {
  return (
    <div>
      <label htmlFor={id}>{label}</label>
      <Select required name={name} value={value} onValueChange={onChange}>
        <SelectTrigger className="w-full min-h-11 mt-1" id={id}>
          <SelectValue placeholder={placeholder} />
        </SelectTrigger>
        <SelectContent>
          {options.map((o) => (
            <SelectItem key={o.slug} value={o.slug}>
              {o.name}
            </SelectItem>
          ))}
        </SelectContent>
      </Select>
    </div>
  );
}
export function SecretInput(props: React.ComponentProps<typeof Input>) {
  const [show, setShow] = useState(false);
  return (
    <span className="secret-field">
      <Input {...props} type={show ? "text" : "password"} />
      <button
        type="button"
        aria-label={show ? "Sembunyikan kata sandi" : "Tampilkan kata sandi"}
        aria-pressed={show}
        onClick={() => setShow(!show)}
      >
        {show ? <EyeOff size={18} /> : <Eye size={18} />}
      </button>
    </span>
  );
}
export function FacilityFilter({
  facilities,
  initial,
  locked,
}: {
  facilities: { name: string; slug: string }[];
  initial: string;
  locked: boolean;
}) {
  const [selected, setSelected] = useState(initial || "all");
  const options = locked
    ? facilities
    : [{ slug: "all", name: "Semua puskesmas" }, ...facilities];
  return (
    <div>
      <input
        type="hidden"
        name="facility"
        value={selected === "all" ? "" : selected}
      />
      <label htmlFor="facility">Puskesmas</label>
      <Select value={selected} onValueChange={setSelected}>
        <SelectTrigger id="facility" className="min-h-11 w-full">
          <SelectValue />
        </SelectTrigger>
        <SelectContent>
          {options.map((o) => (
            <SelectItem key={o.slug} value={o.slug}>
              {o.name}
            </SelectItem>
          ))}
        </SelectContent>
      </Select>
    </div>
  );
}
