"use server";

import { redirect } from "next/navigation";
import { requireUser } from "@/lib/auth";
import { db } from "@/lib/db";
import { reportTransition } from "@/lib/report-transition";

export async function changeReportStatus(id: string, action: string, form: FormData) {
  const user = await requireUser();
  if (!/^\d{1,19}$/.test(id) || BigInt(id) > BigInt("9223372036854775807")) redirect("/laporan");
  const path = "/laporan/" + id;
  const value = form.get("note");
  const note = typeof value === "string" ? value.trim() : "";
  const transition = reportTransition(user, BigInt(id), action, note, new Date());
  if (!transition) redirect(path + "?result=invalid");

  const { count } = await db().reportVersion.updateMany(transition);
  redirect(path + (count ? "?result=updated" : "?result=conflict"));
}
