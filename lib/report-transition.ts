import type { Prisma } from "../generated/prisma/client";

type Actor = { id: bigint; role: string; facilitySlug: string | null };
type Transition = {
  where: Prisma.ReportVersionWhereInput;
  data: Prisma.ReportVersionUpdateManyMutationInput &
    Prisma.ReportVersionUncheckedUpdateManyInput;
};

export function reportTransition(
  actor: Actor,
  id: bigint,
  action: string,
  note: string,
  now: Date,
): Transition | null {
  if (
    action === "submit" &&
    (actor.role === "admin" || (actor.role === "petugas" && actor.facilitySlug))
  ) {
    return {
      where: {
        id,
        status: "ready",
        report:
          actor.role === "admin" ? {} : { facilitySlug: actor.facilitySlug! },
      },
      data: { status: "review", submittedAt: now, submittedById: actor.id },
    };
  }

  if (actor.role !== "dinkes") return null;
  const where = { id, status: "review" } as const;
  if (action === "accept") {
    return {
      where,
      data: { status: "accepted", acceptedAt: now, reviewedById: actor.id },
    };
  }
  if (action === "revise" && note && note.length <= 2000) {
    return {
      where,
      data: {
        status: "revision",
        note,
        revisionRequestedAt: now,
        reviewedById: actor.id,
      },
    };
  }
  return null;
}
