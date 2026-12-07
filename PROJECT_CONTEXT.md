# PROJECT CONTEXT: SIM BAZNAS KOTA KEDIRI

Dokumen ini adalah **sumber kebenaran teknis** untuk kondisi sistem **SIM BAZNAS Kota Kediri** per **7 November 2026**. Dokumen ini ditujukan untuk pengembang, model AI, dan kolaborator yang melanjutkan pekerjaan tanpa harus menebak kondisi kode.

> **Urutan dokumen yang berlaku**
> 1. `PROJECT_CONTEXT.md` (dokumen ini) — kondisi sistem saat ini.
> 2. `README.md` — cara menjalankan proyek.
> 3. `PERENCANAAN_SISTEM_DAN_TIMELINE.md` — dokumen perencanaan/use case **historis**. Status modul dan asumsi integrasi di dalamnya sudah tidak berlaku; jangan memakai status di dokumen itu sebagai kondisi terkini.

---

## 1. Ringkasan Proyek & Status

SIM BAZNAS Kota Kediri menangani siklus ZIS-DSKL: pendaftaran publik Muzaki/Mustahik, pengajuan bantuan, pencatatan kas masuk dan kas keluar, verifikasi berjenjang, asesmen Mustahik, pencetakan SPJ/kuitansi PDF, laporan keuangan, CMS landing page, portal Muzaki UPZ, pembayaran Midtrans, dan notifikasi WhatsApp.

### 1.1 Status eksekutif per 7 November 2026

| Area | Status | Catatan |
|---|---|---|
| Landing page & CMS | Selesai | Konten tersimpan di `landing_page_settings`; kalkulator zakat di `/muzaki`. |
| Pendaftaran mandiri Muzaki/Mustahik | Selesai | Form publik, kode tracking `REG-...`, verifikasi admin, konversi ke master. |
| Permohonan bantuan Mustahik | Selesai | Rute publik sudah aktif; cek NIK dibatasi rate limit dan hanya mengembalikan nama. |
| Master Muzaki | Selesai | CRUD, import XLSX/CSV, export XLSX/CSV/PDF, generator NPWZ. |
| Master Mustahik | Selesai + hardening | NRM, NIK unik, metadata asesor, tab kategori, export mengikuti filter. |
| Kas masuk manual & batch UPZ | Selesai | Verifikasi dengan pessimistic locking; batch XLSX dan checklist admin. |
| Midtrans | **Sandbox aktif di portal UPZ** | Webhook, rekonsiliasi, refund/chargeback, dan WA pasca-pembayaran sudah ada. Form publik `bayar-zis` belum memakai Snap (lihat celah). |
| WhatsApp | **Aktif (Fonnte)** | `WaNotificationService` memanggil Fonnte API (`https://api.fonnte.com/send`) secara langsung. Pastikan device terhubung di dashboard Fonnte dan kuota mencukupi. |
| Kas keluar & PDF | Selesai | Cek saldo, verifikasi, SPJ, kuitansi ber-QR. Closing baru backend/API. |
| Laporan | Selesai | Rekap kas, grafik, top donatur, export CSV; butuh MySQL/MariaDB untuk `DATE_FORMAT()`. |
| RBAC | Selesai | `muzaki_upz` tidak lagi mendapat permission staff; policy memakai `PermissionEnum`. |
| Deployment produksi | Belum | Masih lokal Laragon. Midtrans produksi masih business review; server Diskominfo belum disiapkan. |
| Pengujian otomatis | Lulus | **55 test, 139 assertion**; `view:cache` dan `npm run build` lulus. |

### 1.2 Celah dan risiko yang harus diketahui

1. **Midtrans publik belum terpasang.** `Public\BayarZisController@store` menerima `metode=midtrans`, tetapi langsung menyimpan donasi sebagai `approved` tanpa membuat transaksi Snap. Integrasi Snap yang benar saat ini hanya ada di `/muzaki-upz/bayar`.
2. **Midtrans produksi belum boleh dipakai.** Akun produksi masih business review. Kunci produksi yang pernah terekspos harus dirotasi sebelum go-live. Jangan memakai saldo atau transaksi produksi untuk demo.
3. **Kuota dan koneksi device Fonnte perlu dipantau.** Implementasi kode aktif, tetapi pengiriman nyata akan gagal bila device disconnect atau kuota habis. Trigger WA juga belum seragam untuk semua kanal (detail di §5.5).
4. **Data HP Muzaki sangat sedikit.** Di database lokal hanya 1 dari 522 Muzaki memiliki `no_hp`, sehingga WA baru efektif setelah profil dilengkapi atau data HP diimpor.
5. **NIK unik dan soft delete.** NIK Mustahik yang sudah soft-deleted tetap menempati unique index; belum ada UI restore. Di produksi, cek duplikat NIK sebelum migrasi.
6. **Closing kas belum punya UI.** Method `KasKeluarController@closing` sudah ada, tetapi belum ada halaman/modal berita acara.
7. **URL tunnel berubah.** Midtrans notification URL harus diperbarui setiap kali tunnel restart. `npm run demo` memakai ngrok; Cloudflare quick tunnel menghasilkan URL baru setiap restart.
8. **Dashboard memuat seluruh transaksi** untuk daftar mutasi terbaru; belum dipaginasi dan bisa membebani data besar.
9. **`APP_LOCALE` masih `en`.** Tanggal tertentu diterjemahkan manual dengan `locale('id')`. Jangan mengandalkan locale global untuk format Indonesia.
10. **Belum ada Git.** Backup perubahan harus dibuat manual sebelum edit besar.

---

## 2. Tech Stack

| Komponen | Teknologi / Versi | Catatan |
|---|---|---|
| Framework | Laravel `13.45.0` | Composer mensyaratkan `laravel/framework ^13.8`; arsitektur Controller-Service-Repository-Policy. |
| Bahasa | PHP `^8.3` | Lokal memakai PHP 8.5.13 Laragon. |
| Database | MySQL/MariaDB | `.env` lokal: `DB_CONNECTION=mysql`; beberapa fitur laporan memakai `DATE_FORMAT()` sehingga SQLite tidak cocok untuk produksi. |
| Auth | Laravel Breeze `^2.4` | Login amil, reset password, verifikasi email; portal UPZ punya autentikasi terpisah. |
| RBAC | Custom | Role `superadmin`, `admin`, `staff`, `muzaki_upz`; permission granular di `PermissionEnum` dan kolom JSON `users.permissions`. |
| Frontend | Vite `8`, Tailwind `3.1`, Alpine.js `3.4`, Tabler Icons, SweetAlert2 | Ada kombinasi plugin Tailwind v4 (`@tailwindcss/vite`) dengan paket Tailwind v3; jangan mengubah konfigurasi tanpa build ulang. |
| PDF | `barryvdh/laravel-dompdf ^3.1` | SPJ dan kuitansi kas keluar. |
| Export/import | Native PHP | `MuzakiExportWriter`, `CsvImportService`, `MuzakiImportService`, `KasMasukImportService`, `KasMasukTemplateWriter`; tanpa Maatwebsite Excel. |
| Payment gateway | `midtrans/midtrans-php ^2.6` | Snap untuk portal UPZ; sandbox secara default. |
| WhatsApp | Fonnte API | `WaNotificationService` memanggil `https://api.fonnte.com/send` langsung via `Http` client. |
| Queue | Database | Worker wajib berjalan untuk WA. |
| Scheduler | Laravel schedule | `wa:birthday-wishes` harian 08:00; `midtrans:reconcile` tiap 5 menit. |
| Timezone | `Asia/Jakarta` | `config/app.php` default; timestamp lama dari masa UTC bisa tampil 7 jam lebih awal. |

### 2.1 Konfigurasi integrasi (nama variabel saja, tanpa nilai rahasia)

Midtrans:

- `MIDTRANS_MERCHANT_ID`
- `MIDTRANS_CLIENT_KEY`
- `MIDTRANS_SERVER_KEY`
- `MIDTRANS_IS_PRODUCTION` (lokal: `false`)
- `MIDTRANS_EXPIRY_MINUTES` (default 15)

WhatsApp:

- `FONNTE_URL` (default `https://api.fonnte.com/send`)
- `FONNTE_TOKEN` (token device dari dashboard Fonnte)
- `WA_NOTIF_ENABLED` (lokal: `true`)

Jangan menulis nilai kunci, token, atau password ke dokumen ini, README, issue, atau commit.

---

## 3. Struktur Direktori (Ringkas)

```text
simbaznas-kediri/
├── app/
│   ├── Console/Commands/
│   │   ├── ReconcileMidtransPayments.php   # midtrans:reconcile
│   │   └── SendBirthdayWishes.php          # wa:birthday-wishes
│   ├── Enums/                              # 14 enum
│   ├── Events/PermohonanSubmitted.php
│   ├── Exceptions/InsufficientBalanceException.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/                      # Amil, batch kas masuk, CMS, permohonan, verifikasi registrasi
│   │   │   ├── Auth/                       # Breeze
│   │   │   ├── MuzakiUpz/                  # Auth, dashboard, bayar, kas masuk massal, registrasi akun
│   │   │   ├── Public/                     # BayarZis, Permohonan, Registrasi
│   │   │   ├── Transaksi/                  # KasMasuk, KasKeluar
│   │   │   ├── DashboardController.php
│   │   │   ├── DonasiController.php
│   │   │   ├── FileController.php
│   │   │   ├── LandingController.php
│   │   │   ├── MidtransNotificationController.php
│   │   │   ├── MustahikController.php
│   │   │   ├── MuzakiController.php
│   │   │   ├── PenyaluranController.php
│   │   │   ├── ProgramController.php
│   │   │   ├── ReportController.php
│   │   │   └── ProfileController.php
│   │   ├── Middleware/
│   │   │   ├── EnsureMuzakiUpz.php
│   │   │   └── PreventBackHistory.php
│   │   └── Requests/                       # FormRequest validasi
│   ├── Jobs/SendWhatsAppMessage.php
│   ├── Listeners/SendPermohonanConfirmation.php
│   ├── Models/                             # 13 model
│   ├── Notifications/
│   │   ├── DonasiPendingNotification.php
│   │   └── KasMasukBatchPendingNotification.php
│   ├── Policies/                           # Donasi, Mustahik, Muzaki, Penyaluran
│   ├── Repositories/                       # DonasRepository, MustahikRepository, MuzakiRepository
│   ├── Services/                           # 9 service (lihat §6)
│   └── Traits/HasAuditLog.php
├── database/
│   ├── migrations/                         # 42 migrasi
│   └── seeders/                            # LookupValue, LandingPageSetting, DatabaseSeeder
├── resources/views/
│   ├── admin/ components/ donasis/ landing/ mustahiks/ muzaki-upz/
│   ├── muzakis/ penyalurans/ programs/ profile/ public/
│   ├── dashboard.blade.php
│   └── laporan.blade.php
└── routes/
    ├── auth.php
    ├── public.php
    ├── muzaki-upz.php
    ├── transaksi.php
    └── web.php
```

Jumlah aktual: **42 migration**, **13 model**, **14 enum**, **9 service**, **4 policy**, **2 command**, **1 job**, **2 notification**.

---

## 4. Skema Database & Relasi

Entitas master/transaksi utama memakai `SoftDeletes` dan `HasAuditLog`; tidak semua tabel memakai keduanya. Semua mutasi penting dicatat ke `audit_logs`.

```mermaid
erDiagram
    USERS ||--o{ DONASIS : "created_by / verified_by"
    USERS ||--o{ PENYALURANS : "verified_by"
    USERS ||--o{ PERMOHONANS : "verified_by"
    USERS ||--o{ REGISTRATIONS : "verified_by"
    USERS ||--o{ AUDIT_LOGS : "acts"
    USERS ||--o{ DONASI_BATCHES : "uploads"

    MUZAKIS ||--o{ DONASIS : "gives"
    MUZAKIS ||--o{ DONASI_BATCHES : "UPZ institution"
    MUZAKIS ||--o{ REGISTRATIONS : "approved to"

    DONASI_BATCHES ||--o{ DONASIS : "groups"

    MUSTAHIKS ||--o{ PENYALURANS : "receives"
    MUSTAHIKS ||--o{ PERMOHONANS : "converted to"
    MUSTAHIKS ||--o{ REGISTRATIONS : "approved to"
    MUSTAHIKS }|--|{ PROGRAMS : "mustahik_program"

    PROGRAMS ||--o{ PENYALURANS : "funds"
    PROGRAMS ||--o{ PERMOHONANS : "requested for"

    PERMOHONANS ||--o{ PERMOHONAN_FILES : "contains"
```

### 4.1 `users`

- `name`, `email` unik, `password`
- `role`: `superadmin`, `admin`, `staff`, `muzaki_upz`
- `amil_tipe`: `baznas`, `upz`
- `is_active`, `must_change_password`
- `permissions`: JSON berisi override permission
- `muzaki_id`: relasi ke `muzakis` untuk akun UPZ
- Tidak ada `no_hp`; nomor HP ada di `muzakis.no_hp`
- Login UPZ dapat memakai email atau nomor HP.

Aturan permission saat ini:

- `isAdmin()` (`superadmin`/`admin`) selalu `true`.
- Role non-amil (`muzaki_upz`) selalu `false` di `hasPermission()`, termasuk bila kolom `permissions` berisi data lama.
- `staff` mendapat permission default staff + override per user.

### 4.2 `muzakis`

- `no_registrasi`, `npwz` unik, `nama`, `jenis` (`individu`/`lembaga`)
- `nik`, `npwp`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`
- `alamat_rumah`, `alamat_kerja`, `alamat`, `no_hp`, `email`, `kontak` (PIC lembaga)
- `is_active`, timestamps, soft delete
- Generator NPWZ: prefix `35713001` + urutan 7 digit, melanjutkan nomor terakhir daftar migrasi `357130010000553`; `no_registrasi = R{npwz}`.
- Relasi: `donasis()`, `donasiBatches()`, `registrations()`, `user()`.

### 4.3 `mustahiks`

- `nrm`: unik, 17 karakter, format `3571300` + `ymd` + `id` 4 digit. Contoh id 1 dibuat 6 Nov 2026: `35713002611060001`. Diisi otomatis pada event `created` memakai ID aktual dan `saveQuietly()`; migrasi backfill mengisi data lama.
- `nik`: 16 digit, **unique index** sejak migrasi `2026_11_06_000001_add_unique_nik_to_mustahiks_table.php`. Nullable.
- `nama`, `alamat`, `kontak`, `no_hp`, `email`, `keterangan`
- `kecamatan`, `kelurahan` (indeks tunggal & komposit `idx_mustahiks_kec_kel`), `rt`, `rw`, `kode_pos`
- `jenis_kelamin` (`LAKI-LAKI`, `PEREMPUAN`), `tempat_lahir`, `tanggal_lahir`, `pekerjaan`, `penanggung_jawab`
- Master wilayah: `App\Support\WilayahKediri` mencakup 3 Kecamatan (Mojoroto, Kota, Pesantren) dan 46 Kelurahan resmi Kota Kediri berserta kode pos.
- `kategori`: `fakir`, `miskin`, `lainnya`
- `status`: `aktif`, `nonaktif`
- `desil`: 1–10
- `assessed_at`: waktu asesmen
- `assessed_by`: FK ke `users`, nullable, `nullOnDelete`
- `assessment_notes`: catatan asesor
- `bukti_assessment`: JSON path file SKTM/KTP/KK di private storage
- timestamps, soft delete
- Relasi: `penyalurans()`, `programs()` (pivot `mustahik_program`), `assessor()`.
- Filter wilayah: Form penyaluran dana (`penyalurans/create.blade.php`), master index (`mustahiks/index.blade.php`), dan form publik permohonan telah terintegrasi dengan filter dinamis Kecamatan & Kelurahan Kota Kediri + endpoint AJAX `GET /mustahiks/by-kelurahan`.

Catatan penting:

- Unique NIK berlaku juga untuk baris soft-deleted. Menghapus Mustahik tidak membebaskan NIK sampai data di-restore atau di-force-delete.
- Migrasi unique NIK akan gagal bila produksi sudah memiliki NIK duplikat. Cek dulu:
  `SELECT nik, COUNT(*) FROM mustahiks WHERE nik IS NOT NULL GROUP BY nik HAVING COUNT(*) > 1;`
- Tab UI saat ini: `Semua`, `Fakir`, `Miskin`, `Lainnya`. Tab `kelompok`/`upz` sudah dihapus karena skema tidak punya kolom `jenis`; jangan menambahkannya tanpa migrasi baru.
- `cekNik` publik hanya mencari Mustahik aktif, mengembalikan `nama`, dibatasi 10 percobaan/menit per IP.

### 4.4 `donasis`

- `muzaki_id` FK, `created_by` FK, `batch_id` FK nullable
- `jumlah` decimal 15,2, `jenis_dana`, `tanggal`, `periode`
- `metode`: `transfer`, `tunai`, `cek`, `qris`, `midtrans`
- `midtrans_order_id`: string nullable, indexed
- `bukti_file`: private storage
- `status`: `pending`, `approved`, `rejected`
- `verified_by`, `verified_at`, `rejection_reason`, `catatan`
- timestamps, soft delete
- Relasi: `muzaki()`, `batch()`, `verifier()`.

Catatan: `midtrans_order_id` belum ada di `$fillable`; nilainya diisi lewat properti model setelah record dibuat, bukan mass assignment.

### 4.5 `donasi_batches`

- `uploaded_by`, `muzaki_upz_id`
- `file_name`, `file_path`, `file_hash` (sha256, deteksi duplikat)
- `total_rows`, `total_transactions`, `total_amount`
- `status`: `pending`, `partial`, `approved`, `rejected`
- `catatan`, timestamps, soft delete
- Relasi: `uploader()`, `muzakiUpz()`, `donasis()`.

### 4.6 `penyalurans`

- `mustahik_id`, `program_id` FK
- `jumlah`, `jenis_bantuan`, `tanggal`
- `bukti_file`, `kategori_program`
- `sumber_dana`: `zakat`, `infaq`, `sedekah`, `lainnya`
- `asnaf`, `keterangan`
- `status`: `pending`, `approved`, `rejected`
- `verified_by`, `verified_at`, `rejection_reason`
- timestamps, soft delete
- Relasi: `mustahik()`, `program()`, `verifier()`.

Saldo kas tersedia = total donasi `approved` − total penyaluran `approved` (penyaluran pending tidak mengurangi saldo; verifikasi penyaluran mengecek ulang saldo).

### 4.7 `permohonans` & `permohonan_files`

- `reference_number` unik, format `PRQ-YYYYMMDD-XXXXXXXXXXXXXXXX`
- `mustahik_id` nullable, `nik`, `nama`, `no_hp`, `email`, `alamat`
- `program_id`, `nominal_pengajuan`, `nominal_disetujui`
- `status`: `pending_verifikasi`, `verified`, `approved`, `rejected`, `processed`
- `verified_by`, `verified_at`, `rejection_reason`, `keterangan`
- timestamps, soft delete
- File: `file_type` (`surat_permohonan`, `sktm`, `ktp`, `kk`, `dokumen_lainnya`), `file_path`, `file_size`, `mime_type`.

### 4.8 `registrations`

- `kode` unik `REG-YYYYMMDD-XXXXXXXX`
- `tipe`: `muzaki`/`mustahik`; `kategori`: `perorangan`/`lembaga`
- `nik` nullable unik, `data` JSON berisi payload form
- `status`: `pending_verifikasi`, `approved`, `rejected`
- `alasan_tolak`, `verified_by`, `verified_at`, `muzaki_id`, `mustahik_id`.

### 4.9 Tabel pendukung

- `programs`: `nama` unik, `deskripsi`, `status` (`aktif`/`nonaktif`).
- `mustahik_program`: pivot many-to-many Mustahik–Program.
- `landing_page_settings`: `key`, `group`, `label`, `type`, `value`, `sort_order`.
- `lookup_values`: `lookup_type`, `lookup_code`, `lookup_label`, `description`, `is_active`.
- `audit_logs`: `user_id`, `model_type`, `model_id`, `action`, `changes` JSON.
- `notifications`: notifikasi database Laravel.

---

## 5. Routing & Alur Utama

### 5.1 Publik (tanpa login)

| Method | URI | Name | Aksi |
|---|---|---|---|
| GET | `/` | `landing` | Beranda, statistik, program |
| GET | `/muzaki` | `landing.muzaki` | Edukasi dan kalkulator zakat |
| GET | `/mustahik` | `landing.mustahik` | Informasi bantuan |
| GET | `/sitemap.xml` | — | Sitemap dinamis |
| GET | `/public/bayar-zis` | `public.bayar-zis` | Form bayar ZIS publik |
| POST | `/public/bayar-zis` | `public.bayar-zis.store` | Simpan donasi; throttle 30/menit |
| GET | `/public/bayar-zis/sukses/{donasi}` | `public.bayar-zis.success` | Tanda terima |
| GET | `/public/registrasi` | `public.registrasi.pilih` | Pilih tipe pendaftaran |
| GET | `/public/registrasi/{tipe}/{kategori}` | `public.registrasi.form` | Form pendaftaran |
| POST | `/public/registrasi` | `public.registrasi.store` | Simpan pendaftaran; throttle 20/menit |
| GET | `/public/registrasi/track/{kode}` | `public.registrasi.track` | Tracking pendaftaran |
| GET | `/public/permohonan` | `public.permohonan.create` | Form bantuan |
| POST | `/public/permohonan` | `public.permohonan.store` | Simpan permohonan; throttle 20/menit |
| GET | `/public/permohonan/cek-nik/{nik}` | `public.permohonan.cek-nik` | Cek NIK, balikan hanya nama |
| GET | `/public/permohonan/track/{referenceNumber}` | `public.permohonan.track` | Tracking permohonan |
| POST | `/midtrans/notification` | `midtrans.notification` | Webhook Midtrans; throttle 120/menit, tanpa CSRF, verifikasi signature |

Catatan: `bayar-zis` publik menerima opsi `midtrans`, tetapi **belum** membuat Snap transaction. Opsi itu saat ini langsung menyimpan donasi sebagai `approved`. Perbaikan yang disarankan: pindahkan alur Snap ke service bersama atau nonaktifkan opsi `midtrans` di form publik sampai terpasang.

### 5.2 Backoffice amil (login + `PreventBackHistory`)

- Dashboard: `GET /dashboard`
- Muzaki: `resource /muzakis`, export, import, migrate.
- Mustahik: `resource /mustahiks`, export, migrate, assessment:
  - `GET /mustahiks/{mustahik}/assessment`
  - `POST /mustahiks/{mustahik}/assessment`
- Donasi: `resource /donasis`, export, verify.
- Penyaluran: `resource /penyalurans`, export.
- Batch kas masuk: `/admin/kas-masuk-batch`, show, verify.
- Program: `resource /programs` (index, store, update, destroy).
- Laporan: `/laporan`, `/laporan/export`.
- Permohonan: `/permohonans`, show, verify, convert.
- Verifikasi registrasi: `/verifikasi/registrasi`, show, verify.
- Amil: `resource /amils` (tanpa show/destroy; destroy memakai `withTrashed`).
- CMS: `/admin/landing-cms`.
- File privat: `/file/{path}` dengan signed URL.
- Transaksi: `/transaksi/kas-masuk`, `/transaksi/kas-masuk/{donasi}/verify`, `/transaksi/kas-keluar`, verify, closing, SPJ, kuitansi.

### 5.3 Portal Muzaki UPZ

Prefix `/muzaki-upz`, name prefix `muzaki-upz.`:

- Guest: `/login`, `/register`, `/register/success`.
- Auth + role `muzaki_upz` + `PreventBackHistory`:
  - `/dashboard`
  - `/riwayat`
  - `/kuitansi/{donasi}`
  - `/bayar` (GET) dan `/bayar` (POST)
  - `/kas-masuk-massal` (index, template, preview, commit)
  - `/profil` (GET/PUT)
  - `/logout` (POST)

Middleware `EnsureMuzakiUpz`:

- Menolak role selain `muzaki_upz`.
- Menolak akun `is_active=false` dan menghapus sesi.
- Memaksa akun `must_change_password=true` ke halaman profil sebelum mengakses portal.

Status akun UPZ lokal:

- 522 akun role `muzaki_upz`; 518 di antaranya nonaktif dan `must_change_password=true` (hasil onboarding massal, menunggu sosialisasi).
- 4 akun aktif: `testing1..3@muzaki.baznas-kediri` dan `muzaki.upz@gmail.com`.
- Password tidak didokumentasikan di sini; gunakan `.env`/catatan lokal.

### 5.4 Alur Midtrans (portal UPZ)

1. User memilih `metode=midtrans` di `/muzaki-upz/bayar`.
2. Sistem membuat `Donasi` status `pending`, lalu `midtrans_order_id` dengan format `ZIS-{donasi_id}-{8 karakter acak}`.
3. `Snap::createTransaction()` dipanggil dengan `gross_amount` = nominal, expiry default 15 menit, item detail jenis dana, customer detail, dan callback `finish`/`unfinish`/`error` ke `muzaki-upz.riwayat`.
4. User diarahkan ke `redirect_url` Snap.
5. Webhook `POST /midtrans/notification`:
   - Validasi field wajib.
   - Signature SHA512: `order_id + status_code + gross_amount + server_key`; dibandingkan dengan `hash_equals`.
   - `order_id` harus cocok regex `^ZIS-(\d+)-[A-Za-z0-9]+$`.
   - Nominal harus sama dengan `donasis.jumlah` (dibandingkan dalam sen).
   - `settlement` atau `capture` + `fraud_status=accept` → approved.
   - `deny`, `cancel`, `expire`, `failure` → rejected.
   - `refund`/`chargeback` → `DonationService::revoke()` jika sebelumnya approved, status menjadi rejected.
   - `partial_refund`/`partial_chargeback` → hanya log, perlu review manual.
   - Proses idempotent lewat `DonationService::verify()` dan row lock.
6. Fallback:
   - `MuzakiUpz\DashboardController@syncPendingMidtransPayments()` mengecek maksimal 5 pending saat riwayat dibuka.
   - `midtrans:reconcile` mengecek maksimal 200 pending setiap 5 menit; transaksi pending yang melewati expiry di-expire; 404 + stale → rejected.
7. Jika Snap gagal dibuat, controller mengecek status order; jika order tidak ada → donasi di-force-delete; jika sudah settlement → verifikasi approved; jika gagal/expired → rejected.

Status konfigurasi:

- Lokal memakai sandbox (`MIDTRANS_IS_PRODUCTION=false`).
- Akun produksi sudah ada, tetapi **business review masih berjalan**. Jangan mengaktifkan produksi sebelum disetujui.
- Kunci produksi pernah terekspos; rotasi sebelum go-live.
- Notification URL produksi: `https://{domain}/midtrans/notification`; untuk tunnel, URL harus diperbarui setiap restart.
- Sandbox test card: `4811 1111 1111 1114`, exp `01/2027`, CVV `123`, 3DS `112233`; kartu gagal `4911 1111 1111 1113`.
- Simulator: `https://simulator.sandbox.midtrans.com/`.

### 5.5 Alur WhatsApp (Fonnte)

- `WaNotificationService::send()` mengecek `services.fonnte.enabled` (`WA_NOTIF_ENABLED`); jika aktif, langsung memanggil `sendNow()`.
- `sendNow()` memanggil `POST {FONNTE_URL}` (default `https://api.fonnte.com/send`) dengan header `Authorization: {FONNTE_TOKEN}` dan form `target`, `message`, serta `countryCode=62`.
- Nomor dinormalisasi: `08...` → `62...`, `8...` → `62...`.
- Kuota habis terdeteksi dari HTTP 402/429 atau body mengandung `quota`, dicatat `critical`.
- Template ucapan terima kasih memuat nama, jenis dana, tanggal, nominal, doa Arab, transliterasi, arti, dan penutup.
- Pemicu saat ini:
  - `DonasiController@store` (input manual admin) mengirim WA langsung setelah donasi dibuat, jika `muzakis.no_hp` terisi.
  - `DonationService::verify()` mengirim WA hanya saat donasi `approved` dan `metode=midtrans`.
  - Verifikasi manual lewat `Transaksi\KasMasukController`, batch UPZ, dan form publik **tidak** memicu WA karena jalur tersebut tidak memanggil pengiriman khusus.
- `wa:birthday-wishes` berjalan harian 08:00 untuk Muzaki yang berulang tahun dan punya nomor HP.
- Status eksternal: paket Free terakhir tercatat expired **23 Oktober 2026**; top-up/upgrade sebelum demo. Data lokal: hanya 1 dari 522 Muzaki punya `no_hp`, jadi cakupan WA sangat kecil sampai data HP dilengkapi.

### 5.6 Alur Mustahik & deduplikasi

- Pembuatan manual/import memvalidasi NIK 16 digit dan unik.
- Permohonan yang disetujui:
  - Cari Mustahik dengan `withTrashed()` berdasarkan NIK.
  - Jika ditemukan dan terhapus, restore; lalu update nama/alamat/no_hp/email/kategori/status aktif.
  - Jika belum ada dan NIK tidak null, buat Mustahik baru; hubungkan program.
  - Jika NIK null, jangan buat duplikat; gunakan alur yang sudah ada.
- Registrasi yang disetujui:
  - Cari Mustahik `withTrashed()` berdasarkan NIK; restore/update atau buat baru.
  - Set `mustahik_id` pada registrasi.
- Asesmen:
  - Menyimpan status, kategori, desil, `assessed_at`, `assessed_by`, `assessment_notes`, dan file bukti.
  - `programs_submitted` mencegah `programs()` ter-sync kosong saat form tidak mengirim pilihan program.
- Export Mustahik menghormati tab dan keyword, serta menyertakan NRM.

### 5.7 RBAC & policy

- `PermissionEnum`: view/create/update/delete untuk Muzaki, Mustahik, Donasi, Penyaluran; verify donasi; view laporan; export data.
- `MustahikPolicy`, `MuzakiPolicy`, `PenyaluranPolicy` memakai permission; delete/restore/forceDelete dibatasi admin.
- `DonasiPolicy`: admin melihat semua; staff hanya donasi yang ia buat; verify dapat diberikan lewat permission.
- Perbaikan keamanan: `User::hasPermission()` sekarang mengembalikan `false` untuk semua role non-amil. Sebelumnya `muzaki_upz` bisa mewarisi permission staff. Dampaknya juga menutup akses ke Donasi/Muzaki/Penyaluran.
- Middleware `EnsureMuzakiUpz` tetap menjadi guard terpisah untuk portal UPZ.

---

## 6. Service & Komponen Inti

| Komponen | Fungsi |
|---|---|
| `AuditService` | Menulis audit trail. |
| `CsvImportService` | Membaca CSV native, deteksi delimiter, UTF-8 BOM. |
| `DonationService` | Verifikasi dengan row lock (`lockForUpdate`), revoke refund/chargeback, trigger WA Midtrans. |
| `FileUploadService` | Simpan bukti/asesmen ke private storage, signed URL, hapus file. |
| `KasMasukImportService` | Parser XLSX batch UPZ, validasi per baris, deteksi NPWZ baru/duplikat. |
| `KasMasukTemplateWriter` | Generator template XLSX native. |
| `MuzakiExportWriter` | Export XLSX native (ZipArchive + DOMDocument). |
| `MuzakiImportService` | Import daftar muzaki format BAZNAS. |
| `WaNotificationService` | Kirim WA via Fonnte API dan normalisasi nomor (`62...`). |
| `FileController` | Signed download file privat. |

Command/job:

- `midtrans:reconcile` — sinkronisasi pending Midtrans.
- `wa:birthday-wishes` — ucapan ulang tahun.
- `SendWhatsAppMessage` — job queue WA.

---

## 7. Konfigurasi & Operasional

### 7.1 Perintah pengembangan

```powershell
# build asset
npm run build

# jalankan server + tunnel + queue (ngrok)
npm run demo

# komponen manual
php artisan serve --host=0.0.0.0 --port=8000
php artisan queue:work --tries=3 --timeout=90 --sleep=2
php artisan schedule:work

# scheduler spesifik
php artisan midtrans:reconcile
php artisan wa:birthday-wishes

# verifikasi
php artisan test --compact
php artisan view:cache
npm run build
```

Catatan:

- `npm run demo` menjalankan `npm run build`, lalu server Laravel, ngrok, dan queue worker. Scheduler **tidak** termasuk; jalankan `php artisan schedule:work` terpisah.
- Tunnel Cloudflare quick tunnel tidak dipakai oleh `npm run demo`; jika memakai Cloudflare, URL berubah setiap restart dan harus diperbarui di dashboard Midtrans.
- Queue driver lokal `database`; tanpa worker, WA tidak terkirim.
- Timezone `Asia/Jakarta`; `APP_LOCALE` masih `en`.

### 7.2 Setup lokal

1. Pastikan Laragon MySQL menyala.
2. `composer install`
3. `npm install`
4. Salin `.env.example` ke `.env`, isi database dan kunci integrasi.
5. `php artisan key:generate`
6. `php artisan migrate --seed`
7. `npm run build`
8. `php artisan serve` dan `php artisan queue:work`
9. Untuk scheduler: `php artisan schedule:work`

### 7.3 Checklist produksi

- [ ] Backup database dan file private.
- [ ] Cek duplikat NIK Mustahik sebelum migrasi unique.
- [ ] Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain`.
- [ ] Set `DB_CONNECTION=mysql` dan kredensial produksi.
- [ ] Rotasi `MIDTRANS_SERVER_KEY`/`MIDTRANS_CLIENT_KEY` produksi.
- [ ] Set `MIDTRANS_IS_PRODUCTION=true` hanya setelah business review disetujui.
- [ ] Set notification URL Midtrans ke `https://domain/midtrans/notification`.
- [ ] Pastikan HTTPS valid dan `trustProxies` sesuai server.
- [ ] Pastikan device Fonnte berstatus `connect`, kuota mencukupi, dan `WA_NOTIF_ENABLED=true`.
- [ ] Jalankan queue worker permanen (Supervisor/Task Scheduler).
- [ ] Jadwalkan `php artisan schedule:run` tiap menit (cron) atau `schedule:work` untuk sementara.
- [ ] Uji pembayaran nominal kecil, refund, dan webhook di produksi.
- [ ] Pastikan file privat tidak dapat diakses langsung; gunakan signed URL.
- [ ] Hapus akun testing dan data dummy dari database produksi.

---

## 8. Snapshot Data Lokal (7 November 2026)

Angka ini adalah kondisi database lokal, bukan data produksi:

| Data | Jumlah |
|---|---|
| Users | 526 |
| Role `superadmin` | 1 |
| Role `staff` | 3 |
| Role `muzaki_upz` | 522 (518 nonaktif) |
| Muzaki | 522 (510 individu, 12 lembaga; semua aktif) |
| Muzaki dengan `no_hp` | 1 |
| Mustahik | 2 aktif + 1 soft-deleted |
| Donasi | 13 (1 pending) |
| Donasi dengan `midtrans_order_id` | 8 |
| Penyaluran | 1 |
| Permohonan | 3 |
| Registrasi | 0 |
| Program | 3 |
| Pivot `mustahik_program` | 0 |

Jangan memakai angka ini sebagai laporan resmi BAZNAS; gunakan data produksi setelah deployment.

---

## 9. Pengujian & Verifikasi

Status terakhir:

- `php artisan test --compact` → **55 passed, 139 assertions**.
- `php artisan view:cache` → OK.
- `npm run build` → OK.
- Migrasi `2026_11_06_000001_add_unique_nik_to_mustahiks_table` dan `2026_11_06_000002_add_assessor_to_mustahiks_table` sudah berjalan.
- Cek manual yang sudah dilakukan: duplikat NIK ditolak, NRM 17 karakter, `muzaki_upz` tidak bisa `viewAny` Mustahik, staff/admin bisa.

Area yang belum tercakup test otomatis secara memadai:

- E2E Midtrans sandbox dengan webhook nyata.
- Pengiriman WA nyata (butuh kuota).
- Refund/chargeback dan partial refund.
- Stress test upload batch/PDF.
- Uji akses file privat dari luar sesi.
- Uji beban dashboard/laporan.

---

## 10. Catatan untuk Agent Berikutnya

1. Baca dokumen ini sebelum mengubah kode; jangan mengandalkan `PERENCANAAN_SISTEM_DAN_TIMELINE.md` untuk status.
2. Jangan mengaktifkan Midtrans produksi atau memakai saldo produksi untuk demo.
3. Jangan menulis kredensial ke file yang di-commit.
4. Sebelum mengubah skema Mustahik, ingat unique NIK dan soft delete.
5. Jika menyentuh Midtrans, uji signature, nominal, idempotensi, expiry, dan fallback reconcile.
6. Jika menyentuh WA, pastikan token/device Fonnte aktif dan kuota pesan tersedia.
7. Jika menyentuh tampilan Mustahik, pertahankan tab `Semua/Fakir/Miskin/Lainnya`; jangan menambah tab tanpa kolom pendukung.
8. Setelah edit PHP: `php -l`; setelah Blade: `php artisan view:cache`; setelah Tailwind: `npm run build`; setelah perubahan logika: `php artisan test --compact`.
9. Belum ada Git; buat backup file sebelum perubahan besar.

---

## 11. Ringkasan Perubahan Penting Terakhir

- Integrasi Midtrans Snap sandbox untuk portal UPZ, webhook, refund/chargeback, reconcile, dan WA pasca-pembayaran.
- Perbaikan keamanan `User::hasPermission()` untuk menolak role non-amil.
- Mustahik: NRM otomatis, unique NIK, metadata asesor (`assessed_by`, `assessment_notes`), tab kategori baru, form NIK/HP/email/desil/keterangan, export terfilter.
- Permohonan/registrasi: restore Mustahik soft-deleted berdasarkan NIK, update data, aktivasi; cegah duplikasi dan NIK null.
- `cekNik` rate-limited dan hanya mengembalikan nama.
- Assessment: guard `programs_submitted` agar relasi program tidak terhapus tanpa sengaja.
- Dashboard: query `mustahikData()` yang tidak terpakai dihapus.
- Timezone aplikasi menjadi `Asia/Jakarta`.
- Scheduler Midtrans dan job WA ditambahkan.
