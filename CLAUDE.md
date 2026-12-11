# HEALINK — Aturan implementasi

## Arsitektur

- Gunakan Laravel dan MySQL untuk persistensi, Blade untuk rendering, Tailwind CSS v4 untuk gaya, serta Alpine.js untuk interaksi UI lokal. Pertahankan aturan bisnis, otorisasi, validasi, filter, urutan, dan agregasi di server. Gunakan migration, Eloquent/Query Builder, Form Request, dan policy sesuai konvensi repo.
- Baca [docs/DESIGN_SYSTEM.md](docs/DESIGN_SYSTEM.md) sebelum mengerjakan UI. Pakai token dari [resources/css/app.css](resources/css/app.css) melalui utility Tailwind yang mengacu pada token atau `var(--...)`. Hex, RGB literal dan palet vendor dilarang di kode UI baru. Definisikan perubahan warna di token, lalu perbarui spesifikasinya.
- Card, table, badge, button dan modal wajib berupa komponen Blade reusable di `resources/views/components/ui/` (mis. `<x-ui.card>`). Gunakan props untuk varian dan slot untuk konten, aksi serta judul. Reuse komponen yang sesuai dan migrasikan bertahap bila halaman lama masih memakai implementasi terdahulu.

## App shell

- Gunakan `resources/views/layouts/app.blade.php` untuk halaman baru. Wrapper wajib `flex h-screen overflow-hidden`. Kolom sebelah kanan wajib `flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden`.
- Sidebar `<aside>` wajib `shrink-0 h-full overflow-y-auto` dan berada di luar kontainer scroll halaman. Scroll konten tidak menggeser sidebar. Overflow sidebar hanya untuk navigasi yang lebih panjang dari viewport. Topbar di luar `<main>` dan `shrink-0`.
- `<main>` adalah satu-satunya kontainer scroll vertikal konten halaman. Gunakan `min-h-0 min-w-0 flex-1 overflow-y-auto`. Tabel lebar dapat memiliki scroll horizontal lokal. Gunakan drawer dengan pengembalian fokus untuk navigasi tablet/ponsel.
- Sediakan section Blade `title`, `sidebar`, `topbar` dan `content`. Section `topbar` dapat menambah kontrol mobile dan akun. Halaman dashboard lama memakai jalur kompatibilitas sementara. Saat memigrasikannya, alihkan seluruh shell halaman ke section baru sekaligus.

## Grafik dan tabel

- Grafik baru wajib memakai **ApexCharts via Alpine.js**. Saat komponen dipasang, baca nilai `getComputedStyle(this.$el).getPropertyValue('--color-chart-primary').trim()` dan variabel seri lain dari stylesheet. Terapkan juga token ke grid. Inisialisasi chart sekali, perbarui instance saat data berubah, lalu panggil `destroy()` saat komponen dilepas. Tampilkan sumber, satuan dan keadaan data, serta gunakan label untuk membedakan seri.
- Tabel data wajib memakai paginasi server-side Laravel. Terapkan filter dan pengurutan ke query, panggil `paginate(...)->withQueryString()`, dan render `{{ $items->links() }}`. Gunakan urutan stabil dan nama parameter halaman terpisah jika satu layar memiliki beberapa paginator.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

</laravel-boost-guidelines>
