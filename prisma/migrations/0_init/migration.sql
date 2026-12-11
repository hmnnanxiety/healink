-- CreateSchema
CREATE SCHEMA IF NOT EXISTS "public";

-- CreateEnum
CREATE TYPE "Role" AS ENUM ('admin', 'dinkes', 'petugas');

-- CreateEnum
CREATE TYPE "ReportStatus" AS ENUM ('processing', 'ready', 'failed', 'review', 'accepted', 'revision');

-- CreateTable
CREATE TABLE "facilities" (
    "slug" VARCHAR(100) NOT NULL,
    "name" VARCHAR(150) NOT NULL,
    "district" TEXT,
    "active" BOOLEAN NOT NULL DEFAULT true,

    CONSTRAINT "facilities_pkey" PRIMARY KEY ("slug")
);

-- CreateTable
CREATE TABLE "users" (
    "id" BIGSERIAL NOT NULL,
    "name" TEXT NOT NULL,
    "email" TEXT NOT NULL,
    "password" TEXT NOT NULL,
    "email_verified_at" TIMESTAMPTZ(3),
    "role" "Role" NOT NULL DEFAULT 'petugas',
    "facility" TEXT,
    "quality_team" BOOLEAN NOT NULL DEFAULT false,
    "created_at" TIMESTAMPTZ(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" TIMESTAMPTZ(3) NOT NULL,

    CONSTRAINT "users_pkey" PRIMARY KEY ("id")
);

-- CreateTable
CREATE TABLE "reports" (
    "id" BIGSERIAL NOT NULL,
    "facility" TEXT NOT NULL,
    "period" VARCHAR(7) NOT NULL,

    CONSTRAINT "reports_pkey" PRIMARY KEY ("id")
);

-- CreateTable
CREATE TABLE "report_versions" (
    "id" BIGSERIAL NOT NULL,
    "report_id" BIGINT NOT NULL,
    "checksum" VARCHAR(64) NOT NULL,
    "status" "ReportStatus" NOT NULL,
    "visits" INTEGER,
    "analytics" JSONB,
    "note" TEXT,
    "submitted_at" TIMESTAMPTZ(3),
    "accepted_at" TIMESTAMPTZ(3),
    "revision_requested_at" TIMESTAMPTZ(3),
    "submitted_by" BIGINT,
    "reviewed_by" BIGINT,
    "created_at" TIMESTAMPTZ(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" TIMESTAMPTZ(3) NOT NULL,

    CONSTRAINT "report_versions_pkey" PRIMARY KEY ("id")
);

-- CreateIndex
CREATE UNIQUE INDEX "users_email_key" ON "users"("email");

-- CreateIndex
CREATE UNIQUE INDEX "reports_facility_period_key" ON "reports"("facility", "period");

-- CreateIndex
CREATE INDEX "report_versions_report_id_id_idx" ON "report_versions"("report_id", "id");

-- CreateIndex
CREATE UNIQUE INDEX "report_versions_report_id_checksum_key" ON "report_versions"("report_id", "checksum");

-- AddForeignKey
ALTER TABLE "users" ADD CONSTRAINT "users_facility_fkey" FOREIGN KEY ("facility") REFERENCES "facilities"("slug") ON DELETE RESTRICT ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE "reports" ADD CONSTRAINT "reports_facility_fkey" FOREIGN KEY ("facility") REFERENCES "facilities"("slug") ON DELETE RESTRICT ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE "report_versions" ADD CONSTRAINT "report_versions_report_id_fkey" FOREIGN KEY ("report_id") REFERENCES "reports"("id") ON DELETE RESTRICT ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE "report_versions" ADD CONSTRAINT "report_versions_submitted_by_fkey" FOREIGN KEY ("submitted_by") REFERENCES "users"("id") ON DELETE RESTRICT ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE "report_versions" ADD CONSTRAINT "report_versions_reviewed_by_fkey" FOREIGN KEY ("reviewed_by") REFERENCES "users"("id") ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE "reports" ADD CONSTRAINT "reports_period_format" CHECK ("period" ~ '^[0-9]{4}-(0[1-9]|1[0-2])$');
ALTER TABLE "report_versions" ADD CONSTRAINT "report_versions_valid_checksum" CHECK ("checksum" ~ '^[0-9a-f]{64}$');
ALTER TABLE "report_versions" ADD CONSTRAINT "report_versions_nonnegative_visits" CHECK ("visits" >= 0);
ALTER TABLE "users" ENABLE ROW LEVEL SECURITY;
ALTER TABLE "facilities" ENABLE ROW LEVEL SECURITY;
ALTER TABLE "reports" ENABLE ROW LEVEL SECURITY;
ALTER TABLE "report_versions" ENABLE ROW LEVEL SECURITY;

INSERT INTO "facilities" ("slug", "name") VALUES
('galur-i', 'Puskesmas Galur I'),
('galur-ii', 'Puskesmas Galur II'),
('girimulyo-i', 'Puskesmas Girimulyo I'),
('girimulyo-ii', 'Puskesmas Girimulyo II'),
('kalibawang', 'Puskesmas Kalibawang'),
('kokap-i', 'Puskesmas Kokap I'),
('kokap-ii', 'Puskesmas Kokap II'),
('lendah-i', 'Puskesmas Lendah I'),
('lendah-ii', 'Puskesmas Lendah II'),
('nanggulan', 'Puskesmas Nanggulan'),
('panjatan-i', 'Puskesmas Panjatan I'),
('panjatan-ii', 'Puskesmas Panjatan II'),
('pengasih-i', 'Puskesmas Pengasih I'),
('pengasih-ii', 'Puskesmas Pengasih II'),
('samigaluh-i', 'Puskesmas Samigaluh I'),
('samigaluh-ii', 'Puskesmas Samigaluh II'),
('sentolo-i', 'Puskesmas Sentolo I'),
('sentolo-ii', 'Puskesmas Sentolo II'),
('temon-i', 'Puskesmas Temon I'),
('temon-ii', 'Puskesmas Temon II'),
('wates', 'Puskesmas Wates');
