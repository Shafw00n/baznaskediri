# Audit Ringkas Aplikasi Baznas

## Ringkasan Umum
Aplikasi ini adalah sebuah dashboard internal untuk pengelolaan data Baznas di wilayah Kediri. Implementasinya menggunakan Laravel dengan fitur CRUD untuk data donor, mustahik, muzakis, dan penyaluran dana.

## Fitur Utama
- Login dan manajemen profil user.
- Dashboard statistik untuk muzakis, mustahiks, donasi, dan penyaluran.
- CRUD penuh untuk:
  - Muzaki
  - Mustahik
  - Donasi
  - Penyaluran
- Verifikasi donasi oleh admin.
- Upload bukti file untuk donasi dan penyaluran.

## Alur Routing
`routes/web.php` mendefinisikan:
- `/dashboard` untuk halaman utama (hanya user `auth` dan `verified`).
- `/profile` untuk edit profil dan hapus akun.
- Resource controller untuk `muzakis`, `mustahiks`, `donasis`, dan `penyalurans`.
- Route tambahan `donasis/{donasi}/verify` untuk verifikasi donasi.
- Auth routes disertakan dari `auth.php`.

## Entity dan Model Data
Aplikasi memakai model Eloquent berikut:

- `App\Models\Muzaki`
  - kolom: `nama`, `alamat`, `kontak`, `jenis`
  - relasi: `hasMany(Donasi)`

- `App\Models\Mustahik`
  - kolom: `nama`, `alamat`, `kontak`, `kategori`, `status`
  - relasi: `hasMany(Penyaluran)`

- `App\Models\Donasi`
  - kolom: `muzaki_id`, `jumlah`, `jenis_dana`, `tanggal`, `metode`, `bukti_file`, `verified_by`, `verified_at`, `rejection_reason`
  - konstanta status: `pending`, `approved`, `rejected`
  - relasi: `BelongsTo(Muzaki)`, `BelongsTo(User, 'verified_by')`

- `App\Models\Penyaluran`
  - kolom: `mustahik_id`, `jumlah`, `jenis_bantuan`, `tanggal`, `bukti_file`
  - relasi: `BelongsTo(Mustahik)`

- `App\Models\User`
  - kolom: `name`, `email`, `password`, `role`
  - role: `admin`, `staff`
  - helper: `isAdmin()`, `isStaff()`

## Validasi Request
Validasi ada di `app/Http/Requests`:
- `StoreDonasiRequest`, `UpdateDonasiRequest`
  - `muzaki_id`: wajib ada dan harus ada di tabel `muzakis`
  - `jumlah`: numeric > 0
  - `jenis_dana`: `zakat`, `infaq`, `sedekah`
  - `tanggal`: date
  - `metode`: string optional
  - `bukti_file`: file JPG/JPEG/PNG/PDF max 2MB

- `VerifyDonasiRequest`
  - `decision`: `approved` atau `rejected`
  - `rejection_reason`: wajib jika `rejected`

- `StoreMuzakiRequest`, `UpdateMuzakiRequest`
  - `jenis`: `individu` atau `lembaga`

- `StoreMustahikRequest`, `UpdateMustahikRequest`
  - `kategori`: `fakir`, `miskin`, `lainnya`
  - `status`: `aktif`, `nonaktif`

- `StorePenyaluranRequest`, `UpdatePenyaluranRequest`
  - `mustahik_id`: wajib dan harus ada di tabel `mustahiks`
  - `jumlah`: numeric minimal 0
  - `jenis_bantuan`: string
  - `tanggal`: date
  - `bukti_file`: file JPG/JPEG/PNG/PDF max 2MB

## Kontrol Akses dan Otorisasi
Kebijakan akses dikelola oleh Policy:
- `DonasiPolicy`
  - semua user bisa melihat, membuat, memperbarui donasi
  - hanya admin bisa `verify`, `delete`, `restore`, `forceDelete`
- `MuzakiPolicy`, `MustahikPolicy`, `PenyaluranPolicy`
  - semua user bisa melihat, membuat, memperbarui
  - hanya admin bisa `delete`, `restore`, `forceDelete`

Catatan: Authorization lokal menggunakan method `authorize()` di controller, tetapi request object mengizinkan semua request (`authorize() => true`). Otorisasi sebenarnya terjadi di controller melalui policy.

## Dashboard
`DashboardController@index` menghitung:
- total muzakis
- total mustahiks
- total donasi
- total penyaluran
- donasi bulan ini
- penyaluran bulan ini
- 5 donasi terbaru
- 5 penyaluran terbaru
- grafik donasi dan penyaluran 7 hari terakhir

## Tampilan dan Layout
View penting:
- `resources/views/dashboard.blade.php`
- `resources/views/muzakis/*`
- `resources/views/mustahiks/*`
- `resources/views/donasis/*`
- `resources/views/penyalurans/*`
- `resources/views/profile/*`
- `resources/views/auth/*`
- `resources/views/layouts/app.blade.php`
- `resources/views/components/sidebar.blade.php`

## Sumber Data Hardcode
Beberapa nilai lookup sudah ditentukan langsung dalam kode:
- Jenis donasi: `zakat`, `infaq`, `sedekah`
- Tipe muzaki: `individu`, `lembaga`
- Kategori mustahik: `fakir`, `miskin`, `lainnya`
- Status mustahik: `aktif`, `nonaktif`
- Role user: `admin`, `staff`
- File upload terbatas ke `jpg,jpeg,png,pdf`

Ini berarti jika format atau daftar opsi berubah, harus diperbarui di banyak lokasi kode.

## Perhatian Audit
- Tidak nampak pengelolaan hak akses role yang lebih halus selain `admin` vs `staff`.
- Semua user terotorisasi untuk membuat dan mengedit semua data kecuali penghapusan dan verifikasi tertentu.
- Policy `viewAny`, `view`, `create`, `update` mengembalikan `true` tanpa pengecekan role.
- Verifikasi donasi menggunakan transaksi database untuk mengunci row dan mencegah verifikasi ganda.
- Upload file disimpan di disk `public` pada folder `bukti_donasi` / `bukti_penyaluran`.

## Kesimpulan Singkat
Aplikasi ini utamanya sudah mengimplementasikan CRUD dasar dan dashboard untuk Baznas. Namun kontrol otorisasi dan opsi lookup masih sangat hardcoded, serta logika bisnis terletak pada controller, bukan pada layer domain yang terpisah.

---

Dokumen ini dibuat berdasarkan struktur kode dan file yang ada di repositori saat ini.`