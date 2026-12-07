# SIM BAZNAS Kota Kediri

Sistem Informasi Manajemen BAZNAS Kota Kediri untuk pengelolaan ZIS-DSKL: pendaftaran Muzaki/Mustahik, permohonan bantuan, kas masuk/keluar, asesmen Mustahik, laporan, portal Muzaki UPZ, pembayaran Midtrans, dan notifikasi WhatsApp.

**Dokumen utama:** [`PROJECT_CONTEXT.md`](PROJECT_CONTEXT.md) — kondisi sistem, skema, routing, alur bisnis, dan catatan operasional terbaru.

> `PERENCANAAN_SISTEM_DAN_TIMELINE.md` adalah dokumen perencanaan historis. Status modul di dalamnya sudah tidak berlaku; gunakan `PROJECT_CONTEXT.md` sebagai sumber kebenaran.

## Status Singkat

- Laravel 13 / PHP 8.3+ / MySQL-MariaDB / Vite 8 / Tailwind / Alpine.js.
- RBAC 4 role: `superadmin`, `admin`, `staff`, `muzaki_upz`.
- Midtrans Snap **sandbox** aktif di portal UPZ (`/muzaki-upz/bayar`); webhook, rekonsiliasi, dan refund/chargeback sudah ada.
- Form publik `/public/bayar-zis` belum memakai Snap; opsi `midtrans` di sana masih menjadi celah yang harus diperbaiki.
- WhatsApp memakai Fonnte (API langsung via `WaNotificationService`). Pastikan device di dashboard Fonnte berstatus `connect` dan kuota mencukupi sebelum demo.
- Deployment produksi belum dilakukan; Midtrans produksi masih business review.
- Test terakhir: **55 passed, 139 assertions**.

## Kebutuhan

- PHP 8.3+ (lokal diuji PHP 8.5.13 Laragon)
- Composer
- Node.js + npm
- MySQL/MariaDB
- Queue worker untuk WhatsApp
- Scheduler untuk rekonsiliasi Midtrans dan ucapan ulang tahun

## Menjalankan Lokal

```powershell
composer install
npm install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Terminal terpisah:

```powershell
php artisan queue:work --tries=3 --timeout=90 --sleep=2
php artisan schedule:work
```

Atau jalankan server + tunnel ngrok + queue sekaligus:

```powershell
npm run demo
```

`npm run demo` tidak menjalankan scheduler. Jalankan `php artisan schedule:work` terpisah.

## Integrasi Eksternal

### Midtrans

Isi di `.env`:

```dotenv
MIDTRANS_MERCHANT_ID=
MIDTRANS_CLIENT_KEY=
MIDTRANS_SERVER_KEY=
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_EXPIRY_MINUTES=15
```

Notification URL Midtrans:

```text
https://{domain-atau-tunnel}/midtrans/notification
```

Untuk tunnel, URL berubah setiap restart. Perbarui di dashboard Midtrans sebelum menguji pembayaran.

Jangan memakai kunci atau saldo produksi untuk demo. Kunci produksi yang pernah terekspos harus dirotasi sebelum go-live.

### WhatsApp (Fonnte)

Isi di `.env`:

```dotenv
FONNTE_URL=https://api.fonnte.com/send
FONNTE_TOKEN=
WA_NOTIF_ENABLED=true
```

Pastikan device WhatsApp di dashboard Fonnte berstatus `connect` dan kuota pesan mencukupi; kegagalan pengiriman dicatat di log Laravel (`storage/logs/laravel.log`) dan kolom `wa_error`.

## Perintah Berguna

```powershell
php artisan test --compact
php artisan view:cache
npm run build
php artisan midtrans:reconcile
php artisan wa:birthday-wishes
php artisan route:list
```

## Struktur Singkat

- `app/Http/Controllers/Public` — halaman publik (bayar ZIS, registrasi, permohonan).
- `app/Http/Controllers/MuzakiUpz` — portal UPZ dan pembayaran Midtrans.
- `app/Http/Controllers/Admin` — verifikasi registrasi, permohonan, batch kas masuk, CMS.
- `app/Services` — logika donasi, import/export, file, audit, WhatsApp.
- `app/Jobs/SendWhatsAppMessage.php` — pengiriman WA via queue.
- `app/Console/Commands/ReconcileMidtransPayments.php` — sinkronisasi pembayaran.
- `routes/public.php`, `routes/muzaki-upz.php`, `routes/web.php`, `routes/transaksi.php`.

## Checklist Sebelum Produksi

- Backup database dan file privat.
- Cek duplikat NIK Mustahik sebelum migrasi unique.
- Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain`.
- Rotasi kunci Midtrans produksi dan set `MIDTRANS_IS_PRODUCTION=true` setelah review disetujui.
- Set notification URL produksi dan pastikan HTTPS valid.
- Top-up Wablas, aktifkan `WA_NOTIF_ENABLED`, dan pastikan device tidak disconnect.
- Jalankan queue worker permanen dan cron `php artisan schedule:run` tiap menit.
- Uji pembayaran nominal kecil, refund, webhook, dan akses file privat.
- Hapus akun testing/data dummy dari database produksi.

Detail lengkap ada di [`PROJECT_CONTEXT.md`](PROJECT_CONTEXT.md).
