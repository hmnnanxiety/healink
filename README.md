This is a [Next.js](https://nextjs.org) project bootstrapped with [`create-next-app`](https://nextjs.org/docs/app/api-reference/cli/create-next-app).

## Getting Started

First, run the development server:

```bash
npm run dev
# or
yarn dev
# or
pnpm dev
# or
bun dev
```

Open [http://localhost:3000](http://localhost:3000) with your browser to see the result.

You can start editing the page by modifying `app/page.tsx`. The page auto-updates as you edit the file.

This project uses [`next/font`](https://nextjs.org/docs/app/building-your-application/optimizing/fonts) to automatically optimize and load [Geist](https://vercel.com/font), a new font family for Vercel.

## Learn More

To learn more about Next.js, take a look at the following resources:

- [Next.js Documentation](https://nextjs.org/docs) - learn about Next.js features and API.
- [Learn Next.js](https://nextjs.org/learn) - an interactive Next.js tutorial.

You can check out [the Next.js GitHub repository](https://github.com/vercel/next.js) - your feedback and contributions are welcome!

## Deploy on Vercel

The easiest way to deploy your Next.js app is to use the [Vercel Platform](https://vercel.com/new?utm_medium=default-template&filter=next.js&utm_source=create-next-app&utm_campaign=create-next-app-readme) from the creators of Next.js.

Check out our [Next.js deployment documentation](https://nextjs.org/docs/app/building-your-application/deploying) for more details.

## Impor backup lokal

Pasang dependensi Composer di checkout Laravel yang menyediakan service MonthlyVisits.
Isi DATABASE_URL, HEALINK_LARAVEL_DIR, dan HEALINK_IMPORT_DIR di .env.local.
Gunakan path absolut dan direktori impor privat. Di Windows, isi HEALINK_PHP dengan
path php.exe jika PHP tersedia melalui wrapper .bat.

Jalankan `npx prisma migrate deploy` dan `npx prisma generate`. Jalankan
`npm run dev` dan `npm run worker:import` di terminal terpisah. Masuk sebagai petugas,
unggah backup dari /laporan, dan buka kembali detail untuk memeriksa status terbaru.
Gunakan `npm run worker:import -- --once` untuk memproses satu antrean saat pengujian.

## Preview di Vercel dengan Supabase

1. Buat proyek Supabase khusus HEALINK. Dari menu Connect, gunakan URL Session
   pooler (port 5432) sebagai DIRECT_URL di .env.local. Isi DATABASE_URL dengan
   URL koneksi lokal. Jalankan npx prisma migrate deploy dari checkout Next.js.
2. Buat akun HEALINK di tabel users dengan password yang sudah di-hash memakai
   bcrypt. Gunakan role petugas, dinkes, atau admin. Isi facility untuk petugas
   dengan slug dari tabel facilities. Isi updated_at saat membuat akun lewat SQL.
3. Impor repo hmnnanxiety/healink ke proyek Vercel khusus Next.js dengan root
   directory ".". Gunakan feat/healink-next untuk preview atau pilih branch itu
   sebagai Production Branch jika proyek tersebut khusus untuk versi Next.js.
4. Di Vercel, isi DATABASE_URL dengan Transaction pooler (port 6543) untuk
   environment yang dipakai. Simpan kredensial migrasi lokal. Build akan membuat
   Prisma Client sebelum next build. Jalankan migrasi dari mesin lokal sebelum
   deploy agar skema tersedia ketika aplikasi menerima request.
5. Periksa /login, login sebagai petugas dan Dinkes, lalu buka /laporan dan
   /laporan/analitik. Worker Laravel dan direktori file hanya dipakai lokal.

Panduan koneksi: https://supabase.com/docs/guides/database/prisma
Panduan preview: https://vercel.com/docs/deployments/environments
