# BatikKita Backend

Laravel 12 API untuk aplikasi BatikKita.

## Menjalankan secara lokal

Persyaratan: PHP 8.2 atau lebih baru, Composer, dan ekstensi PHP `pdo_sqlite` (atau MySQL lokal dengan `pdo_mysql`).

1. Pasang dependensi dan siapkan konfigurasi:

   ```bash
   composer install
   cp .env.example .env
   ```

2. Untuk SQLite, pastikan ekstensi `pdo_sqlite` aktif dan buat file database:

   ```bash
   touch database/database.sqlite
   ```

   `.env.example` sudah menggunakan SQLite. Jika memilih MySQL lokal, ubah `DB_CONNECTION`,
   `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.
   Jangan gunakan kredensial database produksi untuk pengembangan lokal.

3. Buat app key, migrasikan skema, dan isi data demo:

   ```bash
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   ```

4. Jalankan API:

   ```bash
   php artisan serve
   ```

   Backend tersedia di `http://localhost:8000`. Jalankan frontend di `http://localhost:5173`;
   konfigurasi Vite meneruskan permintaan API, Sanctum, dan storage ke backend lokal.

### Persistent uploads di Wasmer

Mount persistent volume Wasmer ke `/app/storage/app/public`, lalu set environment variable
`PUBLIC_STORAGE_ROOT` ke path yang sama. Setelah deploy, jalankan
`php artisan storage:link --force` agar URL `/storage/...` menunjuk ke volume. Jangan mengganti
atau menghapus volume setelah file diunggah.

Seeder membuat akun demo lokal. Kredensialnya ada di `database/seeders/DatabaseSeeder.php`;
jangan gunakan akun seeder atau jalankan seeder demo pada database produksi.

## Git dan rahasia

Backend dan frontend adalah dua repository Git terpisah. Push perubahan dari masing-masing
folder repository. File `.env` tidak boleh di-commit; gunakan `.env.example` sebagai template
tanpa kredensial.
