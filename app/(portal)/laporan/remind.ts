"use server";
import { revalidatePath } from "next/cache";
import { requireUser } from "@/lib/auth";
import { db } from "@/lib/db";
export async function remind(id: string) {
  const user = await requireUser();
  if (
    user.role !== "dinkes" ||
    !/^\d{1,19}$/.test(id) ||
    BigInt(id) > BigInt("9223372036854775807")
  )
    throw Error("Pengingat tidak tersedia.");
  await db().$executeRaw`INSERT INTO report_reminders (version_id,sent_at)
    SELECT id,now() FROM report_versions WHERE id=${BigInt(id)} AND status IN ('revision','ready')
    ON CONFLICT (version_id) DO UPDATE SET sent_at=EXCLUDED.sent_at`;
  revalidatePath("/", "layout");
}
