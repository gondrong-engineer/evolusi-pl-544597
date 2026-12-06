# evolusi-pl-544597

Aplikasi Laravel untuk melihat daftar tugas dan memfilternya berdasarkan status.
Data contoh tersimpan di SQLite dan tersedia setelah menjalankan seeder.

## Menjalankan aplikasi

Siapkan PHP 8.5 dengan ekstensi PDO SQLite dan Composer. Dari root repo, jalankan
perintah berikut untuk instalasi pertama.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Buka [daftar tugas](http://127.0.0.1:8000). Gunakan **Semua**, **Belum selesai**,
atau **Selesai** untuk memilih status. Pada instalasi yang sudah memiliki
`.env` dan database SQLite, gunakan konfigurasi tersebut dan jalankan server
dengan `php artisan serve`.

## Menjalankan tes

```bash
php artisan test
```

Tes memakai SQLite dalam memori dan mencakup kedua filter status, parameter
status yang tidak dikenal, dan kondisi tanpa tugas yang cocok.
