# ArkanaProperty Backend

Backend REST API dan **admin panel** untuk **ArkanaProperty** — sistem Property Marketing & CRM untuk perusahaan developer (PT). Dibangun dengan **Laravel 13**, **PHP 8.3+**, **Filament 5** (admin panel), autentikasi **Laravel Sanctum**, dan database **PostgreSQL** (Supabase).

---

## 1. Requirements

- PHP **8.3 atau lebih baru** (`composer.json` mengunci platform ke PHP 8.3 agar `composer install` jalan di 8.3 maupun 8.4)
- Ekstensi PHP wajib:
  - `pdo_pgsql` dan `pgsql` (driver PostgreSQL)
  - `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `curl`, `fileinfo`
- [Composer](https://getcomposer.org/) 2.x
- Akses ke database PostgreSQL (project ini menggunakan Supabase, kredensial sudah ada di `.env`)

---

## 2. Clone & Install Dependencies

```bash
git clone <repo-url> ArkanaProperty-backend
cd ArkanaProperty-backend
composer install
```

> Jika muncul error terkait *security advisory* saat `composer install`, jalankan:
> ```bash
> composer config audit.abandoned report
> composer install --no-audit
> ```

---

## 3. Konfigurasi Environment (`.env`)

Salin file contoh lalu sesuaikan:

```bash
# Linux / macOS
cp .env.example .env

# Windows (Command Prompt)
copy .env.example .env

# Windows (PowerShell)
Copy-Item .env.example .env
```

Generate application key:

```bash
php artisan key:generate
```

Atur koneksi database PostgreSQL (Supabase) di `.env`:

```env
APP_NAME=ArkanaProperty
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=aws-1-ap-southeast-1.pooler.supabase.com
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.xxxxxxxxxxxxxxxxxx
DB_PASSWORD=your_supabase_password
```

> Ganti `DB_USERNAME` dan `DB_PASSWORD` sesuai kredensial Supabase project Anda. Jangan commit `.env` ke repository.

---

## 4. Mengaktifkan Ekstensi PHP `pdo_pgsql` / `pgsql`

Aplikasi ini **tidak akan jalan tanpa driver PostgreSQL**. Cek dulu apakah sudah aktif:

```bash
php -m | grep -i pgsql
```

Jika kosong (tidak muncul `pdo_pgsql` dan `pgsql`), aktifkan sesuai OS:

### Linux (Ubuntu/Debian)

```bash
sudo apt update
sudo apt install php-pgsql
```

### Linux (Arch / Manjaro)

```bash
sudo pacman -S php-pgsql
```

Jika ekstensi sudah terpasang tapi belum aktif di `php.ini` (cek lokasi dengan `php --ini`), tambahkan baris berikut ke `php.ini`:

```ini
extension=pdo_pgsql
extension=pgsql
```

Atau jalankan command Artisan dengan flag `-d` tanpa mengubah `php.ini`:

```bash
php -d extension=pdo_pgsql.so -d extension=pgsql.so artisan migrate
```

### Windows (XAMPP / WAMP / php.ini manual)

1. Buka file `php.ini` (untuk XAMPP biasanya di `C:\xampp\php\php.ini`).
2. Pastikan baris berikut **tidak diawali tanda `;`** (uncomment):
   ```ini
   extension=pdo_pgsql
   extension=pgsql
   ```
3. Simpan file, lalu restart Apache/PHP service (jika menggunakan XAMPP, restart dari Control Panel).
4. Verifikasi:
   ```cmd
   php -m | findstr pgsql
   ```

---

## 5. Migrasi Database & Seeder

Jalankan migrasi untuk membuat semua tabel (`tb_perumahan`, `tb_akun`, `tb_tipe_rumah`, `tb_blok`, `tb_kavling`, `tb_rumah`, `tb_leads`, `tb_kalender`, `tb_report_marketing`, dll):

```bash
php artisan migrate
```

Jalankan seeder untuk membuat akun admin default dan data demo (perumahan, tipe rumah, blok, kavling, rumah, marketing, leads, agenda, report — sama dengan konten frontend):

```bash
php artisan db:seed
```

Akun yang dibuat seeder:

| Username        | Password   | Role      |
|-----------------|------------|-----------|
| `admin`         | `password` | admin     |
| `manajemen`     | `password` | management (pimpinan, hanya monitoring) |
| `dimas`         | `password` | marketing |
| `santi`         | `password` | marketing |
| `081234567890`  | `password` | leads (Ahmad Rizky) |
| `089876543210`  | `password` | leads (Siti Aminah) |
| `087711223344`  | `password` | leads (Rudi Hartono, status batal) |

> Seeder aman dijalankan ulang. Untuk produksi, jalankan hanya `php artisan db:seed --class=AdminSeeder` lalu ganti password admin.

> **Catatan:** Jika ekstensi `pdo_pgsql` belum aktif secara global, tambahkan flag `-d` di setiap command Artisan, contoh:
> ```bash
> php -d extension=pdo_pgsql.so -d extension=pgsql.so artisan migrate --seed
> ```

---

## 6. Storage & File Upload

- **Bukti transfer** (tanda jadi/booking fee, diunggah marketing yang ditugaskan lewat `POST /api/marketing/leads/{id}/bukti-transfer`; form publik tidak meminta dokumen) disimpan **privat** di disk `local` (`storage/app/private/bukti-transfer`) dan hanya bisa diunduh admin/management lewat `GET /api/admin/leads/{id}/bukti-transfer`, `GET /api/management/leads/{id}/bukti-transfer`, atau admin panel.
- **Gambar perumahan / tipe rumah** disimpan di disk `public`. Buat symbolic link agar bisa diakses publik:

```bash
php artisan storage:link
```

Pastikan `APP_URL` di `.env` sesuai alamat backend (mis. `http://127.0.0.1:8000`) karena dipakai untuk membentuk `gambar_url`.

> Di Windows, command ini juga berfungsi (membuat symlink). Jika gagal karena permission, jalankan terminal/Command Prompt **sebagai Administrator**.

---

## 7. Menjalankan Server

### Linux / macOS

```bash
php artisan serve
```

Jika driver PostgreSQL belum aktif di `php.ini`:

```bash
php -d extension=pdo_pgsql.so -d extension=pgsql.so -S 127.0.0.1:8000 -t public public/index.php
```

### Windows

```cmd
php artisan serve
```

Aplikasi akan berjalan di `http://127.0.0.1:8000`.

---

## 8. Admin Panel (Filament)

Admin panel tersedia di `http://127.0.0.1:8000/admin` dan memakai data yang sama dengan API.

- Login memakai **username** dari `tb_akun` (guard `admin`); hanya akun `role = admin` yang bisa masuk. Akun marketing/management/leads memakai aplikasi frontend.
- **Dashboard**: statistik leads & unit, tabel leads terbaru.
- **Properti → Perumahan**: CRUD perumahan + gambar, tipe rumah dikelola di dalam halaman edit perumahan. Kolom jumlah unit tersedia/booking/terjual.
- **Properti → Kavling & Rumah**: tambah rumah pada kavling (blok dan kavling dibuat otomatis; satu kavling boleh berisi beberapa rumah), setiap rumah mendapat **kode rumah unik** (mis. `ARM-A01-1`). Ubah status langsung dari tabel, filter per perumahan/blok/status. Status `Tersedia` otomatis melepas pembeli.
- **Penjualan → Leads**: **Tambah lead manual** (admin memilih perumahan/tipe rumah, marketing opsional), aksi **Tugaskan** (pilih marketing yang mengumpulkan bukti transfer), aksi **Validasi** (pilih marketing → akun portal dibuat dengan username = nomor HP, password tampil sekali di notifikasi), **Tolak**, **Unduh Bukti Transfer** (diunggah oleh marketing, bukan admin). Kolom & filter status progres (progres/closing/batal) yang diperbarui marketing.
- **Marketing → Akun Marketing / Report Marketing / Agenda**: kelola akun marketing; report dan agenda read-only (diisi marketing dari frontend).

Aset Filament (`public/css|js|fonts/filament`) di-generate otomatis oleh `composer install` (`php artisan filament:upgrade`), tidak di-commit.

---

## 9. Dokumentasi API

Kontrak lengkap (request, response, enum) ada di [`docs/arkanaproperty-api.yaml`](docs/arkanaproperty-api.yaml) (OpenAPI 3). Semua response memakai format:

```json
{
  "success": true,
  "data": { },
  "message": "Success"
}
```

Konvensi: field snake_case berbahasa Indonesia, uang dikirim sebagai integer rupiah, enum dikirim sebagai value + `*_label`, error validasi 422 dengan `message: "Validation failed"` dan `data` berisi error per field.

### Auth

| Method | Endpoint            | Akses  | Deskripsi |
|--------|---------------------|--------|-----------|
| POST   | `/api/auth/login`   | Public | Login (admin/marketing/management/leads), return Sanctum token. Leads login dengan username = nomor HP |
| GET    | `/api/auth/me`      | Auth   | Akun yang sedang login |
| POST   | `/api/auth/logout`  | Auth   | Revoke token aktif |

### Tamu / Public

| Method | Endpoint                     | Deskripsi |
|--------|-------------------------------|-----------|
| GET    | `/api/public/filters`         | Opsi filter katalog (lokasi, jenis rumah, rentang harga) |
| GET    | `/api/public/perumahan`       | Katalog. Query: `lokasi`, `jenis_rumah`, `min_budget`, `max_budget`, `max_cicilan` |
| GET    | `/api/public/perumahan/{id}`  | Detail perumahan + tipe rumah + rumah + jumlah unit |
| GET    | `/api/public/tipe-rumah/{id}` | Detail tipe rumah (halaman detail properti) |
| POST   | `/api/public/leads`           | Form ketertarikan (`id_tipe`/`id_perumahan`, `nama_calon`, `no_telp`, `pesan`) |

### Admin (`auth:sanctum`, `role:admin`)

| Method | Endpoint                          | Deskripsi |
|--------|-------------------------------------|-----------|
| GET    | `/api/admin/dashboard`              | Statistik leads & unit, leads/report terbaru |
| GET    | `/api/admin/perumahan`              | List perumahan + tipe rumah + jumlah unit per status |
| POST   | `/api/admin/perumahan`              | Tambah perumahan + tipe rumah |
| GET    | `/api/admin/perumahan/{id}`         | Detail perumahan |
| PUT    | `/api/admin/perumahan/{id}`         | Edit perumahan (upload gambar: `POST` multipart + `_method=PUT`) |
| DELETE | `/api/admin/perumahan/{id}`         | Hapus perumahan; ditolak bila ada lead atau unit booking/terjual |
| GET    | `/api/admin/rumah`                  | List rumah. Query: `id_perumahan`, `id_tipe`, `blok`, `status`, `search` (kode rumah/kavling/pembeli) |
| POST   | `/api/admin/perumahan/{id}/tipe-rumah` | Tambah tipe rumah pada perumahan (satu perumahan boleh banyak tipe) |
| PUT    | `/api/admin/tipe-rumah/{id}`        | Ubah tipe rumah (gambar: `POST` multipart + `_method=PUT`) |
| DELETE | `/api/admin/tipe-rumah/{id}`        | Hapus tipe beserta rumah tersedia; ditolak bila ada rumah booking/terjual |
| GET    | `/api/admin/perumahan/{id}/blok`    | Daftar blok + jumlah rumah |
| POST   | `/api/admin/perumahan/{id}/blok`    | Buat blok (`nama`), boleh kosong; satu blok bisa berisi banyak rumah |
| DELETE | `/api/admin/blok/{id}`              | Hapus blok kosong (ditolak bila masih berisi rumah) |
| POST   | `/api/admin/tipe-rumah/{idTipe}/rumah` | Tambah rumah pada kavling (`blok`, `nomor_kavling`, `status`, `jumlah_rumah`); tiap rumah mendapat `kode_rumah` unik |
| PUT    | `/api/admin/rumah/{id}`             | Update status (`tersedia`/`booking`/`terjual`) dan pembeli (`id_leads`) |
| GET    | `/api/admin/leads`                  | List leads. Query: `status`, `status_progres`, `sumber`, `id_marketing`, `search` |
| POST   | `/api/admin/leads`                  | Tambah lead manual (`id_tipe`, `nama_calon`, `no_telp`, `pesan`, `id_marketing` opsional); `sumber = admin` |
| GET    | `/api/admin/leads/{id}`             | Detail lead |
| POST   | `/api/admin/leads/{id}/assign`      | Tugaskan lead pending ke marketing (`id_marketing`) |
| POST   | `/api/admin/leads/{id}/validate`    | Validasi (bukti transfer wajib ada; `id_marketing` opsional jika lead sudah ditugaskan) atau tolak lead. Validasi membuat/memakai akun leads dengan username = nomor HP dan mengembalikan password sekali |
| GET    | `/api/admin/leads/{id}/bukti-transfer` | Unduh bukti transfer |
| GET    | `/api/admin/reports`                | Rekap report marketing. Query: `id_marketing`, `from`, `to` |
| GET    | `/api/admin/marketing`              | List akun marketing |
| POST   | `/api/admin/marketing`              | Buat akun marketing |
| GET    | `/api/admin/management`             | List akun management (pimpinan) |
| POST   | `/api/admin/management`             | Buat akun management |

### Management (`auth:sanctum`, `role:management`) — hanya baca

| Method | Endpoint                                 | Deskripsi |
|--------|-------------------------------------------|-----------|
| GET    | `/api/management/dashboard`               | Ringkasan leads (progres/closing/batal), unit, performa tiap marketing, track record 6 bulan, agenda hari ini, report terbaru. Query: `from`, `to` |
| GET    | `/api/management/leads`                   | Semua leads (filter sama dengan admin) |
| GET    | `/api/management/leads/{id}`              | Detail lead |
| GET    | `/api/management/leads/{id}/bukti-transfer` | Lihat bukti transfer |
| GET    | `/api/management/perumahan`               | Perumahan + tipe rumah |
| GET    | `/api/management/rumah`                   | Rumah beserta status & pembeli |
| GET    | `/api/management/marketing`               | Akun marketing |
| GET    | `/api/management/reports`                 | Report harian semua marketing |
| GET    | `/api/management/calendar`                | Agenda semua marketing. Query: `from`, `to`, `id_marketing` |

### Marketing (`auth:sanctum`, `role:marketing`)

| Method | Endpoint                      | Deskripsi |
|--------|--------------------------------|-----------|
| GET    | `/api/marketing/dashboard`     | Performa: ringkasan leads/closing/batal, track record, daftar leads, agenda hari ini & mendatang. Query: `from`, `to`, `status_progres`, `tanggal` |
| GET    | `/api/marketing/leads`         | Leads yang ditugaskan admin (termasuk pending yang menunggu bukti transfer), beserta timeline. Query: `status_progres` |
| POST   | `/api/marketing/leads/{id}/bukti-transfer` | Upload/ganti bukti transfer lead yang ditugaskan (multipart `file_bukti_transfer`) |
| PATCH  | `/api/marketing/leads/{id}/status` | Ubah status progres (`progres`/`closing`/`batal` + `keterangan_status`); batal melepas rumah yang masih booking |
| PUT    | `/api/marketing/leads/{id}/timeline` | Tandai tahap timeline portal selesai/belum (`tahapan[]`: `tahap`, `selesai`, `tanggal`, `catatan`) |
| GET    | `/api/marketing/leads/{id}`    | Detail lead yang ditugaskan |
| PATCH  | `/api/marketing/leads/{id}`    | Update `prioritas` & `catatan` |
| GET    | `/api/marketing/calendar`      | Agenda milik sendiri. Query: `from`, `to` |
| POST   | `/api/marketing/calendar`      | Buat agenda (`id_lead`, `judul`, `jenis`, `tanggal_kegiatan`, `lokasi`, `deskripsi_agenda`) |
| GET    | `/api/marketing/reports`       | Riwayat report milik sendiri |
| POST   | `/api/marketing/reports`       | Submit report (`tanggal_report`, `id_lead`, `jenis_aktivitas`, `deskripsi_progres`) |

### Leads / Portal Konsumen (`auth:sanctum`, `role:leads`)

| Method | Endpoint                       | Deskripsi |
|--------|----------------------------------|-----------|
| GET    | `/api/leads/profile`             | Akun, lead (termasuk status progres), unit, marketing & timeline pembelian yang diatur marketing |
| GET    | `/api/leads/calendar`            | Agenda mendatang (`?semua=1` untuk semua) |
| GET    | `/api/leads/marketing-contact`   | Kontak marketing (nama, no. WA, link wa.me) |

---

## 10. Testing Cepat dengan cURL

Login sebagai admin:

```bash
curl -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"password"}'
```

Gunakan token dari response untuk mengakses endpoint yang membutuhkan autentikasi:

```bash
curl http://127.0.0.1:8000/api/admin/perumahan \
  -H "Authorization: Bearer <token>"
```

---

## 11. Troubleshooting

| Masalah | Solusi |
|---------|--------|
| `could not find driver (Connection: pgsql)` | Ekstensi `pdo_pgsql` belum aktif. Lihat bagian [4](#4-mengaktifkan-ekstensi-php-pdo_pgsql--pgsql). |
| `SQLSTATE[08006] could not connect to server` | Cek kembali `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` di `.env`, serta koneksi internet. |
| Response HTML 404/500 padahal endpoint API | Pastikan `routes/api.php` ter-load (cek `php artisan route:list`) dan request mengarah ke `/api/...`. |
| `Route [login] not defined` saat akses tanpa token | Sudah ditangani via custom exception handler di `bootstrap/app.php`, akan otomatis return JSON `401 Unauthenticated`. |
| Gambar perumahan tidak tampil | Jalankan `php artisan storage:link` dan pastikan `APP_URL` benar. Bukti transfer memang tidak bisa diakses via URL publik; unduh lewat `GET /api/admin/leads/{id}/bukti-transfer`. |
