CREATE TYPE "AccountStatus" AS ENUM ('active','pending','inactive');
ALTER TABLE users ADD COLUMN status "AccountStatus" NOT NULL DEFAULT 'active';
ALTER TABLE users ALTER COLUMN status SET DEFAULT 'pending';
