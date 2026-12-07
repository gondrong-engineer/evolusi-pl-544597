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

## Laravel dalam Docker (Tugas 4)

Dockerfile memakai PHP 8.5 CLI berbasis Debian dan Composer 2.10 dalam satu
tahap aplikasi, termasuk dependensi development sebagai baseline Tugas 4.
Binary Composer disalin dari image resminya. Dependensi dari lockfile dipasang
sebelum kode aplikasi; scripts dan autoload ditunda sampai artisan tersedia.
Laravel dilayani dari public/ melalui `artisan serve` untuk demo lokal ini.
Vue tidak dilayani oleh container Laravel.

Build dari root repository:

```bash
docker build --progress=plain -t evolusi-pl-544597:tugas4 .
```

Jalankan container dengan database demo dalam named volume terpisah:

```bash
docker run -d --name evolusi-pl-544597-t4 \
  -p 127.0.0.1:8080:8000 \
  --mount type=volume,source=evolusi-pl-544597-t4-data,target=/data \
  evolusi-pl-544597:tugas4
docker logs evolusi-pl-544597-t4
docker ps --filter name=evolusi-pl-544597-t4
```

Pastikan nama container dan port belum dipakai sebelum menjalankan perintah.
Entrypoint membuat SQLite `/data/database.sqlite`, menjalankan migrasi, dan
menambahkan empat tugas contoh dengan firstOrCreate tanpa menduplikasi data
saat restart. APP_KEY dibuat saat runtime dan disimpan di `/data/app.key`
dengan izin terbatas, lalu diekspor ke proses Laravel tanpa dicetak ke log.
Volume tersebut menyimpan database dan key saat container dibuat ulang.
Database dan .env laptop tidak disalin ke image. File session/cache berada
di filesystem container dan tidak dijamin bertahan saat container diganti.

Buka `http://127.0.0.1:8080/` untuk halaman Laravel. Di Postman laptop,
kirim GET `http://127.0.0.1:8080/api/tugas` dengan Accept: application/json;
hasil yang diharapkan adalah HTTP 200 dan array JSON dari database container.
Untuk Vue lokal, ubah VITE_API_URL dalam frontend/.env menjadi
`http://127.0.0.1:8080/api`, lalu restart dev server Vue.

Untuk menghentikan dan menjalankan ulang container tanpa menghapus data:

```bash
docker stop evolusi-pl-544597-t4
docker start evolusi-pl-544597-t4
```

### Pembuktian cache build

Cache engine dapat berisi build proyek lain. Gunakan builder khusus tugas
yang baru untuk tiga build pembuktian, dengan nama yang belum dipakai:

```bash
docker buildx create --name evolusi-544597-t4-cache --driver docker-container
docker buildx inspect evolusi-544597-t4-cache --bootstrap
/usr/bin/time -p docker buildx build \
  --builder evolusi-544597-t4-cache --platform linux/arm64 \
  --load --progress=plain -t evolusi-pl-544597:tugas4 .
```

Platform contoh sesuai laptop ARM64. Jalankan perintah build yang persis
sama tiga kali: pertama sebagai baseline cache kosong, kedua tanpa perubahan,
ketiga setelah satu huruf teks Blade berubah. Jangan mengubah Dockerfile,
lockfile atau konfigurasi builder di antara build. Simpan log di luar build
context. Catat waktu `real` dan layer Composer `CACHED` pada build kedua/ketiga.
Pembuatan/bootstrap builder dilakukan sebelum pengukuran; pengunduhan base
image pada build pertama ikut masuk durasinya. Verifikasi durasi sebenarnya
sebelum menyimpulkan build ketiga jauh lebih cepat dari pertama.
