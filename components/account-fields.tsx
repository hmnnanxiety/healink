import { Choice, SecretInput } from "./auth-controls";
import { Input } from "@/components/ui/input";

export function IdentityFields() {
  return (
    <>
      <label htmlFor="account-name">
        Nama lengkap
        <Input
          id="account-name"
          name="name"
          autoComplete="name"
          maxLength={100}
          required
        />
      </label>
      <label htmlFor="account-email">
        Email
        <Input
          id="account-email"
          type="email"
          name="email"
          autoComplete="email"
          maxLength={254}
          required
        />
      </label>
    </>
  );
}

export function PasswordField({ confirm = false }: { confirm?: boolean }) {
  const id = confirm ? "confirm" : "password";
  return (
    <label htmlFor={id}>
      {confirm ? "Ulangi kata sandi" : "Kata sandi (minimal 12 karakter)"}
      <SecretInput
        id={id}
        name={id}
        type="password"
        autoComplete="new-password"
        minLength={12}
        maxLength={72}
        required
      />
    </label>
  );
}

export function FacilityFields({
  facilities,
}: {
  facilities: { slug: string; name: string }[];
}) {
  return (
    <>
      <Choice
        id="account-facility"
        name="facility"
        label="Puskesmas"
        placeholder="Pilih puskesmas"
        options={facilities}
      />
      <label className="flex min-h-11 items-center gap-3">
        <input className="size-5" type="checkbox" name="qualityTeam" />
        Saya merupakan anggota Tim Mutu Puskesmas
      </label>
    </>
  );
}
