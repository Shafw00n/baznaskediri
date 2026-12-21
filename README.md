# SIM BAZNAS Kota Kediri

Sistem Informasi Manajemen BAZNAS Kota Kediri untuk pengelolaan ZIS-DSKL secara menyeluruh: penerimaan & penyaluran ZIS, portal Muzakki UPZ, portal Mustahik, integrasi template/ekspor **SIMBA BAZNAS RI**, operasional lembaga, administrasi persuratan & penomoran aset, pembayaran Midtrans, serta notifikasi WhatsApp.

## Fitur Utama

### 1. Manajemen Data & Transaksi ZIS (SIMBA Ready)
- **Muzakki & Mustahik** (`perorangan` / `kelompok` / `lembaga`): pemisahan data perorangan dan UPZ/lembaga, filter wilayah Kota Kediri (Kecamatan & Kelurahan), asesmen kelayakan, serta alat konversi/migrasi Excel SIMBA.
- **Kas Masuk, Batch UPZ & Kas Keluar**: input transaksi, verifikasi berlapis (`pending` -> `approved` / `rejected`), impor batch massal dari Muzakki UPZ (`/muzaki-upz/kas-masuk-massal`), ekspor laporan Excel/PDF serta format `.xlsx` standar impor **SIMBA**.
- **Program Bantuan & Landing Page CMS**: halaman publik (`/`), portal informasi `/muzaki` dan `/mustahik` (termasuk penanganan khusus Ibnu Sabil via WhatsApp), serta halaman detail program & dokumentasi media.

### 2. Portal Layanan Mandiri & Publik
- **Portal Muzakki UPZ (`/muzaki-upz`)**: registrasi/aktivasi akun, pembayaran zakat via **Midtrans Snap**, riwayat & kwitansi, serta unggah batch setoran pegawai/instansi.
- **Portal Mustahik (`/portal-mustahik`)**: registrasi mandiri, pengajuan bantuan dengan lampiran wajib sesuai program (Desil DTKS/DTSEN, foto kondisi rumah/usaha, RAB), serta pelacakan status permohonan secara real-time.
- **Publik (`/public/bayar-zis`, `/public/registrasi`, `/public/permohonan`)**: tanda terima dilindungi token HMAC, pengecekan aturan tahunan pengajuan, dan persetujuan syarat & ketentuan.
- **Lupa Kata Sandi via WhatsApp**: reset kata sandi untuk portal Muzakki UPZ dan Mustahik melalui tautan sekali pakai yang dikirim lewat gateway WhatsApp (tanpa SMTP email).

### 3. Operasional Lembaga
- **Amil Operasional** (`/admin/amil-operasional`): pencatatan, impor/ekspor `.xlsx`, dan bukti kwitansi kas keluar dana hak amil (Zakat/Infak, SDM/Non-SDM).
- **Hibah / APBD Operasional** (`/admin/hibah-operasional`): pencatatan kas masuk & kas keluar dana hibah Pemkot/APBD beserta ringkasan saldo dan bukti lampiran.

### 4. Administrasi Surat dan Umum
- **Arsip Surat & Permohonan** (`/admin/administrasi/arsip-surat`):
  - **Surat Masuk & Surat Keluar**: penomoran agenda, disposisi, upload scan PDF/foto atau tautan Drive, serta impor/ekspor `.xlsx` multi-sheet.
  - **Surat Permohonan**: pencatatan proposal **manual langsung di kantor** (dengan autofill Master Mustahik) maupun **tarik otomatis dari pengajuan online** tanpa duplikasi, lengkap dengan ringkasan rekapitulasi progres.
- **Penomoran Aset** (`/admin/administrasi/aset`): penomoran otomatis sesuai acuan BAZNAS Kota Kediri (`URUT/TYPE/KAT/KEL/JNS/SUMBER/TAHUN`), upload kwitansi & surat penanggung jawab, impor/ekspor `.xlsx`, serta halaman **Desain Label Inventaris** siap cetak dengan **Barcode Code 128 & QR Code SVG offline**.

### 5. Keamanan Data & RBAC 4 Bidang BAZNAS
- **RBAC Ketat Berbasis 4 Bidang** (`App\Enums\BidangEnum`, `App\Enums\PermissionEnum`):
  1. **Bidang I — Pengumpulan** (Muzakki, Kas Masuk, Batch UPZ, Kontrol WA)
  2. **Bidang II — Pendistribusian & Pendayagunaan** (Mustahik, Kas Keluar, Permohonan, Program)
  3. **Bidang III — Perencanaan, Keuangan & Pelaporan** (Monitoring *read-only* arus kas, operasional & ekspor)
  4. **Bidang IV — Administrasi, SDM & Umum** (Amil Operasional, Hibah/APBD Operasional, Arsip Surat, Penomoran Aset, Registrasi)
  - 5 Role sistem: `superadmin`, `admin`, `staff` (Pelaksana Bidang), `muzaki_upz`, `mustahik`. Akun pengelola internal dipisahkan tegas dari akun mitra UPZ/Mustahik di menu **Pengaturan -> Amil**.
- **Enkripsi PII (AES-256) & Blind Index HMAC**: data sensitif (`nik`, `no_hp`, `email`, `npwz`, `npwp`, alamat) dienkripsi di database dan dicari secara deterministik via hash HMAC.
- **Audit Log & Hardening**: pencatatan perubahan data (*before -> after* dengan penyamaran PII), audit log aktivitas login, cek `is_active` pada session middleware, security headers (`X-Frame-Options`, `X-Content-Type-Options`, CSP/Referrer-Policy), dan perlindungan IDOR.

---

## Kebutuhan Lingkungan

- **PHP**: `^8.3` (diuji lokal dengan PHP `8.5.13` Laragon)
- **Framework**: Laravel `13` (`^13.8`), Vite `^8.0`, Tailwind CSS, Alpine.js, SweetAlert2
- **Database**: MySQL / MariaDB
- **Composer** & **Node.js / npm**
- **Queue Worker & Scheduler**: untuk pengiriman WhatsApp terjadwal/antrean dan rekonsiliasi Midtrans

---

## Instalasi & Menjalankan Lokal

```powershell
composer install
npm install --ignore-scripts
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Jalankan queue worker dan scheduler di terminal terpisah bila menguji notifikasi WA & rekonsiliasi:

```powershell
php artisan queue:work --tries=3 --timeout=90 --sleep=2
php artisan schedule:work
```

Atau jalankan server + tunnel sekaligus:

```powershell
npm run demo
```

---

## Konfigurasi Integrasi (.env)

### Gateway WhatsApp (`Fonnte` / `Wablas`)

Aplikasi mendukung pergantian driver melalui `WA_DRIVER` pada `.env`:

```dotenv
# Pilih 'fonnte' (dev/testing) atau 'wablas' (production BAZNAS)
WA_DRIVER=fonnte
WA_NOTIF_ENABLED=true

# Driver Fonnte
FONNTE_URL=https://api.fonnte.com/send
FONNTE_TOKEN=

# Driver Wablas
WABLAS_URL=https://sby.wablas.com/api/v2/send-message
WABLAS_TOKEN=
WABLAS_SECRET_KEY=

# Pembatas kirim WA massal (Kontrol WA)
WA_BULK_MAX_PER_CLICK=10
WA_BULK_MAX_PER_DAY=50
WA_BULK_DELAY_SECONDS=10
```

### Midtrans Payment Gateway

```dotenv
MIDTRANS_MERCHANT_ID=
MIDTRANS_CLIENT_KEY=
MIDTRANS_SERVER_KEY=
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_EXPIRY_MINUTES=15
```

Webhook Notification URL Midtrans:

```text
https://{domain-atau-tunnel}/midtrans/notification
```

---

## Perintah Penting & Pengujian

```powershell
# Jalankan seluruh PHPUnit test suite (172 tests, 1746 assertions)
php vendor/bin/phpunit

# Verifikasi kompilasi template Blade & build aset produksi
php artisan view:clear
php artisan view:cache
npm run build

# Command operasional
php artisan midtrans:reconcile
php artisan wa:birthday-wishes
```

---

## Struktur Direktori Utama

- `app/Http/Controllers/Admin` — Manajemen Amil & RBAC, Verifikasi Registrasi, Permohonan, Batch Kas Masuk, Kontrol WA, CMS, Audit Log, Amil/Hibah Operasional, Arsip Surat, Penomoran Aset.
- `app/Http/Controllers/MuzakiUpz` — Portal & pembayaran Midtrans UPZ, upload kas masuk massal.
- `app/Http/Controllers/MustahikPortal` — Portal mandiri Mustahik.
- `app/Http/Controllers/Public` — Layanan ZIS, registrasi, dan permohonan publik.
- `app/Services` — Layanan enkripsi/keamanan akun, WhatsApp gateway, Midtrans, Audit Log, serta parser/writer `.xlsx` SIMBA, Arsip Surat, dan Aset.
- `app/Support` — `PiiCrypto`, `WilayahKediri`, `AsetReference`, `SimpleXlsxReader`, `SimpleXlsxWriter`, `Code128Svg`, `QrCodeSvg`.
- `app/Policies` & `app/Enums` — Penegakan RBAC 4 Bidang BAZNAS dan status domain.
- `routes/` — `web.php`, `transaksi.php`, `public.php`, `muzaki-upz.php`, `portal-mustahik.php`.

---

## Checklist Sebelum Go-Live Produksi

1. Set `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL=https://domain-resmi`.
2. Simpan cadangan `APP_KEY` di tempat aman (diperlukan untuk dekripsi PII di database).
3. Rotasi kunci Midtrans produksi dan ubah `MIDTRANS_IS_PRODUCTION=true`.
4. Pastikan token & secret key **Wablas** terisi dengan `WA_DRIVER=wablas` dan `WA_NOTIF_ENABLED=true`.
5. Jalankan `php artisan migrate --force`, aktifkan queue worker permanen, serta cron `php artisan schedule:run` setiap menit.
6. Hapus/nonaktifkan akun demo testing dari database produksi sebelum dibuka untuk publik.
