# Grosiria

Grosiria adalah aplikasi e-grocery untuk melihat katalog kebutuhan harian, membuat pesanan, dan mengelola proses pemenuhan pesanan. Pelanggan dapat memilih pengiriman atau pengambilan di toko; Admin mengelola data produk dan memproses konfirmasi pembayaran tunai.

## Informasi Akademik

| Informasi | Keterangan |
|---|---|
| Mata Kuliah | Pengembangan Aplikasi Bisnis |
| Program Studi | S1 Sistem Informasi |
| Universitas | Universitas Semarang |

## Arsitektur dan Teknologi

Repositori ini memisahkan aplikasi pelanggan dan server pada folder `client/` dan `server/`.

| Bagian | Teknologi |
|---|---|
| Server (`server/`) | PHP 8.2+, Laravel 11, Laravel Sanctum 4, Filament 5 |
| Database | MySQL; nama database lokal pada `.env.example`: `db_grosiria` |
| Client (`client/`) | React 19, Vite 5, Axios, CSS proyek |

Laravel menyediakan REST API, autentikasi, akses database, halaman Blade yang masih digunakan, dan panel Admin Filament. Client React menggunakan Axios dengan cookie kredensial untuk sesi pelanggan. Vite meneruskan request `/api`, `/sanctum`, dan `/storage` ke server pada `http://127.0.0.1:8000` secara default.

Pelanggan login menggunakan sesi cookie stateful Sanctum; endpoint login pelanggan tidak menerbitkan Bearer token. API Admin memiliki login tersendiri yang menerbitkan Sanctum Bearer token ber-ability `admin`. Token berlaku 60 menit secara default (`SANCTUM_EXPIRATION=60`). Panel Filament menggunakan sesi login panel.

## Fitur dan Hak Akses

### Pelanggan (`role=customer`)

- Registrasi dan login, pengelolaan profil serta alamat.
- Melihat katalog, mencari produk berdasarkan nama, dan memfilter kategori.
- Mengelola keranjang dan checkout untuk `delivery` atau `pickup`.
- Melihat riwayat pesanan dan mengunduh struk PDF setelah pembayaran terkonfirmasi.
- Mengklaim voucher, melihat dompet voucher, saldo G-Poin, ledger, dan tier member.

### Admin (`role=admin`)

- Mengelola kategori, produk, stok, voucher, dan data pelanggan melalui panel Admin.
- Memantau ringkasan pesanan serta produk habis dan stok menipis. Widget pesanan terbaru dan ringkasan diperbarui setiap 10 detik; stok menipis berarti stok produk aktif lebih dari 0 dan kurang dari 20.
- Mengonfirmasi pembayaran tunai dan memajukan status pemenuhan pesanan melalui workflow panel.

### Relasi dan aturan bisnis utama

Kategori memiliki produk; pelanggan memiliki alamat, keranjang, pesanan, voucher yang diklaim, dan ledger poin. Pesanan menyimpan item, pembayaran, alamat, serta voucher yang dipakai. Migration menetapkan foreign key dengan aturan cascade, restrict, atau set-null sesuai relasi.

Checkout memvalidasi stok dan mengurangi stok saat pesanan dibuat. Pembayaran saat ini menggunakan alur tunai dan dikonfirmasi Admin melalui panel; tidak ada endpoint API konfirmasi pembayaran. Pickup code dibuat setelah pembayaran berhasil dikonfirmasi. Penghasilan G-Poin dan pembaruan tier disinkronkan pada penyelesaian pembayaran. Tier dihitung dari nilai transaksi terbayar: Reguler mulai Rp0, Silver mulai Rp1.000.000, Gold mulai Rp2.000.000, dan Platinum mulai Rp5.000.000. Pengganda poin masing-masing 1,0x, 1,2x, 1,5x, dan 2,0x.

## Struktur Direktori

```text
grosiria/
├── client/
│   ├── src/                    # Halaman, komponen, API client, dan CSS React
│   ├── package.json
│   ├── package-lock.json
│   └── vite.config.js
├── server/
│   ├── app/                    # Controller, model, service, resource, dan Filament
│   ├── database/
│   │   ├── migrations/
│   │   ├── seeders/
│   │   └── grosiria.sql        # Dump skema MySQL opsional
│   ├── routes/                 # API dan web
│   ├── tests/
│   ├── .env.example
│   └── composer.json
├── docs/
│   ├── hasil-pengujian-endpoint.xlsx
│   └── panduan-pengujian-api-postman.md
├── .editorconfig
├── .gitattributes
├── .gitignore
└── README.md
```

Folder `client/` dan `server/` memiliki manifest dan dependensi masing-masing. File konfigurasi Git dan dokumentasi proyek berada di root agar berlaku untuk seluruh repositori.

## Instalasi dan Menjalankan Aplikasi

### Prasyarat

- PHP 8.2 atau lebih baru dan ekstensi PHP yang dibutuhkan Laravel, termasuk `pdo_mysql`; `pdo_sqlite` diperlukan untuk menjalankan tes backend.
- Composer 2.
- Node.js 18.x atau 20+ dan npm (versi LTS yang didukung Vite 5).
- MySQL 8 direkomendasikan. Migration Laravel menjadi sumber utama skema. MariaDB dapat digunakan melalui migration bila versi dan konfigurasi lokal kompatibel; dump SQL yang disertakan ditujukan untuk MySQL 8.
- Git.

### 1. Clone repositori

Jalankan dari PowerShell:

```powershell
git clone https://github.com/valentino-vz/grosiria.git
Set-Location grosiria
```

### 2. Siapkan database

Buat database kosong bernama `db_grosiria` melalui HeidiSQL atau tool MySQL lain. Nilai awal koneksi pada `server/.env.example` adalah:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_grosiria
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` dengan MySQL lokal. Jangan menaruh kredensial lokal ke Git.

#### Pilihan A — Migration Laravel (disarankan)

Gunakan migration sebagai cara standar membuat skema:

```powershell
Set-Location server
composer install
Copy-Item .env.example .env
```

Perbarui `server/.env` dengan kredensial database yang sesuai, kemudian jalankan:

```powershell
php artisan key:generate
php artisan migrate --seed
```

Seeder membuat akun demo dan data awal. Jalankan `--seed` hanya pada database kosong/awal; seeder menggunakan data akun tetap dan bukan untuk dijalankan berulang kali pada database yang sudah berisi data.

#### Pilihan B — Import dump SQL

`server/database/grosiria.sql` berisi definisi skema dan catatan migration, bukan data bisnis hasil seeder. Dump ini memiliki perintah `DROP TABLE IF EXISTS`; impor hanya ke database kosong atau database lokal yang memang boleh dihapus isinya.

Di HeidiSQL, pilih database `db_grosiria`, lalu gunakan **File → Run SQL file** dan pilih `server/database/grosiria.sql`. Setelah import, jalankan seeder satu kali dari folder `server/`:

```powershell
php artisan db:seed
```

Untuk database MariaDB atau instalasi baru, gunakan Pilihan A karena dump menggunakan karakteristik MySQL 8.

### 3. Jalankan server Laravel

Dari folder `server/`:

```powershell
php artisan optimize:clear
php artisan serve --host=127.0.0.1 --port=8000
```

API dan panel Admin tersedia pada:

- API: `http://127.0.0.1:8000/api/v1`
- Panel Admin Filament: `http://127.0.0.1:8000/admin`

Konfigurasi `.env.example` telah mencantumkan origin client dan domain stateful lokal untuk `localhost:5173` serta `127.0.0.1:5173`. Jika host atau port berbeda, sesuaikan `CLIENT_URL`, `CORS_ALLOWED_ORIGINS`, dan `SANCTUM_STATEFUL_DOMAINS`.

### 4. Jalankan client React

Buka terminal kedua dari root repositori:

```powershell
Set-Location client
npm ci
```

Secara default, Vite mem-proxy API ke `http://127.0.0.1:8000`. Jika ingin mengatur URL API secara eksplisit, buat `client/.env` (file ini tidak disediakan sebagai `.env.example`) dengan:

```env
VITE_API_URL=http://127.0.0.1:8000
```

Nilai tersebut membuat browser mengakses Laravel secara langsung; konfigurasi CORS dan Sanctum di server harus mengizinkan origin client. Untuk memakai proxy Vite bawaan, kosongkan atau jangan set `VITE_API_URL`.

Jalankan client:

```powershell
npm run dev -- --host 127.0.0.1
```

Buka `http://127.0.0.1:5173`. Halaman pelanggan utama menggunakan `/`, `/login`, `/register`, `/account`, `/checkout`, `/orders`, dan `/loyalty`. Panel Admin tetap berada di server pada `/admin`.

### Akun Demo

Akun berikut dibuat oleh `DatabaseSeeder`. Password demo sama untuk ketiga akun; gunakan hanya pada lingkungan lokal.

| Role | Email | Password |
|---|---|---|
| Admin | `admin@grosiria.test` | `password123` |
| Pelanggan | `firdaus@grosiria.test` | `password123` |
| Pelanggan | `pelanggan@grosiria.test` | `password123` |

Akun Admin dapat digunakan untuk panel Filament dan API Admin. Login API Admin mengembalikan Bearer token; login pelanggan menggunakan cookie sesi. Jika seeder belum dijalankan, akun di atas belum tersedia.

## Ringkasan Endpoint API

Semua endpoint memiliki prefix `/api/v1`. Untuk request JSON, gunakan `Accept: application/json` dan `Content-Type: application/json`. Request mutasi pelanggan memakai cookie sesi dan CSRF token sesuai alur Sanctum.

### Publik dan autentikasi

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/catalog` | Publik | Katalog produk aktif, kategori, dan metadata pencarian/filter |
| `GET` | `/api/v1/categories` | Publik | Daftar kategori aktif |
| `POST` | `/api/v1/register` | Publik | Registrasi pelanggan |
| `POST` | `/api/v1/login` | Publik | Login pelanggan berbasis sesi |
| `GET` | `/api/v1/me` | Publik | User pada sesi saat ini; `data: null` untuk guest |
| `POST` | `/api/v1/admin/login` | Publik, kredensial Admin | Login API Admin dan penerbitan token |

### Pelanggan

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `POST` | `/api/v1/logout` | Sesi pelanggan | Logout pelanggan |
| `GET` | `/api/v1/account` | Sesi pelanggan | Profil, alamat, dan voucher tersedia |
| `PUT` | `/api/v1/account/address` | Sesi pelanggan | Membuat atau memperbarui alamat utama |
| `GET` | `/api/v1/cart` | Sesi pelanggan | Isi keranjang dan ringkasan harga |
| `POST` | `/api/v1/cart/update` | Sesi pelanggan | Menambah/mengurangi jumlah produk |
| `DELETE` | `/api/v1/cart/items` | Sesi pelanggan | Menghapus produk dari keranjang |
| `POST` | `/api/v1/checkout` | Sesi pelanggan | Membuat pesanan `delivery` atau `pickup`; voucher opsional |
| `GET` | `/api/v1/orders` | Sesi pelanggan | Riwayat pesanan milik pelanggan |
| `GET` | `/api/v1/orders/{order}/receipt` | Sesi pemilik pesanan | Mengunduh struk PDF setelah pembayaran |
| `GET` | `/api/v1/loyalty` | Sesi pelanggan | G-Poin, tier, voucher, dan ledger |
| `POST` | `/api/v1/vouchers/{voucher}/claim` | Sesi pelanggan | Mengklaim voucher |

### Admin

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/users` | Bearer Admin | Daftar user untuk kebutuhan pengujian T08 |
| `POST` | `/api/v1/admin/logout` | Bearer Admin | Mencabut token Admin yang sedang digunakan |
| `GET`, `POST` | `/api/v1/admin/categories` | Bearer Admin | Daftar dan membuat kategori |
| `GET`, `PUT/PATCH`, `DELETE` | `/api/v1/admin/categories/{category}` | Bearer Admin | Detail, ubah, dan hapus kategori |
| `GET`, `POST` | `/api/v1/admin/products` | Bearer Admin | Daftar dan membuat produk |
| `GET`, `PUT/PATCH`, `DELETE` | `/api/v1/admin/products/{product}` | Bearer Admin | Detail, ubah, dan hapus produk |
| `GET`, `POST` | `/api/v1/admin/vouchers` | Bearer Admin | Daftar dan membuat voucher |
| `GET`, `PUT/PATCH`, `DELETE` | `/api/v1/admin/vouchers/{voucher}` | Bearer Admin | Detail, ubah, dan hapus voucher |

Belum ada endpoint API Admin untuk mengonfirmasi pembayaran atau melakukan CRUD pesanan. Konfirmasi tunai dan transisi status pesanan dilakukan melalui workflow panel Admin.

Status yang sering dijumpai: `200` sukses baca/perbarui, `201` data dibuat, `204` hapus berhasil, `401` belum autentikasi, `403` role tidak berhak, `404` resource tidak ditemukan, `409` konflik relasi, `422` validasi gagal, dan `429` rate limit. Untuk cart, kondisi stok tertentu dikembalikan sebagai `200` dengan `success: false`; periksa juga body, bukan hanya status HTTP.

Panduan skenario API Postman dan tabel hasil tersedia di:

- [Panduan pengujian API Postman](docs/panduan-pengujian-api-postman.md)
- [Workbook hasil pengujian endpoint](docs/hasil-pengujian-endpoint.xlsx)

## Pengujian

Tes backend diatur menggunakan SQLite in-memory melalui `server/phpunit.xml`, sehingga tidak menguji koneksi MySQL lokal:

```powershell
Set-Location server
php artisan test
```

Tes dan build client:

```powershell
Set-Location client
npm test
npm run build
```

Untuk memverifikasi integrasi pada database MySQL serta endpoint yang berjalan, ikuti panduan Postman dan catat status aktual serta bukti screenshot. Jangan menganggap hasil tes SQLite sebagai bukti koneksi MySQL.
