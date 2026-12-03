# HEALINK
Prototipe Laravel untuk pelaporan kunjungan bulanan. Siapkan PHP 8.3+, Composer, ekstensi PDO SQLite atau MySQL dan zlib.
Jalankan dari folder ini:
    
    composer install
    php artisan migrate
    php artisan healink:user petugas@example.test petugas --facility=kokap-ii
    php artisan healink:user dinkes@example.test dinkes

Untuk instalasi baru, salin .env.example menjadi .env dan jalankan php artisan key:generate sebelum migrasi. Default lokal memakai SQLite. MySQL dapat dipilih lewat DB_CONNECTION beserta konfigurasi koneksi.

Jalankan di dua terminal:

    php -d upload_max_filesize=256M -d post_max_size=270M -S 127.0.0.1:8000 -t public public/index.php
    php artisan queue:work --timeout=300

Untuk database queue, atur DB_QUEUE_RETRY_AFTER=360 di .env sebelum menjalankan worker. Buka http://127.0.0.1:8000 dan masuk sebagai petugas. Pilih periode lalu unggah .sql.gz. Muat ulang untuk melihat hasil proses. Kirim laporan, lalu masuk sebagai Dinkes untuk menerima atau meminta revisi. Grafik memakai versi diterima.

Pemeriksaan langsung tanpa menyimpan laporan:

    php artisan healink:import-backup "lokasi/backup.sql.gz" --periode=2026-07 --puskesmas=kokap-ii

ETL memeriksa integritas gzip dan kecocokan healthcenters.puskesmas dengan akun, menolak periode masa depan atau di luar rentang tanggal kunjungan, dan memberi peringatan untuk batas bulan yang tidak tercakup. Mendukung dump extended INSERT seperti kedua backup yang diuji. Data klinis mentah tidak dikirim ke browser. Riwayat sebelum migrasi dapat dilengkapi dengan php artisan healink:refresh-analytics FILE apabila checksum dan totalnya sama. Jalankan php artisan migrate dan mulai ulang worker setelah pembaruan.

Rekap per versi mencakup tren harian, pasien unik, desa, demografi, kepesertaan, kategori kunjungan, klaster, diagnosis di luar kode Z, dan tindakan ICD-9. Panel menggunakan kategori yang tercatat pada sumber. Mapping agregasi kategori lintas fasilitas, kode klinis indikator program, definisi hari layanan dan target resmi perlu divalidasi sebelum pelaporan operasional.
