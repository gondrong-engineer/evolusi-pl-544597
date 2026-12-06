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

## API dan frontend Vue

`GET /api/tugas` mengembalikan array tugas dari SQLite dengan field `id`,
`title`, dan `is_completed`. CORS mengizinkan frontend pada
`http://127.0.0.1:5173` dan `http://localhost:5173`.

Siapkan Node.js 26 dan npm. Dengan server Laravel berjalan pada port 8000,
buka terminal lain dan jalankan instalasi pertama berikut.

```bash
cd frontend
npm ci
cp .env.example .env
npm run dev
```

Buka [Beranda Vue](http://127.0.0.1:5173) dan
[Daftar tugas Vue](http://127.0.0.1:5173/tugas). Daftar tugas memuat data API,
menampilkan status loading, kondisi kosong, atau pesan kegagalan yang dapat
dicoba ulang. Pilih Semua, Belum selesai, atau Selesai untuk memfilter data.

`VITE_API_URL` adalah base URL API, termasuk prefix `/api`. Contoh lokal
di `frontend/.env.example` memakai `http://127.0.0.1:8000/api`.
Frontend menambahkan path `/tugas` saat memanggil API. Setelah mengubah
`frontend/.env`, jalankan ulang dev server. Vite memasukkan nilai konfigurasi
ini ke aset saat build, sehingga perubahan alamat API untuk hasil build
memerlukan build baru.

Dev server memakai port 5173 secara tetap. Jika port tersebut sedang dipakai,
tutup proses yang sesuai atau sesuaikan port beserta konfigurasi origin CORS
Laravel.

## Checks frontend

Dari folder `frontend/`, jalankan perintah berikut.

```bash
npm run lint
npm run test
npm run build
```

Unit test Vitest menggunakan data fixture untuk logika filter status dan
berjalan tanpa server Laravel. Script test memakai `vitest run` sehingga
selesai sekali jalan. Hasil build ada di `frontend/dist/`.

## Pipeline frontend

Workflow `Frontend CI` pada `.github/workflows/frontend.yml` menjalankan
`frontend-lint → frontend-test → frontend-build → frontend-deploy`.
Push branch fitur dan PR ke dev/main menjalankan tiga job pertama.
Deploy hanya berjalan pada push ke main.

Job build mengunggah `frontend/dist/` sebagai artifact `frontend-dist`.
Job deploy mengunduh artifact dari run yang sama dan menampilkan isi
`dist/` sebagai simulasi deploy. Nilai `VITE_API_URL` pada build CI memakai
`http://127.0.0.1:8000/api` untuk demonstrasi lokal. Untuk hosting,
sesuaikan nilai ini dengan alamat API tujuan sebelum build.
