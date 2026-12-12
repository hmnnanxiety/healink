"use client";
import { useState } from "react";
import { Choice } from "./auth-controls";
export function LoginRole({
  facilities,
}: {
  facilities: { slug: string; name: string }[];
}) {
  const [role, setRole] = useState("petugas");
  return (
    <>
      <Choice
        id="role"
        name="role"
        label="Peran"
        value={role}
        onChange={setRole}
        options={[
          { slug: "petugas", name: "Petugas Puskesmas" },
          { slug: "dinkes", name: "Dinas Kesehatan" },
          { slug: "admin", name: "Administrator" },
        ]}
      />
      {role === "petugas" && (
        <Choice
          id="facility"
          name="facility"
          label="Puskesmas"
          options={facilities}
          placeholder="Pilih puskesmas"
        />
      )}
    </>
  );
}
