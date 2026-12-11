# HEALINK Design System

Audit 8 Desember 2026 · [PROJECT-DAY — Design System](https://www.figma.com/design/xVQ5VHf722UMqnKos2nn7p/PROJECT-DAY?node-id=176-782)

## Acuan implementasi

### Komponen Blade global

Halaman baru menggunakan `layouts.app`. Jika view juga menerima `$page` dan `$versions`, tetapkan `@section('shell', 'global')` untuk memilih shell baru. Section `title` dan `subtitle` memberi identitas halaman. Section `topbar` menambah kontrol. Gunakan `sidebar` dan `mobile-sidebar` untuk navigasi khusus yang memakai ID unik per tampilan.

| Komponen | Antarmuka |
| --- | --- |
| `x-ui.sidebar-item` | `href`, `label`, `active`, slot `icon` |
| `x-ui.card`, `x-ui.stat-card` | Card menerima `title`, `description`, slot `actions`. Stat menerima `label`, `value`, `description`. Padding panel 25 px |
| `x-ui.badge`, `x-ui.banner` | `variant` success/warning/error/info. Banner menerima `title` dan override `role` |
| `x-ui.button` | `variant` primary/secondary/outline/ghost. `size` sm/md/lg. `href` mengubah aksi menjadi tautan jika aktif. `disabled` dan `loading` memblokir aktivasi |
| `x-ui.input`, `x-ui.select` | `name`, `label`, opsional `id`, `description`, `error`. Select menerima pemetaan `options` atau slot untuk opsi |
| `x-ui.table` | `columns`, `caption`, slot baris, slot `empty`, dan slot `pagination`. Jika menerima paginator Laravel sebagai `items`, komponen merender `$items->links()` |
| `x-ui.chart-card` | `title`, `description`, `source`, `type`, `series`, `categories`, `height`, dan slot `alternative` untuk representasi data yang lebih spesifik |

Komponen memakai outline fokus 2 px berwarna token info, offset 2 px. Teks badge menggunakan ink pada surface status dengan rasio 10,71–11,06:1. Teks pada tombol utama 5,42:1, pada aksen 9,09:1, dan teks sekunder pada putih 7,03:1.

Gunakan **Design System** (`176:782`) untuk semantik dan komponen. Gunakan **Hi-Fi Prototype** (`576:466`) untuk geometri serta susunan layar lintas peran. **Hi-Fidelity** (`150:6758`) dan **Hi-Fidelity 2** (`435:11983`) memberi konteks dashboard terdahulu serta varian cakupan data. Audit membaca semua 20 bagian tingkat atas Design System dan 103 frame utama/pendukung dalam prototipe, termasuk tiga panel panduan dan frame peta. Nilai contoh, nama dummy, akun, indikator dan unggahan pada desain adalah materi simulasi. Kontrak data produksi berasal dari aplikasi.

## Palet

Kolom token adalah CSS custom property di `resources/css/app.css`. Warna khusus prototype dan arsip dipakai sesuai lokasi yang tercatat. Koleksi juga memuat ribuan variabel desain/impor. Tabel mencakup semantik HEALINK, warna visual Design System yang teramati, serta ekstensi shell dan Beranda lama yang dicatat di sini.

| CSS variable | Hex | Fungsi |
| --- | --- | --- |
| `--color-brand-primary` | `#4ABEC3` | Aksi utama dengan teks gelap |
| `--color-brand-hover` | `#0D9499` | Teal gelap untuk penekanan/fokus sesuai palet |
| `--color-brand-accent` | `#B5E9EC` | Pilihan aktif dan hover aksi utama |
| `--color-canvas` | `#F7FAF7` | Latar halaman dasar |
| `--color-surface` | `#FFFFFF` | Kartu dan kontrol |
| `--color-surface-subtle` | `#E2EBEF` | Latar sekunder dan kontrol nonaktif |
| `--color-line` | `#9FB7C2` | Border, pembatas dan grid grafik |
| `--color-ink` | `#1E3A43` | Teks utama |
| `--color-ink-muted` | `#3B5E68` | Teks pendukung |
| `--color-ink-inverse` | `#FFFFFF` | Teks pada latar gelap |
| `--color-control` | `#0D9599` | Border kontrol, ring komponen dan seri teal |
| `--color-success` | `#78D9B4` | Penanda lengkap |
| `--color-success-surface` | `#C9FFEA` | Latar status lengkap |
| `--color-warning` | `#FEB283` | Penanda perlu tinjauan |
| `--color-warning-surface` | `#FFF4DF` | Latar peringatan/parsial |
| `--color-error` | `#FB8F8F` | Penanda gagal |
| `--color-error-surface` | `#FFF0EF` | Latar gagal/destructive |
| `--color-info` | `#245B9E` | Informasi dan seri biru |
| `--color-info-surface` | `#EAF2FF` | Latar informasi, loading dan kosong |
| `--color-shell-rail` | `#CCE8F2` | Sidebar prototipe |
| `--color-shell-line` | `#B8D4E0` | Border topbar analitik prototipe |
| `--color-shell-gradient-start` | `#ADCEDB` | Gradien workspace awal |
| `--color-shell-gradient-middle` | `#C8E7E2` | Gradien workspace tengah |
| `--color-shell-gradient-end` | `#92CFE9` | Gradien workspace akhir |
| `--color-dropdown-mint` | `#CAFFFC` | Dropdown review mint dan pilihan |
| `--color-dropdown-mist` | `#DCE9E7` | Dropdown review akhir gradien |
| `--color-dropdown-ink` | `#1E293B` | Dropdown review teks/border |
| `--color-archive-rail` | `#FFECEC` | Sidebar dashboard Hi-Fidelity terdahulu |
| `--color-archive-active` | `#DBF8FF` | Indikator aktif Hi-Fidelity terdahulu |
| `--color-archive-active-line` | `#81C4D4` | Border indikator aktif terdahulu |
| `--color-archive-hero` | `#51D1FF` | Hero Beranda Hi-Fidelity 2 |
| `--color-archive-navy` | `#17365A` | Judul dan body hero Hi-Fidelity 2 |
| `--color-archive-link` | `#234F72` | Teks label label hero terdahulu |
| `--color-archive-hero-border` | `#2D5B7F` | Border label hero terdahulu |
| `--color-archive-hero-gradient-start` | `#C6EBF1` | Gradien ilustrasi hero terdahulu awal |
| `--color-archive-hero-gradient-end` | `#A4DCE8` | Gradien ilustrasi hero terdahulu akhir |
| `--color-archive-hero-outline` | `#EEEDED` | Border kartu statistik terdahulu |
| `--color-archive-hero-icon` | `#91D1ED` | Ikon statistik hero terdahulu |
| `--color-archive-hero-panel` | `#7FBFD1` | Panel hero terdahulu |
| `--color-archive-hero-panel-line` | `#999999` | Border panel hero terdahulu |

| Token seri | Nilai | Pola penggunaan |
| --- | --- | --- |
| `--color-chart-primary` | #0D9599 | Garis tahunan/bulanan, batang peringkat, seri pertama |
| `--color-chart-secondary` | #245B9E | Seri kedua grafik kelompok dan komposisi |
| `--color-chart-tertiary` | #9FB7C2 | Seri ketiga komposisi |
| `--color-chart-grid` | #9FB7C2 | Garis bantu dan sumbu pada contoh |
 
Pada swatch palet Figma, teks utama/utama teal 5,42:1, teks utama/aksen 9,09:1, teks sekunder/latar halaman 6,69:1, info/latar info 6,08:1, dan border kontrol/putih 3,64:1. Pasangkan warna status dengan label. Gunakan teks gelap di atas teal utama.

## Tipografi

Semua role berikut memakai **Inter**. Nilai dalam px. Tiap role punya `--text-{role}`, `--text-{role}--line-height` dan `--text-{role}--font-weight`. Table Header diukur pada node `274:949–952`. Numeric memakai angka tabular. Pakai format Indonesia seperti 180.786 dan 6,9%.

| Role | Ukuran | Line-height | Weight |
| --- | ---: | ---: | ---: |
| display | 40 | 48 | 700 |
| h1 | 32 | 40 | 700 |
| h2 | 24 | 32 | 600 |
| h3 | 20 | 28 | 600 |
| lead | 18 | 28 | 400 |
| body | 16 | 24 | 400 |
| small | 14 | 20 | 400 |
| caption | 12 | 16 | 400 |
| button | 14 | 20 | 600 |
| numeric | 32 | 40 | 700 |
| table-header | 14 | 20 | 600 |
| dropdown-body | 18 | 24 | 400 |
| dropdown-item | 16 | 24 | 400 |
| dropdown-label | 16 | 24 | 500 |

## Tata letak, radius, elevasi

| Elemen | Ukuran dan aturan |
| --- | --- |
| Kanvas referensi | 1920 × 1080 px untuk workspace. Beranda Hi-Fidelity lama 1920 × 2514 px |
| Sidebar prototipe | 336 px × tinggi viewport. Padding atas 48 px, kiri 24 px, kanan 30 px, gap 30 px setelah brand |
| Brand | Lockup 214 × 52 px, simbol 72 × 52 px, gap lockup 14 px, varian light/dark |
| Item nav | 282 × 64 px, radius 12 px, padding 16 px, gap ikon–label 16 px, gap antarbaris 8 px. Indikator aktif aksen |
| Kolom konten prototipe | x=368, y=34, lebar 1512 px pada viewport 1920 px. Inset kiri 32 px, kanan 40 px, atas 34 px, bawah 36 px |
| Topbar prototipe | 88 px, radius 18 px, padding horizontal 20 px. Judul modul + subjudul peran, sisi kanan notifikasi dan identitas akun. Topbar analitik memakai border `--color-shell-line` |
| Ritme workspace | Workflow 20 px, analitik 24 px. Filter berada di bawah topbar |
| Shell Hi-Fidelity terdahulu | Sidebar 336 px, konten x=368, navbar grup analitik y=26,34 dan tinggi 103,32 px. Beranda lama memakai navbar 88 px dengan backplate 104 px |
| Workspace gradient | Tiga stop 0/44,14/100%. Implementasi CSS dengan sudut 241° mendekati transform Figma pada kanvas rujukan |
| Grid desktop ≥1024 | 12 kolom, gutter 24 px, sidebar persisten, KPI 3 kolom, grafik 2 bila label terbaca |
| Tablet 768–1023 | 8 kolom, gutter 24 px, navigasi drawer, KPI 2 kolom, grafik padat bertumpuk |
| Ponsel <768 | 4 kolom, gutter/margin 16 px, filter bertumpuk, kartu 1 kolom, grafik punya alternatif tabel |
| Spacing | Basis 4 px dan skala 4, 8, 12, 16, 24, 32, 48, 56, 64 px (56 berasal dari variabel dan tinggi tombol mobile) |
| Radius | 8 px sudut kecil, 10 px dropdown review, 12 px kontrol/tombol/nav, 16 px kartu analitik/menu, 18 px topbar prototipe, 20 px kartu workflow, 24 px radius lebar, 25 px backplate Beranda lama, 28 px panel login prototipe, 30 px hero Beranda lama, 50 px label/panel Beranda lama, 999 px pill. Beberapa pil dekoratif pada hero lama beradius 73,08 px |
| Elevasi | `--shadow-panel` bernilai `0 4px 16px rgb(30 58 67 / 10%)`. Card juga dapat memakai border 1 px berwarna line |
| Fokus | Outline 2 px dengan offset 2 px. Target interaksi minimum 44 × 44 px |

## Komponen dan state

| Komponen | Anatomi dan dimensi | State teramati dan perilaku web |
| --- | --- | --- |
| Button | Ikon opsional, label Inter 14/20 600, spinner pada loading. Master 208 × 48, padding 12, gap 8, radius 12. Dense 44, aksi mobile 56 | Default, Hover, Focus, Disabled, Loading, Pressed untuk semua varian. Selected pada Primary. Hover 140 ms, Pressed 100 ms. Disabled/Loading memblokir aksi, Selected tetap aktif |
| Username / Password | Label, kontrol berikon, placeholder/nilai, petunjuk atau error. Master grup 248 × 100, gap 8. Password punya toggle tampil/sembunyi | Default, Focus, Filled, Error, Disabled. Hubungkan label dan error secara programatis |
| Filter HEALINK | Trigger fasilitas 316 × 48, periode 208 × 48, radius 12. Menu 400 × 384, padding 16, gap 8, radius 16. Label, chevron, pencarian fasilitas, hitungan, opsi, centang terpilih | Trigger Default, Focus, Open, Disabled. Tutup dengan Escape dan pulihkan fokus |
| Dropdown / review | Trigger 320 × 44, opsi 368 × 44, menu 400 × 420, radius 10, padding X 16. Menu berisi search/heading, daftar dan empty copy | Trigger Default/Hover/Focus/Open/Disabled. Opsi Default/Hover/Selected/Disabled. Menu List/Empty pada fasilitas/periode |
| Sidebar / nav | Lockup, nav, ikon, label, bentuk aktif | Default surface, Hover surface-subtle, Active brand-accent, Focus kontrol. Gunakan `aria-current="page"`; varian Disabled belum ada |
| Topbar / akun | Judul, peran, lonceng dengan jumlah belum dibaca, label akun/avatar | Identitas peran; panel notifikasi kosong, belum dibaca dan sudah dibaca pada prototipe |
| KPI | Label, angka, satuan, cakupan/periode dari filter | Ready, partial/loading/empty/error melalui komponen status di area data |
| Card grafik | Judul, penjelas, plot, legenda, sumber/satuan. Master 648 × 370, padding 24, gap 12, radius 16, border 1 px | Tahunan/bulanan line, peringkat bar horizontal, kelompok bar berpasangan, komposisi kategori. Status berasal dari data, seri diberi label |
| Table | Judul/caption, header, baris, kolom numerik rata kanan, satuan dan aksi opsional. Contoh mutu berkolom Indikator, Temon II, Kokap II, Satuan | Ready, empty dan loading pada layar; pagination ditentukan di Laravel. Hover/selected baris tidak ditetapkan sebagai varian master |
| Status / badge / feedback | Label dan tanda warna, keterangan, tindakan opsional. Status data 648 × 152, padding 24, gap 8, radius 16 | Ready success, Partial warning, Loading info, Empty info, Error error. Gunakan 0 untuk kejadian nol yang tercatat, “—” dengan alasan untuk data belum ada |
| Modal / konfirmasi | Judul, penjelasan atau form, aksi batal/konfirmasi. Contoh revisi `577:3482` berbentuk kartu inline radius 20/padding 24 dan memuat catatan | Pattern web untuk tindakan overlay memakai dialog berlabel, fokus terperangkap, Escape bila aman, dan fokus kembali. Ukuran modal generik belum ditetapkan master |
| Panel workflow | Judul, keterangan, identitas (fasilitas/periode/versi), langkah, tindakan, riwayat/hasil. Card radius 20, padding 24, border line, gap internal contoh 14 | Unggah, validasi, tinjau, terkirim. Prototipe juga memuat alternatif error/revisi, status belum melapor, serta pembatasan peran |
| Brand | Simbol, lockup light/dark | Jaga proporsi. Pakai simbol untuk ruang ringkas |
| Login / Beranda / peta | Login 1600 × 820 radius 28 pada prototipe. Beranda memiliki hero, ringkasan cakupan, akses dashboard. Peta memiliki filter, legenda, lokasi dan alternatif | Login per peran/form error; Beranda tamu/masuk; peta layar penuh dan shell Petugas/Dinkes |

| Button | Default | Hover | Pressed teramati |
| --- | --- | --- | --- |
| Primary | Brand primary | Accent | Brand primary + stroke control |
| Secondary | Accent | Surface subtle | Accent + stroke control |
| Outline | Surface + stroke control | Accent + stroke control | Accent + stroke control, mengikuti binding variabel Figma |
| Ghost | Transparan | Accent | Surface subtle + stroke control |
| Destructive | Error surface | Error | Error fill + stroke, mengikuti binding variabel Figma |

Focus memakai ring kontrol. Disabled memakai subtle, Loading mempertahankan warna dasar varian. Primary Selected memakai accent + stroke control. Dalam dashboard, sumber, periode dan satuan tampil dekat nilai. Sebaran dan grafik lintas fasilitas memakai data agregat.

## Peta layar

Dashboard utama Hi-Fidelity 2, masing-masing 1920 × 1080 kecuali Beranda. Variasi tahun 2022–2026 dan filter kecamatan/fasilitas memakai kerangka modul yang sama.

| Modul | Node referensi | Komposisi |
| --- | --- | --- |
| Beranda | 435:14561 | Hero, statistik cakupan, tentang dan fitur dashboard |
| Ringkasan | 435:11984 | Filter, KPI kunjungan, tren tahunan/bulanan |
| Pasien | 435:12466 | Kelompok umur, jenis kelamin dan kepesertaan |
| Wilayah | 435:12712 | Distribusi pasien per kecamatan dan peta |
| Penyakit dan Layanan | 435:13574 | Peringkat diagnosis dan tindakan |
| Program dan Mutu | 435:13343 | Kesehatan ibu, klaster dan kelengkapan |
| Pelaporan / monitoring | 577:514 / 577:2274 | Identitas periode, template/unggah, riwayat; filter monitoring, detail dan pemeriksaan |
| Admin dan master | 577:6552 / 577:7310 | Indikator, daftar, filter, form dan konfirmasi |
| Notifikasi | 577:8304 / 577:8526 | Pusat notifikasi per peran, periode dan status terbaca |

### Indeks Hi-Fi Prototype

Setiap baris mencatat elemen teks terpilih dari layar untuk mengidentifikasi komposisi dan state. Detail contoh di bawah berasal dari prototipe.

#### 00 — Panduan Demo HEALINK

| Node | Layar | Penanda layar |
| --- | --- | --- |
| 576:470 | Peran dan konvensi | Alur menurut peran · Pantau 21 Puskesmas, periksa versi laporan, minta revisi, dan terima laporan. · Petugas Puskesmas · Unduh template, unggah Excel, validasi, kirim, dan revisi satu laporan bulanan. · Kelola akun, master 21 Puskesmas, pengingat pelaporan, dan log aktivitas. · Cara mencoba prototype |
| 576:518 | Tiga titik mulai demo | Mulai prototipe · Demo Petugas Puskesmas · Demo Dinkes · Demo Admin |
| 576:522 | Aturan lintas peran dan cara membaca | Aturan yang tetap berlaku |

#### 01 — Flow A / Petugas Puskesmas / Pelaporan

| Node | Layar | Penanda layar |
| --- | --- | --- |
| 577:463 | A01 · LOGIN PUSKESMAS | Kembali ke Beranda · Dashboard Kesehatan Kulon Progo · Pantau layanan di puskesmas Anda · Lihat kunjungan, program kesehatan, dan mutu layanan di puskesmas tempat Anda bertugas. · Connecting Health, Empowering Care. · Login Puskesmas |
| 577:514 | A02 · PELAPORAN · Beranda laporan | Pelaporan bulanan · Petugas Puskesmas · Kirim satu file Excel per bulan untuk puskesmas sesuai akun. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Identitas laporan · Puskesmas sesuai akun |
| 577:662 | A03 · PELAPORAN · Pilih periode 2026 | Pilih periode laporan · Petugas Puskesmas · Pilih tahun dan bulan untuk membuka laporan fasilitas sesuai akun. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Periode pelaporan · Temon II · Tenggat selalu tanggal 5 pada bulan setelah periode yang dipilih. |
| 577:760 | A04 · PELAPORAN · Template Excel | Template laporan bulanan · Petugas Puskesmas · Isi satu file untuk satu Puskesmas dan satu bulan pelaporan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:898 | A05 · PELAPORAN · Unggah laporan | Unggah laporan Excel · Petugas Puskesmas · Pilih berkas .xlsx yang sudah diisi dari template HEALINK. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:1032 | A06 · PELAPORAN · Unggah berhasil v1 | Unggah berhasil · Petugas Puskesmas · File sudah diterima. Mulai validasi untuk memeriksa Excel sebelum meninjau laporan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:1148 | A07 · PELAPORAN · Validasi berlangsung | Sedang memvalidasi laporan · Petugas Puskesmas · Sistem sedang memeriksa sheet, identitas fasilitas, dan isian agregat. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:1262 | A08 · PELAPORAN · Validasi berhasil v1 | Validasi berhasil · Petugas Puskesmas · Struktur dan rekap pada file contoh memenuhi pemeriksaan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:1404 | A09 · PELAPORAN · Tinjau laporan v1 | Tinjau laporan sebelum kirim · Petugas Puskesmas · Periksa hasil validasi dan rekap sebelum mengirim ke Dinas Kesehatan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:1583 | A10 · PELAPORAN · Konfirmasi kirim v1 | Konfirmasi pengiriman · Petugas Puskesmas · Pastikan file dan periode yang dipilih sudah sesuai. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:1699 | A11 · PELAPORAN · Laporan terkirim v1 | Laporan berhasil dikirim · Petugas Puskesmas · Laporan menunggu review oleh Dinas Kesehatan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Menunggu Review · Pengiriman tercatat. Periksa pemberitahuan untuk catatan pemeriksa atau hasil penerimaan. |

#### 02 — Flow B / Dinkes / Monitoring dan Pemeriksaan

| Node | Layar | Penanda layar |
| --- | --- | --- |
| 577:2230 | B01 · LOGIN DINKES | Kembali ke Beranda · Dashboard Kesehatan Kulon Progo · Pantau kesehatan seluruh kabupaten · Pantau indikator kesehatan dari 21 puskesmas dan bandingkan data untuk perencanaan lintas wilayah. · Connecting Health, Empowering Care. · Login Dinkes |
| 577:2274 | B02 · DINKES · Memuat hasil monitoring | Memuat daftar laporan · Dinas Kesehatan Kabupaten Kulon Progo · Menyesuaikan hasil dengan periode dan filter yang dipilih. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Memuat monitoring… · Daftar akan terbuka otomatis. |
| 577:2346 | B03 · Monitoring Laporan | Monitoring Laporan · Dinas Kesehatan Kabupaten Kulon Progo · Pantau pelaporan bulanan dari 21 Puskesmas Kabupaten Kulon Progo. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Uji skenario pelaporan Excel · Muat contoh Temon II |
| 577:2761 | B04 · DINKES · Periksa laporan v1 | Periksa laporan versi 1 · Dinas Kesehatan Kabupaten Kulon Progo · Periksa data agregat, file, dan riwayat sebelum menentukan status laporan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Kembali ke monitoring · Minta Revisi |
| 577:2989 | B05 · DINKES · Berikan catatan pemeriksaan | Berikan catatan pemeriksaan · Dinas Kesehatan Kabupaten Kulon Progo · Simpan catatan tambahan pada laporan yang sedang diperiksa. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Catatan pemeriksa · Catatan akan tampil di detail laporan. Status pemeriksaan tetap sama. |
| 577:3074 | B06 · DINKES · Konfirmasi terima laporan awal | Konfirmasi penerimaan · Dinas Kesehatan Kabupaten Kulon Progo · Pastikan fasilitas, periode, dan versi laporan sebelum menerima. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Identitas dan file laporan · Puskesmas |
| 577:3206 | B07 · DINKES · Laporan diterima | Laporan diterima · Dinas Kesehatan Kabupaten Kulon Progo · Versi 2 menjadi versi yang digunakan pada dashboard Dinkes. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Kembali ke monitoring · Lihat notifikasi petugas |
| 577:3398 | B08 · DINKES · Berkas laporan | Berkas laporan Excel · Dinas Kesehatan Kabupaten Kulon Progo · Pratinjau berkas laporan versi 1 pada skenario simulasi. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Berkas yang diperiksa · HEALINK_TemonII_2026-10_v1.xlsx |

#### 03 — Flow Revisi / Dinkes ke Puskesmas dan Kembali

| Node | Layar | Penanda layar |
| --- | --- | --- |
| 577:3482 | R01 · DINKES · Konfirmasi permintaan perbaikan | Minta Revisi laporan · Dinas Kesehatan Kabupaten Kulon Progo · Tulis catatan yang dapat ditindaklanjuti petugas. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Identitas dan file laporan · Puskesmas |
| 577:3624 | R02 · DINKES · Catatan terkirim | Catatan perbaikan terkirim · Dinas Kesehatan Kabupaten Kulon Progo · Petugas mendapat pemberitahuan dan dapat mengunggah versi revisi. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Kembali ke monitoring · Lanjut sebagai Petugas |
| 577:3800 | R03 · PELAPORAN · Catatan perbaikan | Laporan perlu revisi · Petugas Puskesmas · Perbaiki file di Excel, lalu unggah revisi pada laporan yang sama. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · File laporan · Nama file |
| 577:3940 | R04 · PELAPORAN · Unggah revisi v2 | Unggah revisi laporan · Petugas Puskesmas · Pilih berkas .xlsx yang sudah diisi dari template HEALINK. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:4075 | R05 · PELAPORAN · Unggah berhasil v2 | Unggah revisi berhasil · Petugas Puskesmas · File sudah diterima. Mulai validasi untuk memeriksa Excel sebelum meninjau laporan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:4191 | R06 · PELAPORAN · Validasi revisi berlangsung | Validasi revisi berlangsung · Petugas Puskesmas · Memeriksa kesesuaian file revisi dengan periode dan data pada template HEALINK. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:4305 | R07 · PELAPORAN · Validasi revisi berhasil | Validasi revisi berhasil · Petugas Puskesmas · Struktur dan rekap pada file contoh memenuhi pemeriksaan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:4447 | R08 · PELAPORAN · Tinjau revisi v2 | Tinjau revisi sebelum kirim · Petugas Puskesmas · Periksa hasil validasi dan rekap sebelum mengirim ke Dinas Kesehatan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:4629 | R09 · PELAPORAN · Konfirmasi kirim revisi | Konfirmasi pengiriman · Petugas Puskesmas · Pastikan file dan periode yang dipilih sudah sesuai. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:4745 | R10 · PELAPORAN · Revisi terkirim v2 | Revisi berhasil dikirim · Petugas Puskesmas · Laporan menunggu review oleh Dinas Kesehatan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Menunggu Review · Pengiriman tercatat. Periksa pemberitahuan untuk catatan pemeriksa atau hasil penerimaan. |
| 577:4897 | R11 · DINKES · Periksa revisi v2 | Periksa laporan revisi versi 2 · Dinas Kesehatan Kabupaten Kulon Progo · Periksa data agregat, file, dan riwayat sebelum menentukan status laporan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Kembali ke monitoring · Terima laporan |
| 577:5135 | R12 · DINKES · Konfirmasi penerimaan | Konfirmasi penerimaan · Dinas Kesehatan Kabupaten Kulon Progo · Terima versi revisi setelah memeriksa hasil dan catatan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Identitas dan file laporan · Puskesmas |
| 577:5267 | R13 · PELAPORAN · Laporan diterima | Laporan diterima · Petugas Puskesmas · Versi 2 menjadi versi yang digunakan pada dashboard Dinkes. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Diterima · Terlambat · Diterima 7 Nov 2026 · 11.00 WIB. Ketepatan mengikuti unggahan awal. |
| 577:5420 | R14 · PELAPORAN · Detail versi 1 | Detail laporan · Versi 1 · Petugas Puskesmas · Rincian versi dari satu laporan bulanan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Identitas laporan · Puskesmas Temon II |
| 577:5549 | R15 · PELAPORAN · Detail versi 2 | Detail laporan · Versi 2 · Petugas Puskesmas · Rincian versi dari satu laporan bulanan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Identitas laporan · Puskesmas Temon II |

#### 04 — Flow C / Admin / Manajemen Pengguna

| Node | Layar | Penanda layar |
| --- | --- | --- |
| 577:6508 | C01 · LOGIN ADMIN HEALINK | Kembali ke Beranda · Dashboard Kesehatan Kulon Progo · Kelola operasional HEALINK · Kelola akses pengguna, data master, dan jadwal pelaporan Puskesmas. · Connecting Health, Empowering Care. · Login Admin HEALINK |
| 577:6552 | C02 · ADMIN · Ringkasan | Ringkasan Admin · Admin HEALINK · Pantau cakupan dan aktivitas pengelolaan HEALINK. · Data, akun, dan perubahan di modul Admin adalah simulasi. · Pengguna · 3 |
| 577:6672 | C03 · ADMIN · Manajemen pengguna | Manajemen Pengguna · Admin HEALINK · Kelola akun dan tetapkan akses sesuai peran. · Data, akun, dan perubahan di modul Admin adalah simulasi. · Daftar pengguna · Nama dan alamat email di bawah ini merupakan contoh. |
| 577:6841 | C04 · ADMIN · Formulir pengguna | Formulir Pengguna · Admin HEALINK · Lengkapi data akun dan akses sesuai tugasnya. · Data, akun, dan perubahan di modul Admin adalah simulasi. · Identitas akun · Gunakan tombol pilihan untuk mengisi contoh identitas pada prototipe. |
| 577:6936 | C05 · ADMIN · Pilih Puskesmas untuk akun | Pilih Puskesmas · Admin HEALINK · Tetapkan satu Puskesmas aktif bagi Petugas. · Data, akun, dan perubahan di modul Admin adalah simulasi. · Puskesmas aktif · Pilih satu fasilitas untuk mengganti penugasan akun. |
| 577:7175 | C06 · ADMIN · Konfirmasi perubahan | Konfirmasi Perubahan · Admin HEALINK · Periksa perubahan sebelum menerapkannya dalam sesi simulasi. · Data, akun, dan perubahan di modul Admin adalah simulasi. · Tinjau perubahan · Tambah akun? |
| 577:7238 | C07 · ADMIN · Perubahan tersimpan | Perubahan Tersimpan · Admin HEALINK · Perubahan ini tercatat pada log aktivitas simulasi. · Data, akun, dan perubahan di modul Admin adalah simulasi. · Perubahan simulasi berhasil · Akun demo |

#### 05 — Admin / Master Puskesmas

| Node | Layar | Penanda layar |
| --- | --- | --- |
| 577:7310 | M01 · ADMIN · Master Puskesmas | Master Puskesmas · Admin HEALINK · Kelola daftar rujukan 21 Puskesmas Kabupaten Kulon Progo. · Data, akun, dan perubahan di modul Admin adalah simulasi. · 21 Puskesmas Kabupaten Kulon Progo · Nama dan kecamatan mengikuti master proyek. Status pendaftaran dan aktivasi di bawah ini adalah contoh. |
| 577:7671 | M02 · ADMIN · Cari dan filter master Puskesmas | Cari dan filter Puskesmas · Admin HEALINK · Pilih kata kunci contoh atau filter kecamatan. · Data, akun, dan perubahan di modul Admin adalah simulasi. · Cari nama Puskesmas · Pilih kata kunci contoh untuk menelusuri daftar pada prototipe. |
| 577:7762 | M03 · ADMIN · Detail Puskesmas | Detail Puskesmas · Admin HEALINK · Tinjau nama resmi, kecamatan, dan status referensi. · Data, akun, dan perubahan di modul Admin adalah simulasi. · Identitas fasilitas · Nama Puskesmas |
| 577:7834 | M04 · ADMIN · Formulir Puskesmas | Formulir Puskesmas · Admin HEALINK · Gunakan nama dan kecamatan dari master proyek. · Data, akun, dan perubahan di modul Admin adalah simulasi. · Data Puskesmas · Nama dan kecamatan dikunci sesuai master proyek. Pilih status yang akan disimpan. |

#### 06 — Admin / Pengaturan dan Log

| Node | Layar | Penanda layar |
| --- | --- | --- |
| 577:7921 | S01 · ADMIN · Pengaturan pelaporan | Pengaturan Pelaporan · Admin HEALINK · Atur informasi tenggat dan jadwal pengingat laporan bulanan. · Data, akun, dan perubahan di modul Admin adalah simulasi. · Periode dan tenggat · Aturan ini berlaku untuk setiap periode pelaporan. |
| 577:8064 | S02 · ADMIN · Pengaturan notifikasi | Notifikasi Admin · Admin HEALINK · Tinjau pengaturan pengingat yang tersimpan dalam sesi simulasi. · Data, akun, dan perubahan di modul Admin adalah simulasi. · Jadwal pengingat tersimpan · Pratinjau pengaturan pengingat untuk bulan pengumpulan. |
| 577:8176 | S03 · ADMIN · Log aktivitas | Log Aktivitas · Admin HEALINK · Telusuri perubahan akun, data fasilitas, dan pengaturan pelaporan. · Data, akun, dan perubahan di modul Admin adalah simulasi. · Riwayat perubahan · Enam aktivitas terakhir dalam sesi simulasi, beserta waktu, pengguna, dan rincian perubahan. |

#### 07 — Notifikasi / Akun dan Hak Akses

| Node | Layar | Penanda layar |
| --- | --- | --- |
| 577:8304 | N01 · NOTIFIKASI · Petugas Puskesmas | Notifikasi · Petugas Puskesmas · Pembaruan dan pengingat untuk Puskesmas sesuai akun. · Data, akun, waktu, dan peristiwa pada halaman ini merupakan simulasi Figma. · Pusat notifikasi · Notifikasi untuk periode aktif. Jumlah belum dibaca mencakup semua periode simulasi. |
| 577:8526 | N02 · NOTIFIKASI · Dinkes | Notifikasi · Dinas Kesehatan Kabupaten Kulon Progo · Laporan baru dan revisi yang memerlukan perhatian Dinkes. · Data, akun, waktu, dan peristiwa pada halaman ini merupakan simulasi Figma. · Pusat notifikasi · Notifikasi untuk periode aktif. Jumlah belum dibaca mencakup semua periode simulasi. |
| 577:8657 | N03 · NOTIFIKASI · Admin HEALINK | Notifikasi · Admin HEALINK · Pembaruan pengelolaan akun, fasilitas, dan pengaturan pelaporan. · Data, akun, waktu, dan peristiwa pada halaman ini merupakan simulasi Figma. · Pusat notifikasi · Pengelolaan sistem · Riwayat enam peristiwa terbaru. |
| 577:8835 | N04 · NOTIFIKASI · Simulasi tanggal pengingat | Simulasi Pengingat Tenggat · Petugas Puskesmas · Pilih tanggal simulasi untuk periode laporan aktif. · Tanggal di bawah dipilih secara manual untuk menguji pengingat pada prototipe. · Jadwal pengingat · Oktober 2026 |
| 577:8924 | N05 · AKUN · Petugas Puskesmas | Informasi akun · Petugas Puskesmas · Rincian akses akun untuk dashboard HEALINK. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Profil dan hak akses · Petugas Puskesmas hanya mengelola laporan fasilitas sesuai akunnya. |
| 577:9013 | N06 · AKUN · Dinkes | Informasi akun · Dinas Kesehatan Kabupaten Kulon Progo · Rincian akses akun untuk dashboard HEALINK. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Profil dan hak akses · Pengguna Dinkes memantau dan memeriksa laporan seluruh Puskesmas. |
| 577:9101 | N07 · ADMIN · Informasi akun | Informasi akun Admin · Admin HEALINK · Peran dan akses untuk akun Admin HEALINK. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Profil dan akses · Admin mengelola akun, master Puskesmas, tenggat, notifikasi, dan log aktivitas. |
| 577:9176 | N08 · KELUAR · Petugas | Konfirmasi keluar · Petugas Puskesmas · Sesi demo akan kembali ke layar masuk. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Keluar dari HEALINK? · Pilih Batal untuk kembali ke informasi akun. |
| 577:9252 | N09 · KELUAR · Dinkes | Konfirmasi keluar · Dinas Kesehatan Kabupaten Kulon Progo · Sesi demo akan kembali ke Beranda Tamu. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Keluar dari HEALINK? · Pilih Batal untuk kembali ke informasi akun. |
| 577:9327 | N10 · ADMIN · Konfirmasi keluar | Konfirmasi keluar · Admin HEALINK · Kembali ke halaman masuk Admin HEALINK. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Keluar dari HEALINK? · Pilih Batal untuk kembali ke profil. |
| 577:9389 | N11 · PENGATURAN | Dashboard Kesehatan Kulon Progo · Lihat informasi akun dan buka halaman masuk sesuai peran Anda. · Informasi akun · Wilayah kerja · Kabupaten Kulon Progo · Jenis akses |

#### 08 — Alternatif / Validasi dan Filter

| Node | Layar | Penanda layar |
| --- | --- | --- |
| 577:10331 | E01 · PELAPORAN · Format file salah | Format file tidak sesuai · Petugas Puskesmas · Unggah file laporan dalam format Excel .xlsx. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:10459 | E02 · HEALINK · Unggah gagal | Unggah belum berhasil · Petugas Puskesmas · Coba unggah lagi setelah koneksi tersedia. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · File belum diunggah · Layar gagal unggah pada skenario prototipe. |
| 577:10538 | E03 · PELAPORAN · Validasi gagal | File perlu diperbaiki · Petugas Puskesmas · Perbaiki file Excel dan unggah kembali sebelum mengirim. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:10660 | E04 · PELAPORAN · Format file revisi salah | Format file tidak sesuai · Petugas Puskesmas · Unggah file revisi dalam format Excel .xlsx untuk periode yang sama. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:10788 | E05 · PELAPORAN · Validasi revisi gagal | Validasi revisi gagal · Petugas Puskesmas · Koreksi data pada Excel sebelum meninjau dan mengirim revisi. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:10906 | E06 · PELAPORAN · Validasi revisi dengan peringatan | Validasi revisi dengan peringatan · Petugas Puskesmas · File dapat ditinjau. Periksa catatan sebelum melanjutkan. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · 1 · Template · 2 · Unggah |
| 577:11023 | E07 · PELAPORAN · Pilih periode 2025 | Pilih periode laporan · Petugas Puskesmas · Pilih tahun dan bulan untuk membuka laporan fasilitas sesuai akun. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Periode pelaporan · Temon II · Tenggat selalu tanggal 5 pada bulan setelah periode yang dipilih. |
| 577:11264 | E14 · DINKES · Detail Puskesmas tanpa laporan | Detail Puskesmas · Dinas Kesehatan Kabupaten Kulon Progo · Periode laporan terpilih. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Identitas Puskesmas · Puskesmas |

#### 09 — Dashboard / Layar Pendukung

| Node | Layar | Penanda layar |
| --- | --- | --- |
| 577:11381 | D01 · BERANDA | Dashboard Kesehatan Kulon Progo · Masuk · Connecting Health, Empowering Care. · Data kesehatan Kulon Progo dalam satu dashboard · Masuk untuk melihat · 21 |
| 577:11540 | D02 · PUSKESMAS · RINGKASAN | 2022–Oktober 2026 · Puskesmas sesuai akun · Puskesmas Temon II · Periode · Semua tahun · Pelaporan bulanan |
| 577:11693 | D03 · PUSKESMAS · PASIEN | 2022–Oktober 2026 · Puskesmas sesuai akun · Puskesmas Temon II · Periode · Semua tahun · Pelaporan bulanan |
| 577:11841 | D04 · PUSKESMAS · WILAYAH | 2022–Oktober 2026 · Puskesmas sesuai akun · Puskesmas Temon II · Periode · Semua tahun · Pelaporan bulanan |
| 577:12028 | D05 · PUSKESMAS · PENYAKIT DAN LAYANAN | 2022–Oktober 2026 · Puskesmas sesuai akun · Puskesmas Temon II · Periode · Semua tahun · Pelaporan bulanan |
| 577:12239 | D06 · PUSKESMAS · PROGRAM DAN MUTU | 2022–Oktober 2026 · Puskesmas sesuai akun · Puskesmas Temon II · Periode · Semua tahun · Pelaporan bulanan |
| 577:12383 | D07 · Ringkasan — 21 puskesmas · 2022–Oktober 2026 | Cakupan mengikuti filter laporan · DATA SIMULASI · Bulan · Semua bulan · Tahun · Semua tahun · Kecamatan |
| 577:12545 | D08 · Pasien — 21 puskesmas · 2022–Oktober 2026 | Cakupan mengikuti filter laporan · DATA SIMULASI · Bulan · Semua bulan · Tahun · Semua tahun · Kecamatan |
| 577:12702 | D09 · Wilayah — 21 puskesmas · 2022–Oktober 2026 | Cakupan mengikuti filter laporan · DATA SIMULASI · Bulan · Semua bulan · Tahun · Semua tahun · Kecamatan |
| 577:12922 | D10 · Penyakit dan Layanan — 21 puskesmas · 2022–Oktober 2026 | Cakupan mengikuti filter laporan · DATA SIMULASI · Bulan · Semua bulan · Tahun · Semua tahun · Kecamatan |
| 577:13142 | D11 · Program dan Mutu — 21 puskesmas · 2022–Oktober 2026 | Cakupan mengikuti filter laporan · DATA SIMULASI · Bulan · Semua bulan · Tahun · Semua tahun · Kecamatan |
| 577:13295 | D12 · DINKES · Monitoring 21 Puskesmas | Monitoring laporan Puskesmas · Dinas Kesehatan Kabupaten Kulon Progo · Pantau status pelaporan bulanan dari 21 Puskesmas Kulon Progo. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Filter laporan · Bulan |
| 577:13725 | D13 · HEALINK · Filter analitik Dinkes | Filter dashboard · Dinas Kesehatan Kabupaten Kulon Progo · Pilih periode dan cakupan analitik yang ingin ditinjau. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Cakupan laporan · Jalur di bawah memakai layar historis dan contoh data yang tersedia. |
| 577:13820 | D14 · DINKES · Ringkasan · periode sebelum penerimaan | Ringkasan dashboard Dinkes · Dinas Kesehatan Kabupaten Kulon Progo · Oktober 2026 · Agregat laporan diterima · Kabupaten Kulon Progo · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Cakupan dashboard · Bulan |
| 577:13938 | D15 · DINKES · Ringkasan · rekap diterima | Ringkasan dashboard Dinkes · Dinas Kesehatan Kabupaten Kulon Progo · Oktober 2026 · Agregat laporan diterima · Kabupaten Kulon Progo · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Cakupan dashboard · Bulan |
| 577:14076 | D16 · DINKES · Agregat setelah menerima v1 | Ringkasan dashboard Dinkes · Dinas Kesehatan Kabupaten Kulon Progo · Skenario alternatif · Oktober 2026 · laporan langsung diterima · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Diterima · Terlambat · Versi 1 Puskesmas Temon II diterima tanpa revisi pada skenario ini. |
| 577:14188 | D17 · DINKES · Filter monitoring | Filter monitoring · Dinas Kesehatan Kabupaten Kulon Progo · Pilih skenario filter yang akan dilihat. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Periode, wilayah, dan fasilitas · Contoh opsi untuk penelusuran di prototipe. |
| 577:14300 | D18 · DINKES · Pemeriksaan laporan lengkap v1 | Periksa laporan lengkap · Dinas Kesehatan Kabupaten Kulon Progo · Skenario alternatif · versi 1 lengkap dan bisa langsung diterima. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · File laporan · Nama file |
| 577:14426 | D19 · Ringkasan — 21 puskesmas · Januari–Oktober 2026 | 21 puskesmas · Januari–Oktober 2026 · Puskesmas · Semua Puskesmas · Periode · 2026 · DATA SIMULASI · Januari–Oktober 2026. Periode berjalan. |
| 577:14563 | D20 · Wilayah — Kecamatan Temon · 2022–Oktober 2026 | 2022–Oktober 2026 · Cakupan fasilitas · Puskesmas di Temon · Periode · Semua Tahun · DATA SIMULASI · Untuk pembelajaran. Angka berasal dari dashboard-ringkas (1).html. |
| 577:14738 | D21 · Detail Puskesmas Temon II — Semua Tahun | 2022–Oktober 2026 · Puskesmas · Puskesmas Temon II · Periode · Semua Tahun · DATA SIMULASI · Untuk pembelajaran. Angka berasal dari dashboard-ringkas (1).html. |
| 577:15237 | D22 · DINKES · Monitoring · diterima | Monitoring laporan Puskesmas · Dinas Kesehatan Kabupaten Kulon Progo · Pantau status pelaporan bulanan dari 21 Puskesmas Kulon Progo. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Filter laporan · Bulan |
| 577:15666 | D23 · HEALINK · Filter agregat diterima | Filter agregat diterima · Dinas Kesehatan Kabupaten Kulon Progo · Tinjau hasil setelah laporan Oktober 2026 diterima. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Pilih cakupan agregat · Skenario simulasi memakai periode Oktober 2026. |
| 577:15764 | D24 · DINKES · Memuat monitoring | Memuat laporan · Dinas Kesehatan Kabupaten Kulon Progo · Mengambil daftar laporan untuk filter yang dipilih. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Memuat monitoring · Daftar fasilitas dan status akan segera muncul. |
| 577:15840 | D25 · HEALINK · Monitoring · Temon II | Monitoring laporan Puskesmas · Dinas Kesehatan Kabupaten Kulon Progo · Oktober 2026 · Hasil filter Puskesmas Temon II · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Puskesmas Temon II · Kecamatan Temon · Terlambat · Menunggu Review |
| 577:15963 | D26 · DINKES · Monitoring · hasil kosong | Monitoring laporan Puskesmas · Dinas Kesehatan Kabupaten Kulon Progo · Pantau status pelaporan bulanan dari 21 Puskesmas Kulon Progo. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Filter laporan · Bulan |
| 577:16081 | D27 · DINKES · Konfirmasi laporan lengkap v1 | Konfirmasi penerimaan · Dinas Kesehatan Kabupaten Kulon Progo · Periksa kembali periode dan versi sebelum menerima. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · File laporan · Nama file |
| 577:16188 | D28 · HEALINK · Filter monitoring diterima | Filter monitoring diterima · Dinas Kesehatan Kabupaten Kulon Progo · Pilih hasil pemeriksaan untuk laporan periode Oktober 2026. · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Cakupan monitoring · Satu laporan Temon II telah diterima dalam skenario. |
| 577:16280 | D29 · HEALINK · Ringkasan · Temon II diterima | Ringkasan · Puskesmas Temon II · Dinas Kesehatan Kabupaten Kulon Progo · Oktober 2026 · Kecamatan Temon · Data simulasi · Antarmuka demo HEALINK untuk menelusuri proses pelaporan dan pemeriksaan. · Total kunjungan · 1.340 |
| 1242:455 | D30 · BERANDA DINKES · Fitur unggulan | Beranda Dinkes · Connecting Health, Empowering Care. · Data kesehatan Kulon Progo dalam satu dashboard · 21 · Puskesmas terintegrasi · 12 |

#### 10 — Wilayah / Peta HTML Interaktif

| Node | Layar | Penanda layar |
| --- | --- | --- |
| 616:3948 | PETA · HTML Asli · Layar Penuh | Aset peta |
| 620:11086 | DINKES · WILAYAH / Peta Interaktif | Peta interaktif 21 Puskesmas · Data simulasi agregat · Kembali ke Sebaran Wilayah · Filter periode dan Puskesmas tersedia di dalam peta. · Buka Peta di Tab Baru · Monitoring Laporan |
| 620:11366 | PETUGAS · WILAYAH / Peta Interaktif | Peta interaktif 21 Puskesmas · Data simulasi agregat · Kembali ke Sebaran Wilayah · Filter periode dan Puskesmas tersedia di dalam peta. · Buka Peta di Tab Baru · Pelaporan |

## Cakupan Hi-Fidelity dan Hi-Fidelity 2

Inventaris ini mencatat frame langsung berukuran minimal 1400 px di kedua halaman. Varian per tahun/kecamatan mempertahankan pola modul yang sama. Pakai peta layar Hi-Fi Prototype untuk urutan interaksi. Halaman contoh, materi poster, dan ilustrasi yang tidak termasuk alur utama hanya teridentifikasi saat inventaris halaman.

| Halaman | Node | Bagian | Frame |
| --- | --- | --- | ---: |
| Hi-Fidelity | 150:6759 | RINGKASAN | 1 |
| Hi-Fidelity | 150:6960 | RINGKASAN TEMON SEMUA TAHUN | 1 |
| Hi-Fidelity | 150:7128 | RINGKASAN KOKAP SEMUA TAHUN | 1 |
| Hi-Fidelity | 150:7295 | PASIEN | 1 |
| Hi-Fidelity | 150:7510 | WILAYAH | 1 |
| Hi-Fidelity | 150:7729 | WILAYAH TEMON | 1 |
| Hi-Fidelity | 150:8023 | WILAYAH KOKAP | 1 |
| Hi-Fidelity | 150:8242 | PROGRAM DAN MUTU ALL | 1 |
| Hi-Fidelity | 150:8528 | PENYAKIT DAN LAYANAN ALL | 1 |
| Hi-Fidelity | 150:8761 | PENYAKIT DAN LAYANAN TEMON | 1 |
| Hi-Fidelity | 150:8994 | PENYAKIT DAN LAYANAN KOKAP | 1 |
| Hi-Fidelity | 150:9227 | PASIEN KOKAP SEMUA TAHUN | 1 |
| Hi-Fidelity | 150:9442 | PASIEN TEMON SEMUA TAHUN | 1 |
| Hi-Fidelity | 150:9661 | BERANDA | 1 |
| Hi-Fidelity | 150:9992 | Xizmatlar tarixi - Filter | 1 |
| Hi-Fidelity | 150:10438 | Slide 16:9 - 5 | 1 |
| Hi-Fidelity | 285:994 | HEALINK / Tahun / Semua tahun 2022–2026 | 5 |
| Hi-Fidelity | 286:1113 | HEALINK / Tahun / 2022 | 5 |
| Hi-Fidelity | 286:2558 | HEALINK / Tahun / 2023 | 5 |
| Hi-Fidelity | 286:3999 | HEALINK / Tahun / 2024 | 5 |
| Hi-Fidelity | 286:5445 | HEALINK / Tahun / 2025 | 5 |
| Hi-Fidelity | 286:6903 | HEALINK / Tahun / 2026 | 5 |
| Hi-Fidelity | 286:8364 | HEALINK / Kecamatan / Galur | 3 |
| Hi-Fidelity | 286:10800 | HEALINK / Kecamatan / Girimulyo | 3 |
| Hi-Fidelity | 286:13234 | HEALINK / Kecamatan / Kalibawang | 2 |
| Hi-Fidelity | 289:1956 | HEALINK / Kecamatan / Kokap | 3 |
| Hi-Fidelity | 289:4403 | HEALINK / Kecamatan / Lendah | 3 |
| Hi-Fidelity | 289:6886 | HEALINK / Kecamatan / Nanggulan | 2 |
| Hi-Fidelity | 289:8290 | HEALINK / Kecamatan / Panjatan | 3 |
| Hi-Fidelity | 289:10796 | HEALINK / Kecamatan / Pengasih | 3 |
| Hi-Fidelity | 289:13267 | HEALINK / Kecamatan / Samigaluh | 3 |
| Hi-Fidelity | 289:15711 | HEALINK / Kecamatan / Sentolo | 3 |
| Hi-Fidelity | 289:18181 | HEALINK / Kecamatan / Temon | 3 |
| Hi-Fidelity | 289:20670 | HEALINK / Kecamatan / Wates | 2 |
| Hi-Fidelity | 290:2731 | HEALINK / Indeks tampilan | 1 |
| Hi-Fidelity | 394:3536 | BERANDA | 2 |
| Hi-Fidelity | 394:3537 | LOGIN | 2 |
| Hi-Fidelity | 399:3545 | TAMBAHKAN DATA | 11 |
| Hi-Fidelity 2 | 435:11984 | RINGKASAN | 1 |
| Hi-Fidelity 2 | 435:12167 | RINGKASAN TEMON SEMUA TAHUN | 1 |
| Hi-Fidelity 2 | 435:12317 | RINGKASAN KOKAP SEMUA TAHUN | 1 |
| Hi-Fidelity 2 | 435:12466 | PASIEN | 1 |
| Hi-Fidelity 2 | 435:12712 | WILAYAH | 1 |
| Hi-Fidelity 2 | 435:12901 | WILAYAH TEMON | 1 |
| Hi-Fidelity 2 | 435:13154 | WILAYAH KOKAP | 1 |
| Hi-Fidelity 2 | 435:13343 | PROGRAM DAN MUTU ALL | 1 |
| Hi-Fidelity 2 | 435:13574 | PENYAKIT DAN LAYANAN ALL | 1 |
| Hi-Fidelity 2 | 435:13776 | PENYAKIT DAN LAYANAN TEMON | 1 |
| Hi-Fidelity 2 | 435:13978 | PENYAKIT DAN LAYANAN KOKAP | 1 |
| Hi-Fidelity 2 | 435:14180 | PASIEN KOKAP SEMUA TAHUN | 1 |
| Hi-Fidelity 2 | 435:14375 | PASIEN TEMON SEMUA TAHUN | 1 |
| Hi-Fidelity 2 | 435:14561 | BERANDA | 1 |
| Hi-Fidelity 2 | 435:14699 | Xizmatlar tarixi - Filter | 1 |
| Hi-Fidelity 2 | 435:14936 | Slide 16:9 - 5 | 1 |
| Hi-Fidelity 2 | 435:14959 | HEALINK / Tahun / Semua tahun 2022–2026 | 5 |
| Hi-Fidelity 2 | 435:15866 | HEALINK / Tahun / 2022 | 5 |
| Hi-Fidelity 2 | 435:16773 | HEALINK / Tahun / 2023 | 5 |
| Hi-Fidelity 2 | 435:17680 | HEALINK / Tahun / 2024 | 5 |
| Hi-Fidelity 2 | 435:18587 | HEALINK / Tahun / 2025 | 5 |
| Hi-Fidelity 2 | 435:19494 | HEALINK / Tahun / 2026 | 5 |
| Hi-Fidelity 2 | 435:20397 | HEALINK / Kecamatan / Galur | 3 |
| Hi-Fidelity 2 | 435:21610 | HEALINK / Kecamatan / Girimulyo | 3 |
| Hi-Fidelity 2 | 435:22805 | HEALINK / Kecamatan / Kalibawang | 2 |
| Hi-Fidelity 2 | 435:23460 | HEALINK / Kecamatan / Kokap | 3 |
| Hi-Fidelity 2 | 435:24672 | HEALINK / Kecamatan / Lendah | 3 |
| Hi-Fidelity 2 | 435:25939 | HEALINK / Kecamatan / Nanggulan | 2 |
| Hi-Fidelity 2 | 435:26642 | HEALINK / Kecamatan / Panjatan | 3 |
| Hi-Fidelity 2 | 435:27943 | HEALINK / Kecamatan / Pengasih | 3 |
| Hi-Fidelity 2 | 435:29191 | HEALINK / Kecamatan / Samigaluh | 3 |
| Hi-Fidelity 2 | 435:30402 | HEALINK / Kecamatan / Sentolo | 3 |
| Hi-Fidelity 2 | 435:31649 | HEALINK / Kecamatan / Temon | 3 |
| Hi-Fidelity 2 | 435:32933 | HEALINK / Kecamatan / Wates | 2 |
| Hi-Fidelity 2 | 435:33636 | HEALINK / Indeks tampilan | 1 |
| Hi-Fidelity 2 | 435:33702 | BERANDA | 2 |
| Hi-Fidelity 2 | 435:33941 | LOGIN | 3 |
| Hi-Fidelity 2 | 435:34030 | PUSKESMAS · Dashboard dan arsip formulir | 9 |
| Hi-Fidelity 2 | 440:10731 | HEALINK · PELAPORAN PUSKESMAS | 16 |
| Hi-Fidelity 2 | 440:10732 | HEALINK · MONITORING DINKES | 15 |
| Hi-Fidelity 2 | 440:10733 | HEALINK · AKUN DAN NOTIFIKASI | 6 |
| Hi-Fidelity 2 | 441:5182 | HEALINK · ADMIN | 12 |
| Hi-Fidelity 2 | 441:5183 | HEALINK · FILTER DAN STATUS TAMBAHAN | 11 |
| Hi-Fidelity 2 | 442:6401 | HEALINK · USERFLOW TERHUBUNG | 4 |
| Hi-Fidelity 2 | 454:6123 | HEALINK · REVISI PELAPORAN PUSKESMAS | 13 |
| Hi-Fidelity 2 | 470:6683 | HEALINK · MONITORING LAPORAN DINAS KESEHATAN | 5 |
| Hi-Fidelity 2 | 498:7065 | HEALINK · ADMIN / Formulir dan penyaringan | 3 |
| Hi-Fidelity 2 | 511:8653 | HEALINK · NOTIFIKASI TERPADU | 2 |
| Hi-Fidelity 2 | 618:7067 | WILAYAH — Peta HTML Final / Interaktif | 3 |
