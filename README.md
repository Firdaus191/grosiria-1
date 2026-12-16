# 🛒 Grosiria - E-Grocery, Customer Loyalty & Omnichannel Retail

[![Laravel](https://img.shields.io/badge/Laravel-11.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![Filament](https://img.shields.io/badge/Filament-v5-FBBF24?style=for-the-badge&logo=filament&logoColor=black)](https://filamentphp.com)
[![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com)

Grosiria adalah aplikasi web manajemen *e-grocery* berbasis sistem *omnichannel* yang memungkinkan pelanggan berbelanja secara daring dengan opsi pengiriman (Delivery) atau pengambilan mandiri di toko (Pickup Kasir). Repositori ini menggunakan struktur monorepo `client/` dan `server/`; frontend pelanggan memakai React/Vite, sedangkan Laravel tetap menangani API, halaman Admin Filament, autentikasi, dan database.

Aplikasi ini dilengkapi dengan **G-Poin Loyalty System**, mesin rekomendasi statis (*Static Recommendation Engine*), serta Dasbor Admin interaktif (*real-time polling*) yang mematuhi standar pembagian wilayah kerja (Git Flow).

---

## 🚀 Arsitektur & Spesifikasi Teknologi

Proyek ini dibangun menggunakan *stack* teknologi modern dengan pembagian entitas bisnis yang ketat sesuai dengan [ERD Grosiria (13 Tabel) & Modul Git Flow](docs/):

*   **Frontend Pelanggan:** React 19 + Vite 5 (`client/`)
*   **Backend & Halaman Admin:** Laravel 11.x (PHP 8.2+) (`server/`)
*   **Admin Back-Office:** FilamentPHP v5 (Mendukung lokalisasi Rupiah/IDR secara global)
*   **API Authentication:** Laravel Sanctum (stateful cookie untuk client)
*   **Database:** MySQL (Relasi ketat dengan `CASCADE` dan `RESTRICT` via Migration)
*   **Pembayaran:** Konfirmasi pembayaran tunai manual melalui panel Admin; webhook Midtrans belum terhubung.
*   **UI Admin:** Filament; UI pelanggan berada di aplikasi React terpisah.

---

## 🎯 Fitur Inti Berdasarkan Swimlane Flowchart

1.  **Omnichannel Fulfillment:**
    *   **Pickup:** Pelanggan mendapatkan `pickup_code` (PIN) unik saat <em>checkout</em> yang tervalidasi langsung oleh Kasir di dasbor admin.
    *   **Delivery:** Integrasi status pesanan dari `pending_payment` hingga `on_delivery`.
2.  **Loyalty System & Voucher Marketplace:**
    *   Konfirmasi pembayaran Admin mencatat perolehan G-Poin satu kali pada saldo pelanggan dan Point Ledger dalam transaksi database.
3.  **Real-Time Admin Dashboard:**
    *   Widget *polling* otomatis memantau omzet, antrean pesanan, peringatan stok menipis (< 20 pcs), dan sirkulasi G-Poin tanpa membebani <em>server</em> (Optimasi Eager Loading).
4.  **Robust API Endpoint (T08 UTS Validation):**
    *   Endpoint `/api/v1/users` dilindungi oleh *Rate Limiter* (60 request/menit).
    *   Menjamin balasan struktur JSON mutlak untuk seluruh skenario pengujian: HTTP `200 OK` (Sukses), `404 Not Found` (Typo URL), `405 Method Not Allowed` (Salah HTTP Method), dan `500 Internal Server Error` (Koneksi DB Terputus).

---

## 🛠 Panduan Instalasi Lokal (Setup Environment)

Bagi anggota tim pengembang atau dosen penguji yang ingin menjalankan aplikasi Grosiria di komputer lokal (Laragon/XAMPP), ikuti langkah-langkah standar berikut:

### 1. Kloning Repositori
```bash
git clone https://github.com/Firdaus191/grosiria.git
cd grosiria
```

### 2. Instalasi Backend
```powershell
cd server
composer install
Copy-Item .env.example .env
php artisan key:generate
```

### 3. Konfigurasi Basis Data (`server/.env`)
Pastikan Laragon/MySQL berjalan, lalu buat *database* kosong bernama `db_grosiria`. Buka file `.env` dan pastikan konfigurasi berikut aktif untuk mencegah *crash* saat simulasi server mati (TC-05):
```env
DB_CONNECTION=mysql
DB_DATABASE=db_grosiria
SESSION_DRIVER=file
CACHE_STORE=file
CLIENT_URL=http://localhost:5173
SANCTUM_STATEFUL_DOMAINS=localhost,localhost:5173,127.0.0.1,127.0.0.1:5173
```

### 4. Migrasi Database
Jalankan migrasi dari direktori `server/`. Jika ingin mengisi data awal, gunakan `--seed`; hindari `migrate:fresh` pada database yang berisi data karena perintah tersebut menghapus seluruh tabel.
```bash
php artisan migrate --seed
```
`server/database/grosiria.sql` adalah ekspor skema MySQL tanpa data bisnis (hanya metadata migrasi). File tersebut berisi perintah `DROP TABLE IF EXISTS`; impor hanya ke database kosong. Untuk setup normal, gunakan migrasi Laravel.

### 5. Jalankan Backend dan Frontend
Di terminal pertama, dari direktori `server/`:
```bash
php artisan optimize:clear
php artisan serve --host=127.0.0.1 --port=8000
```

Di terminal kedua, dari direktori `client/`:
```bash
npm install
npm run dev -- --host 127.0.0.1
```

Frontend pelanggan tersedia di `http://127.0.0.1:5173`, backend/API di `http://127.0.0.1:8000`, dan panel Admin Filament tetap di `http://127.0.0.1:8000/admin`. Untuk deployment, atur `VITE_API_URL` pada build client ke URL backend serta sesuaikan `CLIENT_URL`, CORS, dan `SANCTUM_STATEFUL_DOMAINS` dengan domain deployment.

*Akses Panel Admin menggunakan:*
*   **Email:** `admin@grosiria.test`
*   **Password:** `password123`

---

## 🧪 Skenario Pengujian Endpoint (T08 UTS)

Sesuai dengan lampiran `T08 - Pengujian Endpoint UTS.xlsx`, lakukan pengujian berikut menggunakan aplikasi **Postman** pada *endpoint* `GET http://127.0.0.1:8000/api/v1/users` dengan header `Accept: application/json`:

| ID Test | Kondisi Skenario | Ekspektasi Status HTTP |
| :--- | :--- | :--- |
| **TC-01** | Mengambil data saat tabel `users` terisi | `200 OK` (JSON Array) |
| **TC-02** | Mengambil data saat tabel `users` kosong | `200 OK` (JSON Empty Array) |
| **TC-03** | Typo URL (Misal: `/api/v1/userr`) | `404 Not Found` (JSON Error) |
| **TC-04** | Menggunakan method `POST` dengan body `{}` | `405 Method Not Allowed` (JSON Error) |
| **TC-05** | *Service* MySQL dimatikan secara paksa | `500 Internal Server Error` (JSON Error) |

## REST API Admin

Admin memperoleh bearer token melalui `POST /api/v1/admin/login` dengan payload `email` dan `password`. Gunakan header `Authorization: Bearer <token>` dan `Accept: application/json` untuk endpoint Admin berikut. Endpoint CRUD hanya dapat digunakan oleh akun ber-role Admin; token dicabut melalui `POST /api/v1/admin/logout`.

| Resource | Base URL | Operasi |
| :--- | :--- | :--- |
| Kategori | `/api/v1/admin/categories` | `GET`, `POST`, `GET /{id}`, `PUT/PATCH /{id}`, `DELETE /{id}` |
| Produk | `/api/v1/admin/products` | `GET`, `POST`, `GET /{id}`, `PUT/PATCH /{id}`, `DELETE /{id}` |
| Voucher | `/api/v1/admin/vouchers` | `GET`, `POST`, `GET /{id}`, `PUT/PATCH /{id}`, `DELETE /{id}` |

Contoh login untuk Postman:

```http
POST http://127.0.0.1:8000/api/v1/admin/login
Accept: application/json
Content-Type: application/json

{"email":"<email-admin>","password":"<password-admin>"}
```

Salin nilai `token` dari response dan kirim pada request Admin berikutnya sebagai `Authorization: Bearer <token>`. Jangan menyimpan token sungguhan di dokumentasi atau Git.

Respons mengikuti status HTTP REST: `201` untuk pembuatan, `200` untuk pembacaan/pembaruan, `204` untuk penghapusan, `401` untuk guest, `403` untuk non-Admin, `404` untuk resource yang tidak ditemukan, `409` untuk relasi yang mencegah penghapusan, dan `422` untuk input tidak valid. Tes terotomasi dijalankan secara terisolasi menggunakan SQLite in-memory:

```powershell
cd server
php artisan test
```
Rekap skenario, expected/actual status, dan bukti nama test tersedia pada [workbook hasil pengujian endpoint](docs/hasil-pengujian-endpoint.xlsx). Skenario mematikan database sengaja ditandai `NOT RUN` agar tidak mengganggu MySQL lokal/shared.

- Frontend Development & Contributions
- Customer POV — User Flow
- Admin POV — User Flow

---

## 🎨 Frontend Development & Contributions

Bagian ini mendokumentasikan pengembangan dan penyempurnaan frontend Grosiria yang dilakukan dalam proses pengembangan project.

### 1. Homepage & Product Catalog
- Penyempurnaan tampilan homepage berdasarkan referensi UI/UX.
- Integrasi data produk dari database ke tampilan katalog.
- Implementasi pencarian produk berdasarkan nama.
- Implementasi filter produk berdasarkan kategori.
- Penyempurnaan tampilan product card dan informasi harga.

### 2. Navigation & Shopping Cart
- Penyempurnaan navbar dan navigasi halaman.
- Integrasi indikator jumlah produk pada keranjang.
- Implementasi penambahan produk ke keranjang.
- Implementasi penambahan dan pengurangan kuantitas produk.
- Implementasi penghapusan produk dari keranjang.
- Sinkronisasi perubahan keranjang dengan database.
- Mempertahankan jumlah keranjang setelah halaman dimuat ulang.

### 3. Checkout & Fulfillment
- Implementasi tampilan checkout.
- Integrasi pilihan Delivery dan Pick Up.
- Validasi ketersediaan stok produk.
- Integrasi alamat pelanggan untuk Delivery.
- Implementasi perhitungan biaya pengiriman.
- Pembuatan pesanan dan detail item pesanan.

### 4. Customer Profile & Order Tracking
- Penyempurnaan tampilan profil pelanggan.
- Implementasi penyimpanan alamat pelanggan.
- Tampilan riwayat dan status pesanan.
- Tampilan nomor pesanan, total transaksi, dan detail produk.
- Tampilan pickup code untuk pesanan Pick Up.
- Tampilan informasi alamat untuk pesanan Delivery.

### 5. G-Poin Digital Membership
- Penyempurnaan tampilan Digital Member Card.
- Tampilan informasi nama dan keanggotaan pelanggan.
- Tampilan saldo G-Poin.
- Tampilan tingkatan member Reguler, Silver, Gold, dan Platinum.
- Implementasi simulasi pergantian tier member.

### 6. Admin Dashboard
- Penyesuaian ringkasan statistik Dashboard Admin.
- Penyempurnaan informasi pesanan terbaru.
- Penyesuaian indikator pesanan belum diproses, siap Pick Up, dalam pengiriman, dan stok habis.

---

## 👤 Customer POV — User Flow

Berikut alur penggunaan aplikasi dari sudut pandang pelanggan.

1. **Register / Login**  
   Pelanggan membuat akun atau masuk menggunakan akun yang sudah terdaftar.

2. **Explore Homepage**  
   Pelanggan melihat halaman utama, kategori, dan produk yang tersedia.

3. **Search & Select Product**  
   Pelanggan mencari produk berdasarkan nama atau memilih kategori tertentu.

4. **Add to Cart**  
   Pelanggan memilih produk dan menentukan jumlah pembelian.

5. **Manage Shopping Cart**  
   Pelanggan memeriksa keranjang, mengubah jumlah produk, atau menghapus produk.

6. **Checkout**  
   Pelanggan memilih metode pemenuhan pesanan:
   - Delivery: produk dikirim ke alamat pelanggan.
   - Pick Up: pelanggan mengambil produk langsung di toko.

7. **Order Creation**  
   Sistem memvalidasi stok, menghitung subtotal dan biaya pengiriman, kemudian membuat pesanan.

8. **Order Tracking & Receipt**

   Pelanggan memantau status pesanan dan mengunduh struk PDF setelah pembayaran dikonfirmasi.

9. **Cash Payment**  
   Pelanggan melakukan pembayaran tunai:
   - Delivery: kepada kurir ketika pesanan diterima.
   - Pick Up: di toko ketika mengambil pesanan.

10. **Loyalty Membership**  
    Pelanggan melihat Digital Member Card, tingkatan member, dan informasi G-Poin.

---

## 🛠 Admin POV — User Flow

Berikut alur penggunaan aplikasi dari sudut pandang Admin.

1. **Admin Login**  
   Admin masuk melalui halaman login khusus Admin.

2. **Dashboard Overview**  
   Admin melihat ringkasan pesanan, stok produk, dan aktivitas terbaru.

3. **Product & Stock Monitoring**  
   Admin memeriksa produk dan ketersediaan stok.

4. **Order Monitoring**  
   Admin memeriksa pesanan pelanggan yang masuk.

5. **Order Processing**  
   Admin memproses pesanan berdasarkan metode Delivery atau Pick Up.

6. **Cash Payment Confirmation**  
   Admin mengonfirmasi pembayaran tunai melalui dialog konfirmasi setelah uang benar-benar diterima. Saldo G-Poin dan Point Ledger pelanggan diperbarui satu kali.

7. **Receipt & Order Completion**

   Setelah pembayaran terkonfirmasi, pelanggan dapat mengunduh struk PDF; Admin memperbarui status pesanan setelah proses pemenuhan selesai.

8. **Customer Monitoring**  
   Admin memeriksa data pelanggan, jumlah akun terdaftar, dan tingkatan member.

---

## 🚧 Development Status & Pending Improvements

Beberapa bagian masih memerlukan pengembangan dan pengujian lanjutan:

- Penyelesaian fitur klaim dan penukaran voucher.
- Penyempurnaan tindakan pengelolaan pesanan pada Admin.
- Pengujian integrasi keseluruhan alur Customer dan Admin.

---
## 📁 Dokumentasi Arsitektur (*Single Source of Truth*)

Seluruh artefak akademik dan panduan rekayasa perangkat lunak tim tersimpan secara rapi pada direktori `/docs/`:
1.  **[Skema Database & ERD](/docs/database/)** (`schema_grosiria.sql` & `erd_grosiria_final.jpg`)
2.  **[Swimlane Flowchart](/docs/flowchart/)** (`flowchart_grosiria.jpg`)
3.  **[Prototipe UI/UX](/docs/ui-prototype/)** (`ui_grosiria.html`)
4.  **[SOP Git Flow & Pull Request](/docs/)** (Panduan Kolaborasi Tim Edisi PDF)
