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

## Baseline Docker Tugas 4

Image lokal `evolusi-pl-544597:tugas4` dipertahankan untuk perbandingan ukuran.
Image tersebut berasal dari Dockerfile satu tahap pada main commit
`0e1651decf56ceef9a2a4162b0074bc15edbc9ed`, dengan PHP CLI Debian dan vendor
termasuk development. Dockerfile aktif sekarang adalah versi Tugas 5;
jangan membangunnya ke tag tugas4.

Baseline terakhir terukur pada linux/arm64: image ID
`sha256:fe56b75f95fa10eeb265e362f1f233c5eaed274e6b7232d7e30bbe656155d8c4`,
`.Size` 909572385 byte = 909,572385 MB desimal. Ukur ulang baseline dan image
baru menggunakan `docker image inspect .Size` sebelum menghitung pengurangan.
Angka CONTENT SIZE terkompresi pada Docker Desktop bukan metrik pembanding ini.

Pembuktian cache Tugas 4 memakai builder evolusi-544597-t4-cache pada ARM64:
build pertama 57,58 detik, kedua tanpa perubahan 6,64 detik, ketiga setelah
heading `Daftar tugas` menjadi `Daftar Tugas` 9,33 detik. Ketiganya sukses;
Composer tetap CACHED pada build ketiga. Build pertama termasuk download base
image. Container/volume lama evolusi-pl-544597-t4 tetap terpisah pada port 8080.

## Docker multi-stage (Tugas 5)

Dockerfile memisahkan `builder` dan `runtime`. Keduanya memakai PHP
8.5.13 CLI Alpine 3.23 dengan digest base image yang sama. Composer 2.10.3
hanya tersedia pada builder. Dependensi dikunci composer.lock, dipasang
sebelum kode dengan --no-dev, lalu autoload serta package discovery dibuat
setelah kode tersedia. Runtime hanya menerima aplikasi, vendor produksi,
Blade, aset public, migrasi dan seeder. Frontend Vue tetap dijalankan terpisah.

Runtime menggunakan user/group app UID/GID 10001. Direktori storage,
bootstrap/cache dan /data disiapkan writable saat build. Entrypoint menolak
UID 0, menjalankan migrasi/seeder sebagai app, lalu exec server demo lokal.
Named volume baru mewarisi isi/ownership mountpoint image; jangan gunakan
volume Tugas 4 yang dibuat root. Untuk bind mount, direktori host harus sudah
writable oleh UID/GID tersebut.

Build image baru pada platform yang sama dengan baseline:

```bash
docker buildx build --builder evolusi-544597-t4-cache \
  --platform linux/arm64 --load --progress=plain \
  --build-arg VCS_REF=local -t evolusi-pl-544597:tugas5 .
```

Saat build CI, VCS_REF diisi SHA commit lengkap untuk label OCI revision.
Label source menunjuk repo GitHub agar package GHCR terhubung ke proyek.
Build lokal linux/arm64 berhasil dalam 28,90 detik. Pengukuran `.Size`:

| Image | Ukuran byte | MB desimal |
|---|---:|---:|
| evolusi-pl-544597:tugas4 | 909572385 | 909,572385 |
| evolusi-pl-544597:tugas5 | 226794073 | 226,794073 |

Selisih 682778312 byte = **682,778312 MB**, turun **75,07%**.
Rumus: (ukuran lama - ukuran baru) / ukuran lama × 100%.
ID image baru: `sha256:c1acdc02022f03452fca5514388b61f9aa8b37b3de6ac0b3eb83eb42bb96364c`.

Verifikasi ulang dengan metrik dan platform sama:

```bash
docker images evolusi-pl-544597
docker image inspect evolusi-pl-544597:tugas4 evolusi-pl-544597:tugas5 \
  --format 'Tag={{json .RepoTags}} ID={{.Id}} SizeBytes={{.Size}} Platform={{.Os}}/{{.Architecture}}'
```

Pemeriksaan isi runtime memastikan Composer, compiler, Node/npm, paket
require-dev, tests dan .env lokal tidak ikut. Perintah unzip yang masih ada
adalah applet BusyBox bawaan Alpine; paket unzip yang dipasang di builder
tidak terpasang pada runtime. Bukti healthy, non-root saat melayani, serta
API container dilakukan terpisah setelah tahap pengukuran ini.

Jalankan demo baru tanpa menimpa resource Tugas 4:

```bash
docker run -d --name evolusi-pl-544597-t5 \
  -p 127.0.0.1:8081:8000 \
  --mount type=volume,source=evolusi-pl-544597-t5-data,target=/data \
  evolusi-pl-544597:tugas5
docker logs evolusi-pl-544597-t5
docker exec evolusi-pl-544597-t5 whoami
docker exec evolusi-pl-544597-t5 id
docker ps --filter name=evolusi-pl-544597-t5
```

Pastikan nama container/volume baru serta port 8081 belum dipakai. Entrypoint
membuat SQLite /data/database.sqlite dan key /data/app.key saat runtime.
Nilai key tidak dicetak dan tidak masuk image. Seeder memakai firstOrCreate,
sehingga restart tidak menggandakan empat tugas demo. Volume menyimpan key
dan database; session/cache file berada di filesystem container.

HEALTHCHECK menjalankan PHP untuk GET http://127.0.0.1:8000/up setiap
10 detik, timeout 3 detik, start-period 30 detik dan 3 retries. Hanya respons
200 yang sukses; kegagalan HTTP menghasilkan exit code nonzero. Tunggu status
(healthy) pada docker ps. Ini memeriksa boot HTTP; uji API database dilakukan
terpisah melalui GET http://127.0.0.1:8081/api/tugas dari laptop.
Halaman/filter ada di http://127.0.0.1:8081/. APP_DEBUG=false dan
APP_ENV=production; server artisan serve dipakai untuk demo lokal praktikum.

```bash
docker stop evolusi-pl-544597-t5
docker start evolusi-pl-544597-t5
docker inspect evolusi-pl-544597-t5 --format '{{json .State.Health}}'
```

Untuk Vue lokal, set VITE_API_URL=http://127.0.0.1:8081/api pada
frontend/.env lalu restart dev server. Database serta .env laptop tidak disalin
ke image. .dockerignore juga mengecualikan AGENTS.md dan RULES.md.

## Pipeline container dan GHCR

Workflow Container CI pada .github/workflows/container.yml menjalankan
container-build pada PR ke dev/main. Job ini hanya memiliki contents: read,
membangun target runtime tanpa login registry dan tanpa push. Job
container-publish hanya berjalan pada push main, dengan contents: read dan
packages: write. Login ghcr.io memakai github.actor dan GITHUB_TOKEN otomatis
Actions; tidak perlu PAT atau secret token tambahan.

Kedua job memakai runner ubuntu-24.04-arm serta platform linux/arm64, sesuai
image demo laptop. Buildx menggunakan cache GHA. Publikasi menulis tag
`ghcr.io/gondrong-engineer/evolusi-pl-544597:${{ github.sha }}` dengan SHA
commit lengkap; label OCI source/revision menunjuk repo dan commit tersebut.
Nama image lowercase. Digest hasil push tampil pada log dan job summary.

Image baru dapat ditarik setelah publikasi berhasil, dengan mengganti
SHA_LENGKAP di bawah memakai SHA main dari run yang sukses:

```bash
docker pull ghcr.io/gondrong-engineer/evolusi-pl-544597:SHA_LENGKAP
```

Visibility package diperiksa dan diubah ke Public setelah image terbit;
status repository Public tidak otomatis membuktikan package Public.
Verifikasi publikasi dan pull anonim dilakukan pada tahap berikutnya.

Demo lokal Tugas 5 sudah terverifikasi berjalan sebagai app UID/GID 10001,
berstatus healthy, halaman/filter serta API HTTP 200. Setelah restart,
empat tugas dan APP_KEY tetap sama tanpa menampilkan nilainya.
