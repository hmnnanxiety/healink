"use client";
import { useState } from "react";
export function LoginRole({
  facilities,
}: {
  facilities: { slug: string; name: string }[];
}) {
  const [role, setRole] = useState("petugas");
  return (
    <>
      <label htmlFor="role">
        Peran
        <select
          id="role"
          name="role"
          value={role}
          onChange={(e) => setRole(e.target.value)}
        >
          <option value="petugas">Petugas Puskesmas</option>
          <option value="dinkes">Dinas Kesehatan</option>
          <option value="admin">Administrator</option>
        </select>
      </label>
      {role === "petugas" && (
        <label htmlFor="facility">
          Puskesmas
          <select id="facility" name="facility" required defaultValue="">
            <option value="">Pilih puskesmas</option>
            {facilities.map((f) => (
              <option key={f.slug} value={f.slug}>
                {f.name}
              </option>
            ))}
          </select>
        </label>
      )}
    </>
  );
}
