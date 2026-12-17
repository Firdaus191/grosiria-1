# Panduan Pengujian API Grosiria dengan Postman

Panduan ini disusun dari route, controller, resource, middleware, dan konfigurasi Laravel yang ada di `server/`. Isinya mencakup **34 operasi route API** di `server/routes/api.php`; resource update Admin menerima `PUT` maupun `PATCH`. Pengujian HTTP belum dijalankan dari Postman, sehingga kolom hasil aktual sengaja disiapkan untuk diisi setelah eksekusi.

## 1. Peta API aktual dan catatan penting

Base path API adalah `/api/v1`. Role pelanggan menggunakan guard sesi `customer`, sedangkan Admin menggunakan Sanctum Bearer token dengan ability `admin`.

| Area | Endpoint aktual |
|---|---|
| Publik | `GET /catalog`, `GET /categories`, `POST /register`, `POST /login`, `POST /admin/login`, `GET /me` |
| Admin | `GET /users`; `POST /admin/logout`; CRUD `admin/categories`, `admin/products`, dan `admin/vouchers` |
| Pelanggan | `POST /logout`; `GET /account`; `PUT /account/address`; `GET /cart`; `POST /cart/update`; `DELETE /cart/items`; `POST /checkout`; `GET /orders`; `GET /orders/{order}/receipt`; `GET /loyalty`; `POST /vouchers/{voucher}/claim` |

`GET /api/v1/users` adalah endpoint Admin-only yang aktual; tidak ada route `/api/v1/admin/users`. Tidak ada endpoint API untuk konfirmasi pembayaran atau CRUD pesanan Admin: konfirmasi dilakukan melalui panel Filament `/admin`, lalu hasilnya diverifikasi lewat API pelanggan. Receipt berupa PDF, bukan JSON.

Tidak ditemukan FormRequest terpisah untuk endpoint ini; validasi berada di controller. `GET /api/v1/me` memang publik dan mengembalikan `data: null` jika belum login. Login/register pelanggan **tidak mengembalikan token**. Jangan mengisi `token_user` dengan token buatan; autentikasi pelanggan memakai cookie sesi.

### Status penting sesuai implementasi

- Pelanggan: register sukses `201`; login sukses `200`; kredensial salah `422`.
- Admin: login sukses `200`; kredensial salah `401`; data wajib yang tidak valid `422`.
- Validasi Laravel: umumnya `422` dengan `message` dan `errors`.
- Guard: tanpa autentikasi `401`; akun non-Admin pada route Admin `403`.
- Payload cart yang valid tetapi stok habis / jumlah melebihi stok dapat mengembalikan **`200` dengan `success: false`**.
- Checkout sukses `201`, order awal `pending_payment`, pembayaran tunai `pending`. Pickup code baru dibuat sesudah pembayaran dikonfirmasi.
- Hapus kategori yang masih punya produk, produk yang tercatat di pesanan, atau voucher yang sudah diklaim/dipakai menghasilkan `409`; hapus tanpa referensi menghasilkan `204`.
- API limiter umum: 60 request/menit per user atau IP. Register/login Admin/login pelanggan: 5/menit; checkout dan klaim voucher: 10/menit.

## 2. Persiapan Postman

### 2.1 Jalankan aplikasi

Pastikan backend, database, migration, dan seed yang diperlukan sudah berjalan. Berdasarkan README proyek, URL pengembangan yang umum adalah `http://127.0.0.1:8000`; sesuaikan dengan host/port backend aktif. Jangan gunakan database produksi untuk skenario yang membuat atau menghapus data.

Buat Collection **Grosiria API QA** dan Environment **Grosiria Local**. Tambahkan variabel:

| Variable | Contoh/nilai awal | Catatan |
|---|---|---|
| `base_url` | `http://127.0.0.1:8000` | Host untuk sesi pelanggan |
| `admin_base_url` | `http://localhost:8000` | Host alias opsional agar cookie session pelanggan terpisah dari tes Bearer Admin; gunakan hanya bila backend dapat dijangkau melalui alias ini |
| `client_origin` | `http://127.0.0.1:5173` | Origin harus sesuai `SANCTUM_STATEFUL_DOMAINS` dan `CORS_ALLOWED_ORIGINS` |
| `admin_client_origin` | `http://localhost:5173` | Origin untuk skenario Admin bila memakai `admin_base_url` |
| `token_admin` | kosong | Diisi otomatis setelah login Admin |
| `token_user` | kosong | Sengaja kosong: API pelanggan menggunakan sesi cookie, bukan Bearer token |
| `xsrf_token` | kosong | Diisi dari cookie `XSRF-TOKEN` |
| `run_id` | kosong | Pembeda data QA |
| `user_email`, `user_password`, `user_phone` | kosong | Dibuat otomatis |
| `category_id`, `category_delete_id` | kosong | ID hasil create |
| `product_id`, `product_delete_id` | kosong | ID hasil create |
| `voucher_id`, `voucher_delete_id`, `user_voucher_id` | kosong | ID hasil create/claim |
| `order_id`, `created_id` | kosong | ID hasil checkout / ID record terakhir dibuat |

Pada Collection > **Authorization**, pilih **No Auth**. Atur header Collection:

```text
Accept: application/json
Content-Type: application/json
```

Tambahkan header `Origin: {{client_origin}}` dan `X-XSRF-TOKEN: {{xsrf_token}}` untuk folder/request yang menggunakan sesi stateful. Aktifkan cookie jar Postman; jangan menyalin cookie session secara manual. Untuk Admin, gunakan Bearer Token `{{token_admin}}`.

> **Pemisahan sesi:** Sanctum dikonfigurasi dengan guard `customer`. Jika cookie sesi pelanggan ikut terkirim pada request Admin, sesi pelanggan dapat terpilih sebelum Bearer token dan menghasilkan `403`. Cara paling aman adalah memakai host alias berbeda (`127.0.0.1` untuk pelanggan dan `localhost` untuk Admin, keduanya tercantum di konfigurasi lokal proyek) atau menghapus cookie pelanggan dari Postman Cookie Manager sebelum pengujian Admin. Jika memakai alias, atur `Origin` yang sesuai dan pastikan backend menerima kedua host. Jangan mengubah konfigurasi server hanya untuk melewati autentikasi.

Untuk skenario guest `401`, pastikan **cookie jar juga tidak mengirim sesi pelanggan**; memilih Authorization `No Auth` saja tidak menghapus cookie otomatis.

### 2.2 Script Collection

Pada Collection > **Scripts > Pre-request**, buat identitas QA sekali per run. Untuk run baru, hapus variabel `run_id` dari Environment sebelum mengirim request pertama.

```javascript
if (!pm.environment.get("run_id")) {
  const id = String(Date.now());
  const start = new Date(Date.now() - 60 * 1000);
  const end = new Date(Date.now() + 30 * 24 * 60 * 60 * 1000);
  const formatDate = (date) => date.toISOString().slice(0, 19).replace("T", " ");

  pm.environment.set("run_id", id);
  pm.environment.set("user_email", `qa-${id}@example.test`);
  pm.environment.set("user_password", "Password123!");
  pm.environment.set("user_phone", `08${id.slice(-12)}`);
  pm.environment.set("category_slug", `qa-category-${id}`);
  pm.environment.set("category_name", `QA Category ${id}`);
  pm.environment.set("category_delete_slug", `qa-delete-category-${id}`);
  pm.environment.set("product_sku", `QA-${id}`);
  pm.environment.set("product_slug", `qa-product-${id}`);
  pm.environment.set("product_name", `QA Product ${id}`);
  pm.environment.set("product_delete_sku", `QA-DEL-${id}`);
  pm.environment.set("product_delete_slug", `qa-delete-product-${id}`);
  pm.environment.set("voucher_code", `QA-${id}`);
  pm.environment.set("voucher_delete_code", `QA-DEL-${id}`);
  pm.environment.set("voucher_start", formatDate(start));
  pm.environment.set("voucher_end", formatDate(end));
}
```

Jalankan `GET {{base_url}}/sanctum/csrf-cookie` sebelum request POST/PUT/PATCH/DELETE yang memakai stateful middleware. Tambahkan `Origin: {{client_origin}}`. Cookie jar menyimpan cookie sesi dan CSRF; script **Post-response** request CSRF menyimpan nilai untuk header:

```javascript
const csrf = pm.cookies.get("XSRF-TOKEN");
if (csrf) {
  pm.environment.set("xsrf_token", decodeURIComponent(csrf));
}
pm.test("CSRF cookie tersedia", function () {
  pm.expect(csrf).to.be.a("string").and.not.empty;
});
```

Post-response request `POST /api/v1/admin/login`:

```javascript
pm.test("Login Admin berhasil", function () {
  pm.response.to.have.status(200);
});
if (pm.response.code === 200) {
  const body = pm.response.json();
  if (body.token) pm.environment.set("token_admin", body.token);
}
```

Post-response untuk endpoint create resource yang membungkus record di `data`:

```javascript
if (pm.response.code === 201) {
  const body = pm.response.json();
  const record = body.data;
  if (record && record.id) pm.environment.set("created_id", String(record.id));
}
```

Tambahkan penyimpanan ID spesifik pada request terkait (contoh kategori):

```javascript
if (pm.response.code === 201) {
  const id = pm.response.json().data.id;
  pm.environment.set("category_id", String(id));
  pm.environment.set("created_id", String(id));
}
```

Gunakan pola sama untuk `product_id`, `voucher_id`, dan `order_id`. Endpoint klaim menyimpan `data.user_voucher.id` ke `user_voucher_id`. Pelanggan tidak menyimpan `token_user`; login sukses harus mempertahankan cookie jar.

## 3. Urutan eksekusi dan skenario

Pilih Environment yang benar dan jalankan request berurutan. Payload memakai variabel Postman di atas. Untuk pengujian negatif, jangan jalankan terlalu sering sampai mengaktifkan limiter; batas login ketat, sehingga skenario `429` dikerjakan paling akhir.

### A — CSRF, registrasi, autentikasi, dan akses role

**A-01 — Siapkan cookie CSRF (sebelum POST stateful).**

```http
GET {{base_url}}/sanctum/csrf-cookie
Origin: {{client_origin}}
Accept: application/json
```

Biarkan Postman menyimpan cookie `XSRF-TOKEN` dan session. Jika script tidak menemukan cookie, periksa host, Origin, cookie jar, CORS, dan `SANCTUM_STATEFUL_DOMAINS`.

**A-02 — Register pelanggan (positif).**

```http
POST {{base_url}}/api/v1/register
Origin: {{client_origin}}
X-XSRF-TOKEN: {{xsrf_token}}
```

```json
{
  "name": "QA Customer",
  "email": "{{user_email}}",
  "phone": "{{user_phone}}",
  "password": "{{user_password}}",
  "password_confirmation": "{{user_password}}"
}
```

Harapan `201`, `message: "Akun berhasil dibuat. Silakan login."`, dan `data` berisi resource user (id, name, email, phone, role, points_balance, member_tier, point_multiplier, created_at). Register tidak otomatis login.

**A-03 — Register invalid/duplikat (negatif).** Kirim body `{}` untuk `422` dengan errors `name`, `email`, `phone`, `password`. Ulangi A-02 menggunakan email atau phone yang sama untuk menguji unique `422`. Validasi `password` memerlukan minimal 8 karakter dan konfirmasi cocok.

**A-04 — Login pelanggan (positif).**

```http
POST {{base_url}}/api/v1/login
Origin: {{client_origin}}
X-XSRF-TOKEN: {{xsrf_token}}
```

```json
{"email":"{{user_email}}","password":"{{user_password}}"}
```

Harapan `200`, `message: "Selamat datang kembali di Grosiria!"`, `data` resource user, dan cookie session tetap tersimpan. Tidak ada `token` di response.

**A-05 — Login pelanggan invalid (negatif).** Kirim email terdaftar dengan password salah; harapan `422` dan `errors.email`. Field kosong/format email salah juga `422`. Jangan mengharapkan `401` untuk kredensial pelanggan salah.

**A-06 — Identitas publik dan sesi.**

- `GET {{base_url}}/api/v1/me` tanpa sesi: `200`, `{"data":null}`.
- Ulangi setelah A-04, dengan cookie jar yang sama: `200`, `data` berisi user yang login.
- `GET {{base_url}}/api/v1/account` tanpa sesi: `401`; setelah login: `200`, `data.user`, `data.addresses`, `data.available_vouchers`.

**A-07 — Login Admin (positif).** Dapatkan CSRF cookie untuk `admin_base_url`/Origin Admin bila host dipisah.

```http
POST {{admin_base_url}}/api/v1/admin/login
Origin: {{admin_client_origin}}
X-XSRF-TOKEN: {{xsrf_token}}
```

```json
{"email":"admin@grosiria.test","password":"password123"}
```

Kredensial tersebut adalah kredensial **seeder lokal** yang tercatat di README; hanya berhasil bila database memang sudah di-seed dan password belum diubah. Harapan `200`, `message: "Login Admin berhasil."`, `token`, dan `data.role: "admin"`. Simpan `token` otomatis ke `token_admin`.

**A-08 — Login Admin invalid (negatif).** Password salah: `401`, `{"message":"Email atau password Admin tidak valid."}`. Field wajib tidak ada/format email salah: `422`.

**A-09 — Hak akses `/users`.**

- `GET {{base_url}}/api/v1/users` tanpa kredensial: `401`.
- Dengan Bearer token pelanggan atau sesi pelanggan: `403`.
- Dengan `Authorization: Bearer {{token_admin}}` dan konteks Admin terpisah: `200`; bentuk response berisi `status`, `code`, `message`, `total`, dan `data`.

**A-10 — Logout pelanggan.** `POST {{base_url}}/api/v1/logout` dengan cookie pelanggan dan CSRF header: `200`, `{"message":"Anda berhasil keluar dari akun."}`. `GET /api/v1/me` sesudah logout: `200`, `data:null`; `GET /api/v1/account`: `401`. Tanpa sesi, endpoint logout juga `401`.

### B — Katalog publik

**B-01 — Kategori publik.** `GET {{base_url}}/api/v1/categories`; harapan `200`, `data` berupa kategori aktif.

**B-02 — Katalog, cari, dan filter.** `GET {{base_url}}/api/v1/catalog`; harapan `200`, `data.categories`, `data.products`, `data.cart_quantities`, `meta`. Uji query params `search={{product_name}}` dan `category={{category_id}}`; hanya produk aktif dengan stok positif yang dipaparkan. `category=999999` bukan error validasi; harapan tetap `200` dan daftar produk kosong.

### C — Data master Admin (jalankan dengan Bearer Admin)

Setiap CRUD Admin di bawah menggunakan `Authorization: Bearer {{token_admin}}`. Create harus menghasilkan `201`; show/update `200`; delete berhasil `204` tanpa body. Tanpa token harapan `401`, dengan user non-Admin `403`.

#### C1 — Categories

**Index:** `GET {{admin_base_url}}/api/v1/admin/categories` → `200`, resource collection `data`, `links`, `meta`.

**Create positif:**

```http
POST {{admin_base_url}}/api/v1/admin/categories
```
```json
{"name":"{{category_name}}","slug":"{{category_slug}}","is_active":true}
```

Simpan `data.id` sebagai `category_id`.

**Create negatif:** `{}` → `422` untuk `name` dan `slug`; ulangi slug yang sama → `422`.

**Show:** `GET {{admin_base_url}}/api/v1/admin/categories/{{category_id}}` → `200`, `data` memuat id, parent_id, parent, name, slug, icon_path, is_active, timestamps. ID `999999` → `404`.

**Update:** `PATCH {{admin_base_url}}/api/v1/admin/categories/{{category_id}}` body `{"name":"{{category_name}} Updated"}` → `200`. Uji slug duplikat atau `parent_id` sama dengan ID kategori itu sendiri → `422`.

**Delete:** Buat kategori kedua tanpa produk memakai payload create yang sama, dengan `name` dan `slug` unik (slug `{{category_delete_slug}}`); simpan ID hasilnya sebagai `category_delete_id`, lalu delete → `204`. Delete kategori utama yang masih dipakai produk → `409`, pesan kategori masih punya produk.

#### C2 — Products

**Index:** `GET {{admin_base_url}}/api/v1/admin/products` → `200`, collection `data`, `links`, `meta`.

**Create positif:**

```http
POST {{admin_base_url}}/api/v1/admin/products
```
```json
{
  "category_id": {{category_id}},
  "sku": "{{product_sku}}",
  "name": "{{product_name}}",
  "slug": "{{product_slug}}",
  "base_price": 10000,
  "discount_price": 9000,
  "stock": 12,
  "unit": "pcs",
  "bonus_points": 4,
  "is_active": true
}
```

Harapan `201`, `data` berisi resource produk dan kategori; simpan `data.id` sebagai `product_id`.

**Create negatif:** `category_id` tidak ada/omitted, `base_price` negatif, atau `stock` negatif → `422`. `discount_price` lebih tinggi daripada `base_price` → `422`. SKU/slug duplikat → `422`.

**Show:** `GET {{admin_base_url}}/api/v1/admin/products/{{product_id}}` → `200`; ID tidak ada → `404`.

**Update:** `PATCH {{admin_base_url}}/api/v1/admin/products/{{product_id}}` body `{"stock":11}` → `200`. `{"stock":-1}` atau `discount_price` lebih tinggi dari harga normal → `422`.

**Delete:** Buat produk kedua menggunakan `product_delete_sku`, `product_delete_slug`, kategori utama, harga valid, stok positif; simpan ID hasilnya sebagai `product_delete_id`, lalu hapus sebelum checkout → `204`. Produk utama yang sudah tercatat di `order_items` setelah checkout → `409`.

#### C3 — Vouchers

**Index:** `GET {{admin_base_url}}/api/v1/admin/vouchers` → `200`, resource collection `data`, `links`, `meta`.

**Create positif:**

```http
POST {{admin_base_url}}/api/v1/admin/vouchers
```
```json
{
  "code": "{{voucher_code}}",
  "title": "QA Voucher",
  "discount_type": "fixed",
  "discount_value": 1000,
  "min_purchase_amount": 0,
  "points_cost": 0,
  "quota": 10,
  "start_date": "{{voucher_start}}",
  "end_date": "{{voucher_end}}",
  "is_active": true
}
```

Harapan `201`, `data` berisi resource voucher; simpan `data.id` sebagai `voucher_id`.

**Create negatif:** `{}` → `422`; diskon percentage di atas 100, tanggal akhir sebelum tanggal mulai, atau kode duplikat → `422`.

**Show:** `GET {{admin_base_url}}/api/v1/admin/vouchers/{{voucher_id}}` → `200`; ID tidak ada → `404`.

**Update:** `PATCH {{admin_base_url}}/api/v1/admin/vouchers/{{voucher_id}}` body `{"title":"QA Voucher Updated"}` → `200`. Tanggal akhir sebelum tanggal mulai atau percentage >100 → `422`.

**Delete:** Buat voucher tambahan dengan `voucher_delete_code`, kuota positif, tanggal berlaku, lalu simpan ID sebagai `voucher_delete_id` dan hapus sebelum diklaim/dipakai → `204`. Hapus voucher yang diklaim atau dirujuk pesanan → `409`.

### D — Alur pelanggan: alamat, loyalty, cart, checkout

Karena A-10 sudah logout, login kembali dengan A-04 sebelum mulai bagian ini. Refresh CSRF cookie bila sesi/host berubah. Untuk uji lintas-pemilik receipt di D-08, siapkan akun pelanggan kedua dan login melalui cookie jar/host terpisah.

**D-01 — Simpan alamat.** Setelah login pelanggan dan CSRF refresh bila dibutuhkan:

```http
PUT {{base_url}}/api/v1/account/address
```
```json
{
  "recipient_name": "QA Customer",
  "phone": "{{user_phone}}",
  "full_address": "Jalan QA 1, Semarang",
  "postal_code": "50100"
}
```

Harapan `200`, data alamat. Body kosong / `recipient_name` kosong / `full_address` lebih dari 1000 karakter → `422`. Tanpa login → `401`.

**D-02 — Loyalty sebelum transaksi.** `GET {{base_url}}/api/v1/loyalty` → `200`; `data` memuat `user`, `total_spent`, `user_vouchers`, `vouchers`, `point_ledgers`. Tanpa login → `401`. Tier dihitung dari transaksi yang pembayarannya `settlement`/`capture`; tier: reguler (0), silver (Rp1.000.000), gold (Rp2.000.000), platinum (Rp5.000.000). Pengganda poin masing-masing 1.0, 1.2, 1.5, 2.0.

**D-03 — Klaim voucher.** `POST {{base_url}}/api/v1/vouchers/{{voucher_id}}/claim`, cookie pelanggan + CSRF. Voucher QA di C3 `points_cost: 0`, jadi pelanggan baru dapat mengklaimnya. Harapan `201`, `message: "Voucher berhasil diklaim."`, `data.user_voucher` dan `data.user`; simpan `data.user_voucher.id` sebagai `user_voucher_id`.

Negatif: klaim voucher sama untuk kedua kalinya, voucher expired/nonaktif/kuota habis, atau saldo poin tidak cukup → `422`; voucher ID tidak ada → `404`; tanpa login → `401`.

**D-04 — Cart kosong dan isi.**

- `GET {{base_url}}/api/v1/cart` setelah login → `200`, `data.items`, `cart_count`, `subtotal_normal`, `subtotal_discounted`, `product_discount`, `points_estimate`. Tanpa login → `401`.
- Tambahkan produk utama: `POST {{base_url}}/api/v1/cart/update` body `{"product_id":{{product_id}},"delta":1}` → `200`, `success:true`, `quantity`, `cart_count`.
- Payload invalid seperti `delta:0`, `product_id` tak ada → `422`.
- Edge stok: set `delta:1` berulang sampai kuantitas melebihi stok → `200`, `success:false`, pesan jumlah melebihi stok. Produk tidak aktif/stok nol → `200`, `success:false`.
- Hapus item: `DELETE {{base_url}}/api/v1/cart/items` body `{"product_id":{{product_id}}}` → `200`, `success:true`, `cart_count`. User tanpa cart mendapat `404`; `product_id` invalid mendapat `422`.

**D-05 — Checkout positif (pickup).** Pastikan cart berisi produk, lalu:

```http
POST {{base_url}}/api/v1/checkout
```
```json
{"fulfillment_method":"pickup"}
```

Harapan `201`, message memuat nomor pesanan, `data.id`, `data.order_status: "pending_payment"`, `data.payment.transaction_status: "pending"`. Simpan `data.id` sebagai `order_id`. Checkout akan mengurangi stok dan mengosongkan cart; pengulangan checkout tanpa isi cart harus `422`.

Untuk memakai voucher klaim, isi ulang cart setelah checkout pertama, lalu tambahkan `"user_voucher_id": {{user_voucher_id}}` pada checkout berikutnya. Voucher hanya boleh milik user, berstatus available, masih berlaku, memenuhi minimum pembelian, dan tidak sedang digunakan pada order pending lainnya. ID voucher milik user lain/tidak tersedia → `422`.

Negatif checkout: `{}` atau fulfillment selain `delivery`/`pickup` → `422`; cart kosong → `422`; pilih `delivery` tanpa alamat utama → `422`. Untuk uji delivery positif, alamat harus dibuat di D-01; jika subtotal kurang dari Rp100.000 biaya kirim Rp10.000, dan mulai Rp100.000 gratis.

**D-06 — Daftar pesanan.** `GET {{base_url}}/api/v1/orders` → `200`, `data` hanya pesanan user yang login dan memuat relasi items, payment, address, voucher. Tanpa login → `401`.

**D-07 — Konfirmasi pembayaran Admin (panel, bukan API).**

1. Login ke panel Filament `/admin` memakai akun Admin lokal.
2. Buka menu pesanan `/admin/orders`, cari nomor order dari D-05.
3. Pastikan status pembayaran `pending`; pilih aksi **Konfirmasi Pembayaran**, periksa dialog nominal dan nomor pesanan, lalu konfirmasi hanya untuk simulasi data QA.
4. Harapan: payment menjadi `settlement`; pickup menjadi `ready_for_pickup` dan memperoleh `pickup_code`; delivery menjadi `processing`. G-Poin dan tier disinkronkan satu kali.
5. Tidak ada endpoint API untuk aksi ini. Ambil screenshot panel sebagai bukti lintas-role.

**D-08 — Receipt.** Setelah D-07, kirim `GET {{base_url}}/api/v1/orders/{{order_id}}/receipt` dengan sesi pemilik. Override header `Accept: application/pdf`. Harapan `200`, `Content-Type: application/pdf`, response berupa file PDF. Untuk uji IDOR, login sebagai pelanggan kedua dan gunakan `order_id` pelanggan pertama; hasil `404`, sama seperti order belum dibayar atau ID tidak ada. Tanpa login → `401`. Jangan menilai body PDF sebagai JSON.

**D-09 — Loyalty setelah pembayaran.** Ulangi `GET {{base_url}}/api/v1/loyalty`; verifikasi saldo G-Poin, ledger earn, dan total belanja berubah sesuai pembayaran. Ulangi `GET /api/v1/orders` dan receipt untuk memastikan status pembayaran dan struk konsisten.

### E — Delete, logout Admin, limiter, dan kesalahan route

Jalankan skenario delete positif/konflik C1–C3 sebelum membersihkan data terkait. Untuk logout Admin:

```http
POST {{admin_base_url}}/api/v1/admin/logout
Authorization: Bearer {{token_admin}}
```

Harapan `200`, `{"message":"Token Admin berhasil dicabut."}`. Hapus variabel `token_admin` setelah sukses. Request Admin berikutnya memakai token lama harus `401`.

Kesalahan route: `POST {{base_url}}/api/v1/categories` (route tersebut hanya GET) → `405` JSON. `GET {{base_url}}/api/v1/no-such-endpoint` → `404` JSON. Bentuk error 404/405 memakai `status`, `code`, `message`; exception 500 ditampilkan generik, tidak berisi stack trace.

Rate-limit opsional dan **jalankan terakhir**: batas login 5/menit, register 5/menit, admin login 5/menit, checkout/claim 10/menit, API umum 60/menit. Kirim request sampai melewati batas untuk memeriksa `429`; jangan menjalankan test runner paralel dari IP yang sama.

## 4. Contoh bentuk response untuk dicocokkan

Validasi gagal (Laravel `422`, field error aktual menyesuaikan request):

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email field is required."]
  }
}
```

Respons cart yang valid secara bentuk tetapi gagal aturan stok tetap `200`:

```json
{
  "success": false,
  "message": "Jumlah melebihi stok yang tersedia."
}
```

Respons checkout sukses (diringkas):

```json
{
  "message": "Pesanan GR-... berhasil dibuat. Pembayaran dilakukan secara tunai.",
  "data": {
    "id": 123,
    "order_status": "pending_payment",
    "fulfillment_method": "pickup",
    "payment": {"transaction_status": "pending"}
  }
}
```

Response aktual dapat memiliki field tambahan dari Eloquent/resource. Cocokkan status dan key penting, jangan menganggap contoh ringkas sebagai response lengkap.

## 5. Prioritas screenshot Bab IV Subbab 4.2

Ambil screenshot langsung dari Postman setelah request dijalankan; pastikan method, URL, status, response, dan nama Environment tampak, serta jangan menampilkan secret token penuh.

1. Register pelanggan sukses `201` dan validasi register `422`.
2. Login pelanggan sukses `200` (tunjukkan cookie/session, bukan token) dan login gagal `422`.
3. Login Admin sukses `200` dengan token disamarkan; akses Admin tanpa token `401` dan role pelanggan `403`.
4. CRUD kategori/produk/voucher: satu create `201`, satu response update `200`, validasi `422`, dan delete conflict `409`.
5. Katalog/filter dan hasil cart `success:true`, disertai edge stok `success:false` dengan status `200`.
6. Klaim voucher `201`, klaim duplikat/tidak eligible `422`.
7. Checkout `201` berstatus `pending_payment`, lalu screenshot konfirmasi pembayaran Filament.
8. Daftar pesanan sesudah pembayaran, receipt PDF `200`, serta loyalty/G-Poin setelah settlement.
9. Method salah `405` dan route salah `404`.

## 6. Rekapitulasi siap salin ke Excel

Di setiap baris, `Actual Status` dan `Hasil PASS/FAIL` sengaja memakai placeholder. Ganti setelah tes nyata. Payload ditulis ringkas; gunakan body lengkap yang tercantum pada bagian skenario di atas.

| ID Test | Menu | Skenario Pengujian | Endpoint/URL | Method | Payload/Request Body | Expected Status | Actual Status | Hasil PASS/FAIL | Catatan/Response |
|---|---|---|---|---|---|---:|---|---|---|
| A-01 | CSRF | Ambil CSRF cookie sebelum request stateful | `/sanctum/csrf-cookie` | GET | Tanpa body; Origin pelanggan | 204 | [Isi setelah tes] | [Isi setelah tes] | Cookie XSRF-TOKEN dan session |
| A-02 | Autentikasi User | Registrasi valid | `/api/v1/register` | POST | name, email, phone, password, password_confirmation valid | 201 | [Isi setelah tes] | [Isi setelah tes] | data user; bukan token |
| A-03 | Autentikasi User | Registrasi field wajib kosong/duplikat | `/api/v1/register` | POST | `{}` atau email/phone yang telah dipakai | 422 | [Isi setelah tes] | [Isi setelah tes] | errors validasi |
| A-04 | Autentikasi User | Login valid dan sesi tersimpan | `/api/v1/login` | POST | email/password valid | 200 | [Isi setelah tes] | [Isi setelah tes] | data user dan cookie |
| A-05 | Autentikasi User | Login dengan password salah | `/api/v1/login` | POST | email terdaftar, password salah | 422 | [Isi setelah tes] | [Isi setelah tes] | errors.email |
| A-06 | Autentikasi User | Cek identitas sebagai guest | `/api/v1/me` | GET | Tanpa sesi | 200 | [Isi setelah tes] | [Isi setelah tes] | data null |
| A-06b | Autentikasi User | Cek identitas setelah login | `/api/v1/me` | GET | Cookie sesi pelanggan | 200 | [Isi setelah tes] | [Isi setelah tes] | data user |
| A-06c | Akun User | Buka akun sebagai guest | `/api/v1/account` | GET | Tanpa cookie | 401 | [Isi setelah tes] | [Isi setelah tes] | Unauthenticated |
| A-06d | Akun User | Buka akun setelah login | `/api/v1/account` | GET | Cookie sesi pelanggan | 200 | [Isi setelah tes] | [Isi setelah tes] | user, addresses, available_vouchers |
| A-07 | Autentikasi Admin | Login Admin lokal valid | `/api/v1/admin/login` | POST | Email/password seeder | 200 | [Isi setelah tes] | [Isi setelah tes] | Simpan token_admin; samarkan saat screenshot |
| A-08 | Autentikasi Admin | Password salah / field wajib kosong | `/api/v1/admin/login` | POST | Password salah atau `{}` | 401 / 422 | [Isi setelah tes] | [Isi setelah tes] | Kredensial salah 401 |
| A-09a | Hak Akses | Akses daftar user tanpa autentikasi | `/api/v1/users` | GET | Tanpa token dan tanpa cookie sesi | 401 | [Isi setelah tes] | [Isi setelah tes] | Endpoint Admin-only |
| A-09b | Hak Akses | Akses daftar user sebagai pelanggan | `/api/v1/users` | GET | Cookie sesi pelanggan | 403 | [Isi setelah tes] | [Isi setelah tes] | Akses hanya Admin |
| A-09c | Hak Akses | Akses daftar user sebagai Admin | `/api/v1/users` | GET | Bearer token_admin | 200 | [Isi setelah tes] | [Isi setelah tes] | status, code, total, data |
| A-10 | Autentikasi User | Logout pelanggan | `/api/v1/logout` | POST | Cookie pelanggan + CSRF | 200 | [Isi setelah tes] | [Isi setelah tes] | me menjadi null |
| A-10b | Autentikasi User | Logout tanpa sesi | `/api/v1/logout` | POST | Tanpa cookie | 401 | [Isi setelah tes] | [Isi setelah tes] | Unauthenticated |
| B-01 | Katalog | Daftar kategori aktif | `/api/v1/categories` | GET | Tanpa body | 200 | [Isi setelah tes] | [Isi setelah tes] | data array |
| B-02 | Katalog | Daftar produk dan metadata | `/api/v1/catalog` | GET | Tanpa query | 200 | [Isi setelah tes] | [Isi setelah tes] | data + meta |
| B-02b | Katalog | Cari dan filter kategori | `/api/v1/catalog?search=...&category=...` | GET | Query search/category | 200 | [Isi setelah tes] | [Isi setelah tes] | Produk aktif dan stok > 0 |
| B-02c | Katalog | Filter kategori tak memiliki produk | `/api/v1/catalog?category=999999` | GET | Query category tidak cocok | 200 | [Isi setelah tes] | [Isi setelah tes] | products kosong, bukan 422 |
| C1-01 | Admin Kategori | Daftar kategori | `/api/v1/admin/categories` | GET | Bearer Admin | 200 | [Isi setelah tes] | [Isi setelah tes] | data, links, meta |
| C1-02 | Admin Kategori | Buat kategori valid | `/api/v1/admin/categories` | POST | name, slug unik, is_active | 201 | [Isi setelah tes] | [Isi setelah tes] | Simpan category_id |
| C1-03 | Admin Kategori | Buat kategori tanpa field wajib/slug duplikat | `/api/v1/admin/categories` | POST | `{}` / slug duplikat | 422 | [Isi setelah tes] | [Isi setelah tes] | errors name/slug |
| C1-04 | Admin Kategori | Detail kategori yang ada | `/api/v1/admin/categories/{{category_id}}` | GET | Bearer Admin | 200 | [Isi setelah tes] | [Isi setelah tes] | data category |
| C1-05 | Admin Kategori | Detail kategori tidak ada | `/api/v1/admin/categories/999999` | GET | Bearer Admin | 404 | [Isi setelah tes] | [Isi setelah tes] | JSON 404 |
| C1-06 | Admin Kategori | Update parsial kategori | `/api/v1/admin/categories/{{category_id}}` | PATCH | `{"name":"... Updated"}` | 200 | [Isi setelah tes] | [Isi setelah tes] | data category terbaru |
| C1-07 | Admin Kategori | Parent diri sendiri / slug duplikat | `/api/v1/admin/categories/{{category_id}}` | PATCH | parent_id sama atau slug terpakai | 422 | [Isi setelah tes] | [Isi setelah tes] | errors validasi |
| C1-08 | Admin Kategori | Hapus kategori tanpa produk | `/api/v1/admin/categories/{{category_delete_id}}` | DELETE | Bearer Admin | 204 | [Isi setelah tes] | [Isi setelah tes] | Tanpa response body |
| C1-09 | Admin Kategori | Hapus kategori yang punya produk | `/api/v1/admin/categories/{{category_id}}` | DELETE | Bearer Admin | 409 | [Isi setelah tes] | [Isi setelah tes] | Konflik referensi |
| C2-01 | Admin Produk | Daftar produk | `/api/v1/admin/products` | GET | Bearer Admin | 200 | [Isi setelah tes] | [Isi setelah tes] | data, links, meta |
| C2-02 | Admin Produk | Buat produk valid | `/api/v1/admin/products` | POST | category_id, sku/name/slug, harga, stok, unit | 201 | [Isi setelah tes] | [Isi setelah tes] | Simpan product_id |
| C2-03 | Admin Produk | Kategori kosong/tak ada, nilai negatif, harga promo > normal, duplikat | `/api/v1/admin/products` | POST | Payload invalid | 422 | [Isi setelah tes] | [Isi setelah tes] | errors validasi |
| C2-04 | Admin Produk | Detail produk yang ada | `/api/v1/admin/products/{{product_id}}` | GET | Bearer Admin | 200 | [Isi setelah tes] | [Isi setelah tes] | data product |
| C2-05 | Admin Produk | Detail produk tidak ada | `/api/v1/admin/products/999999` | GET | Bearer Admin | 404 | [Isi setelah tes] | [Isi setelah tes] | JSON 404 |
| C2-06 | Admin Produk | Update stok parsial | `/api/v1/admin/products/{{product_id}}` | PATCH | `{"stock":11}` | 200 | [Isi setelah tes] | [Isi setelah tes] | data terbaru |
| C2-07 | Admin Produk | Update stok negatif / promo melebihi harga normal | `/api/v1/admin/products/{{product_id}}` | PATCH | Payload invalid | 422 | [Isi setelah tes] | [Isi setelah tes] | errors validasi |
| C2-08 | Admin Produk | Hapus produk tanpa riwayat order | `/api/v1/admin/products/{{product_delete_id}}` | DELETE | Bearer Admin | 204 | [Isi setelah tes] | [Isi setelah tes] | Tanpa response body |
| C2-09 | Admin Produk | Hapus produk di riwayat pesanan | `/api/v1/admin/products/{{product_id}}` | DELETE | Bearer Admin | 409 | [Isi setelah tes] | [Isi setelah tes] | Konflik order_items |
| C3-01 | Admin Voucher | Daftar voucher | `/api/v1/admin/vouchers` | GET | Bearer Admin | 200 | [Isi setelah tes] | [Isi setelah tes] | data, links, meta |
| C3-02 | Admin Voucher | Buat voucher valid | `/api/v1/admin/vouchers` | POST | code, title, type/value, min purchase, quota, dates | 201 | [Isi setelah tes] | [Isi setelah tes] | Simpan voucher_id |
| C3-03 | Admin Voucher | Field wajib kosong, percent >100, tanggal invalid, code duplikat | `/api/v1/admin/vouchers` | POST | Payload invalid | 422 | [Isi setelah tes] | [Isi setelah tes] | errors validasi |
| C3-04 | Admin Voucher | Detail voucher yang ada | `/api/v1/admin/vouchers/{{voucher_id}}` | GET | Bearer Admin | 200 | [Isi setelah tes] | [Isi setelah tes] | data voucher |
| C3-05 | Admin Voucher | Detail voucher tidak ada | `/api/v1/admin/vouchers/999999` | GET | Bearer Admin | 404 | [Isi setelah tes] | [Isi setelah tes] | JSON 404 |
| C3-06 | Admin Voucher | Update judul parsial | `/api/v1/admin/vouchers/{{voucher_id}}` | PATCH | `{"title":"QA Voucher Updated"}` | 200 | [Isi setelah tes] | [Isi setelah tes] | data terbaru |
| C3-07 | Admin Voucher | Tanggal akhir sebelum mulai / percent >100 | `/api/v1/admin/vouchers/{{voucher_id}}` | PATCH | Payload invalid | 422 | [Isi setelah tes] | [Isi setelah tes] | errors validasi |
| C3-08 | Admin Voucher | Hapus voucher belum direferensikan | `/api/v1/admin/vouchers/{{voucher_delete_id}}` | DELETE | Bearer Admin | 204 | [Isi setelah tes] | [Isi setelah tes] | Tanpa response body |
| C3-09 | Admin Voucher | Hapus voucher diklaim/digunakan | `/api/v1/admin/vouchers/{{voucher_id}}` | DELETE | Bearer Admin | 409 | [Isi setelah tes] | [Isi setelah tes] | Konflik klaim/order |
| D-01 | Akun User | Simpan alamat valid | `/api/v1/account/address` | PUT | recipient_name, phone, full_address, postal_code | 200 | [Isi setelah tes] | [Isi setelah tes] | data alamat |
| D-01b | Akun User | Field wajib kosong/terlalu panjang | `/api/v1/account/address` | PUT | `{}` / full_address >1000 | 422 | [Isi setelah tes] | [Isi setelah tes] | errors validasi |
| D-01c | Akun User | Simpan alamat tanpa login | `/api/v1/account/address` | PUT | Tanpa sesi | 401 | [Isi setelah tes] | [Isi setelah tes] | Unauthenticated |
| D-02 | Loyalty | Lihat poin, tier, voucher, ledger | `/api/v1/loyalty` | GET | Sesi user | 200 | [Isi setelah tes] | [Isi setelah tes] | data loyalty |
| D-02b | Loyalty | Lihat loyalty tanpa login | `/api/v1/loyalty` | GET | Tanpa sesi | 401 | [Isi setelah tes] | [Isi setelah tes] | Unauthenticated |
| D-03 | Voucher User | Klaim voucher aktif biaya 0 | `/api/v1/vouchers/{{voucher_id}}/claim` | POST | Tanpa body; sesi + CSRF | 201 | [Isi setelah tes] | [Isi setelah tes] | Simpan user_voucher_id |
| D-03b | Voucher User | Klaim duplikat/tidak eligible/poin kurang | `/api/v1/vouchers/{{voucher_id}}/claim` | POST | Tanpa body; sesi + CSRF | 422 | [Isi setelah tes] | [Isi setelah tes] | errors.voucher |
| D-03c | Voucher User | Klaim voucher yang tidak ada | `/api/v1/vouchers/999999/claim` | POST | Tanpa body; sesi + CSRF | 404 | [Isi setelah tes] | [Isi setelah tes] | Model tidak ditemukan |
| D-03d | Voucher User | Klaim tanpa login | `/api/v1/vouchers/{{voucher_id}}/claim` | POST | Tanpa sesi | 401 | [Isi setelah tes] | [Isi setelah tes] | Unauthenticated |
| D-04 | Cart | Baca cart | `/api/v1/cart` | GET | Sesi user | 200 | [Isi setelah tes] | [Isi setelah tes] | items dan subtotal |
| D-04b | Cart | Tambah produk tersedia | `/api/v1/cart/update` | POST | `{"product_id":{{product_id}},"delta":1}` | 200 | [Isi setelah tes] | [Isi setelah tes] | success true |
| D-04c | Cart | Delta invalid / product tidak ada | `/api/v1/cart/update` | POST | delta 0 atau ID invalid | 422 | [Isi setelah tes] | [Isi setelah tes] | errors validasi |
| D-04d | Cart | Quantity lebih dari stok / produk nonaktif | `/api/v1/cart/update` | POST | product_id valid, delta 1 | 200 | [Isi setelah tes] | [Isi setelah tes] | success false |
| D-04e | Cart | Hapus item cart | `/api/v1/cart/items` | DELETE | `{"product_id":{{product_id}}}` | 200 | [Isi setelah tes] | [Isi setelah tes] | success true |
| D-04f | Cart | Hapus item saat cart tidak ada | `/api/v1/cart/items` | DELETE | product_id valid | 404 | [Isi setelah tes] | [Isi setelah tes] | Keranjang tidak ditemukan |
| D-05 | Checkout | Checkout pickup dengan cart berisi produk | `/api/v1/checkout` | POST | `{"fulfillment_method":"pickup"}` | 201 | [Isi setelah tes] | [Isi setelah tes] | pending_payment, payment pending |
| D-05b | Checkout | Checkout cart kosong | `/api/v1/checkout` | POST | fulfillment_method pickup | 422 | [Isi setelah tes] | [Isi setelah tes] | errors.checkout |
| D-05c | Checkout | Fulfillment invalid / delivery tanpa alamat | `/api/v1/checkout` | POST | `{}` / delivery tanpa alamat | 422 | [Isi setelah tes] | [Isi setelah tes] | errors validation/checkout |
| D-05d | Checkout | Checkout memakai voucher milik sendiri | `/api/v1/checkout` | POST | pickup + user_voucher_id valid | 201 | [Isi setelah tes] | [Isi setelah tes] | Voucher tercatat pada order |
| D-05e | Checkout | Voucher tidak tersedia di wallet | `/api/v1/checkout` | POST | user_voucher_id tidak dimiliki/tidak available | 422 | [Isi setelah tes] | [Isi setelah tes] | errors.voucher |
| D-06 | Pesanan User | Daftar order milik user | `/api/v1/orders` | GET | Sesi user | 200 | [Isi setelah tes] | [Isi setelah tes] | data order sendiri |
| D-06b | Pesanan User | Daftar order tanpa login | `/api/v1/orders` | GET | Tanpa sesi | 401 | [Isi setelah tes] | [Isi setelah tes] | Unauthenticated |
| D-07 | Pembayaran Admin | Konfirmasi pembayaran tunai | Panel `/admin/orders` (bukan API) | UI | Aksi Konfirmasi Pembayaran pada order pending | Selesai di UI | [Isi setelah tes] | [Isi setelah tes] | Settlement; pickup ready_for_pickup |
| D-08 | Struk User | Unduh struk order paid milik user | `/api/v1/orders/{{order_id}}/receipt` | GET | Cookie pemilik; Accept application/pdf | 200 | [Isi setelah tes] | [Isi setelah tes] | application/pdf |
| D-08b | Struk User | Order belum dibayar / bukan milik user | `/api/v1/orders/{{order_id}}/receipt` | GET | Sesi user selain pemilik / pending | 404 | [Isi setelah tes] | [Isi setelah tes] | Not found |
| D-09 | Loyalty | Verifikasi G-Poin setelah settlement | `/api/v1/loyalty` | GET | Sesi pelanggan sesudah konfirmasi Admin | 200 | [Isi setelah tes] | [Isi setelah tes] | saldo, ledger, tier terbaru |
| E-01 | Logout Admin | Cabut token Admin | `/api/v1/admin/logout` | POST | Bearer token_admin + CSRF bila stateful | 200 | [Isi setelah tes] | [Isi setelah tes] | Hapus token_admin dari Environment |
| E-01b | Hak Akses Admin | Gunakan token setelah logout | `/api/v1/admin/categories` | GET | Bearer token lama | 401 | [Isi setelah tes] | [Isi setelah tes] | Token dicabut |
| E-02 | Routing | Method tidak diizinkan | `/api/v1/categories` | POST | Body bebas | 405 | [Isi setelah tes] | [Isi setelah tes] | JSON method not allowed |
| E-03 | Routing | URL tidak ditemukan | `/api/v1/no-such-endpoint` | GET | Tanpa body | 404 | [Isi setelah tes] | [Isi setelah tes] | JSON not found |
| E-04 | Rate Limit | Lewati batas login 5/menit (jalankan terakhir) | `/api/v1/admin/login` | POST | Request berulang hingga limit | 429 | [Isi setelah tes] | [Isi setelah tes] | Catat pesan/throttle dan waktu tunggu |

## 7. Checklist sebelum menyatakan PASS

- [ ] Environment aktif benar dan semua request mengarah ke backend lokal yang dimaksud.
- [ ] Cookie pelanggan dan Bearer Admin tidak tertukar; `token_user` tetap kosong.
- [ ] Header `Accept: application/json`, `Content-Type: application/json`, Origin, dan XSRF sesuai jenis request.
- [ ] ID hasil create disimpan otomatis dan request berikutnya memakai ID tersebut.
- [ ] Screenshot tidak membocorkan password, cookie, atau token penuh.
- [ ] Status aktual dicatat, termasuk response business failure cart `200 success:false`.
- [ ] Konfirmasi pembayaran dibuktikan di panel Admin; receipt PDF dan G-Poin diverifikasi lagi lewat API user.
- [ ] Hasil pengujian ditulis sebagai hasil yang benar-benar diamati, bukan menyalin Expected Status sebagai Actual Status.
