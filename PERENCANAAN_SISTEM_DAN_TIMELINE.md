# RENCANA PENGEMBANGAN, USE CASE SISTEM & TIMELINE IMPLEMENTASI
## SISTEM INFORMASI MANAJEMEN BAZNAS KOTA KEDIRI (SIM BAZNAS)

> **Dokumen Resmi Perencanaan Sistem, Analisis Use Case, dan Roadmap Implementasi**  
> **Konteks:** Proyek Tugas Akhir (Skripsi) Mahasiswa Penerima Beasiswa IUB (Satu Keluarga Satu Sarjana) BAZNAS Kota Kediri  
> **Stakeholder Terlibat:** BAZNAS Kota Kediri, Dinas Komunikasi dan Informatika (Diskominfo) Kota Kediri, Badan Kepegawaian dan Pengembangan Sumber Daya Manusia (BKPSDM) Kota Kediri, dan Unit Pengumpul Zakat (UPZ) se-Kota Kediri  
> **Versi Dokumen:** 1.0 (Oktober 2026)

---

## DAFTAR ISI
1. [Gambaran Garis Besar Sistem (Current State & Status "Setengah Jadi")](#1-gambaran-garis-besar-sistem)
2. [Arsitektur & Status Modul Sistem Saat Ini](#2-arsitektur--status-modul-sistem-saat-ini)
3. [Analisis Aktor & Use Case Sistem](#3-analisis-aktor--use-case-sistem)
   - 3.1 Identifikasi Aktor
   - 3.2 Diagram Use Case Global (Mermaid)
   - 3.3 Matriks & Spesifikasi Detail Use Case
   - 3.4 Skenario Interaksi Kritis (End-to-End)
4. [Timeline Implementasi Roadmap (Tabel Kotak-Kotak / Gantt Table)](#4-timeline-implementasi-roadmap)
   - 4.1 Master Timeline Matrix (Gantt Visual Bulanan & Mingguan)
   - 4.2 Matriks Tanggung Jawab & Deliverables Kunci
5. [Rencana Tindak Lanjut Detail Sesuai Arahan Klien](#5-rencana-tindak-lanjut-detail-sesuai-arahan-klien)
   - 5.1 Tahap 1: Pengujian Internal Tipis-Tipis & Bug Fixing (November M2–M3)
   - 5.2 Tahap 2: Pemantapan Fitur & Pesan Ucapan Terima Kasih (November M4)
   - 5.3 Tahap 3: Presentasi & Deployment Server Diskominfo (Desember M1)
   - 5.4 Tahap 4: Koordinasi Data Muzaki ASN BAZNAS-Diskominfo-BKPSDM (Desember M2–M3)
   - 5.5 Tahap 5: Implementasi & Bimtek UPZ (Desember M4 – Januari M1)
   - 5.6 Tahap 6: Pemantauan Performa & Fitur Nilai Tambah Sidang TA (Januari – Maret)
   - 5.7 Tahap 7: Evaluasi Akhir & Kesiapan Sidang Tugas Akhir (Maret – Selesai)
6. [Katalog Fitur Nilai Tambah (Nilai Plus Sidang Tugas Akhir)](#6-katalog-fitur-nilai-tambah-nilai-plus-sidang-tugas-akhir)
7. [Catatan Integritas & Kontribusi Penerima Beasiswa IUB](#7-catatan-integritas--kontribusi-penerima-beasiswa-iub)

---

## 1. GAMBARAN GARIS BESAR SISTEM

### 1.1 Latar Belakang & Tujuan
**SIM BAZNAS Kota Kediri** adalah platform terintegrasi yang dibangun untuk mendigitalkan seluruh siklus pengelolaan Zakat, Infaq, Sedekah, dan Dana Sosial Keagamaan Lainnya (ZIS-DSKL) di wilayah Kota Kediri. Sistem ini menghubungkan masyarakat umum, Aparatur Sipil Negara (ASN), pengurus UPZ (Unit Pengumpul Zakat di tingkat dinas, instansi, kecamatan, kelurahan, dan masjid), staf amil pelaksana, hingga pimpinan BAZNAS dalam satu ekosistem data yang transparan, akuntabel, dan auditable.

Tujuan utama dari sistem ini meliputi:
1. **Peningkatan Akuntabilitas ZIS:** Menjamin setiap rupiah donasi tercatat, diverifikasi dengan pengamanan transaksi (*concurrency safe*), dan disalurkan sesuai syariat 8 Asnaf.
2. **Efisiensi Pelayanan Publik:** Masyarakat dapat mendaftar mandiri, membayar ZIS online dengan kuitansi resmi, serta mengajukan permohonan bantuan mustahik secara transparan tanpa birokrasi berbelit.
3. **Integrasi Data Muzaki ASN Pemkot Kediri:** Membuka kolaborasi data bersama Diskominfo dan BKPSDM agar potensi zakat profesi ASN Kota Kediri terhimpun secara akurat dan terpantau berkala.
4. **Pemberdayaan UPZ:** Memberikan portal kerja digital bagi UPZ untuk mengelola muzaki binaan dan melaporkan setoran secara mudah.
5. **Karya Nyata Penerima Beasiswa IUB:** Menjadi artefak pembuktian bahwa penerima Beasiswa Satu Keluarga Satu Sarjana (IUB) dari BAZNAS Kota Kediri mampu memberikan kontribusi teknologi yang nyata bagi lembaga dan daerah sebelum menempuh sidang kelulusan.

---

### 1.2 Mengapa Disebut "Masih Setengah Jadi"? (Kondisi Riil Saat Ini)
Secara arsitektural dan pondasi kode, aplikasi telah memiliki kerangka kerja yang sangat solid (Laravel 13, RBAC 4 role, relasi database lengkap, PDF generator, and CSV migrator). Namun, sistem ini dikategorikan **"setengah jadi" dalam konteks operasional lapangan dan integrasi institusi** karena:

| Area Sistem | Kondisi Saat Ini | Mengapa Belum 100% Siap Operasional? |
|---|---|---|
| **Notifikasi Terima Kasih Donasi** | Service backend (`WaNotificationService.php`) sudah ada, namun statusnya masih **HOLD** (`WA_NOTIF_ENABLED=false`). | Belum dihubungkan ke trigger otomatis pasca-verifikasi donasi/pembayaran, nomor sender Fonnte resmi BAZNAS belum dikonfigurasi, dan template pesan resmi belum difinalisasi bersama klien. |
| **Data Muzaki ASN Kota Kediri** | Fitur master Muzaki saat ini baru mengandalkan input manual dan impor CSV lokal. | Belum ada sambungan integrasi/format baku dengan database BKPSDM dan Diskominfo Kota Kediri mengenai daftar pegawai dan potongan zakat ASN. |
| **Kesiapan Server Staging/Production** | Sistem masih berjalan di lingkungan lokal Laragon (`localhost`). | Belum di-deploy ke server resmi Pemkot/BAZNAS yang dikelola Diskominfo Kota Kediri beserta konfigurasi SSL, domain resmi, dan cron job. |
| **Uji Beban & Batas Sistem (Limit Testing)** | Form publik dan portal UPZ belum pernah diuji secara serentak oleh puluhan UPZ. | Perlu dilakukan uji kapasitas upload bukti transfer, stabilitas download PDF massal, limitasi file upload permohonan, dan uji keamanan data pribadi (NIK/KK). |
| **Rekonsiliasi Harian Kas (Closing Kas)** | Logika hitung saldo awal-akhir sudah tersedia di controller (`KasKeluarController@closing`). | Belum memiliki antarmuka (UI Modal/Halaman Berita Acara) yang memudahkan staf keuangan menekan tombol closing harian langsung dari dashboard. |

---

## 2. ARSITEKTUR & STATUS MODUL SISTEM SAAT INI

```mermaid
graph TD
    subgraph Portal Publik & Donatur
        LP[Landing Page Beranda & CMS]
        BZ[Bayar ZIS Online + Bukti Bayar]
        RM[Pendaftaran Mandiri Muzaki/Mustahik]
        PB[Pengajuan Bantuan Mustahik Online]
        TR[Tracking Tiket Registrasi & Permohonan]
    end

    subgraph Portal Khusus UPZ / Muzaki ASN
        UPZ_LOGIN[Portal Login Muzaki UPZ]
        UPZ_DASH[Dashboard Saldo & Riwayat ZIS]
        UPZ_PAY[Setor ZIS Online UPZ]
        UPZ_KUITANSI[Unduh Kuitansi Bukti Setor]
    end

    subgraph Backoffice Amil BAZNAS
        AUTH[Autentikasi Breeze + RBAC]
        KM[Kas Masuk: Verifikasi Donasi + Pessimistic Lock]
        KK[Kas Keluar: Cek Saldo Real-Time + SPJ/Kwitansi PDF]
        VERIF_REG[Verifikasi Registrasi -> Auto Create Master]
        VERIF_REQ[Verifikasi Permohonan -> Konversi Mustahik]
        MST_MZ[Master Muzaki + Import/Export CSV]
        MST_MS[Master Mustahik + Asesmen Desil Lapangan]
        RPT[Laporan Terpadu Kas & Grafik Bulanan]
        AMIL_MGT[Manajemen Staf Amil & Hak Akses]
    end

    subgraph Integrasi Eksternal & Rencana
        FONNTE[Gateway WA Fonnte - Pesan Terima Kasih]
        DISKOMINFO[Server BAZNAS di Diskominfo Kediri]
        BKPSDM[Data Muzaki ASN BKPSDM]
    end

    BZ -->|Status Approved/Pending| KM
    KM -.->|Trigger Notifikasi WA| FONNTE
    PB -->|Upload Berkas SKTM/KTP| VERIF_REQ
    RM -->|Generate Kode REG| VERIF_REG
    VERIF_REQ -->|Approved| MST_MS
    VERIF_REG -->|Approved| MST_MZ
    MST_MS -->|Penerima Manfaat| KK
    UPZ_PAY -->|Setoran Terverifikasi| KM
    KM -->|Mutasi Saldo| RPT
    KK -->|Mutasi Saldo| RPT

    DISKOMINFO -.->|Hosting & Server Hosting| Backoffice Amil BAZNAS
    BKPSDM -.->|Sinkronisasi Data ASN| MST_MZ
```

### Matriks Kesiapan Modul (Feature Readiness Scorecard)

| ID Modul | Nama Modul / Fitur | Kategori | Persentase Selesai | Status Kesiapan | Catatan & Rencana Penyelesaian |
|---|---|---|:---:|:---:|---|
| **MOD-01** | Landing Page Publik, Edukasi & Kalkulator Zakat | Front Office | 95% | **Production Ready** | Teks CMS, visi-misi, statistik riil berjalan lancar. |
| **MOD-02** | Pembayaran ZIS Online Publik (`/public/bayar-zis`) | Front Office | 90% | **Selesai (Perlu Uji)** | Form bayar, unggah bukti transfer, hitung nominal. |
| **MOD-03** | Pendaftaran Mandiri Muzaki & Mustahik | Front Office | 90% | **Production Ready** | Pilihan perseorangan/lembaga, tracking kode `REG-...`. |
| **MOD-04** | Pengajuan Bantuan Mustahik (`/public/permohonan`) | Front Office | 85% | **Selesai (Perlu Uji)** | Upload multi-dokumen (KTP, KK, SKTM), tracking `PRQ-...`. |
| **MOD-05** | Portal Khusus Muzaki UPZ (`/muzaki-upz`) | Portal Mitra | 85% | **Selesai (Perlu Bimtek)** | Login, dashboard mutasi, kuitansi digital donatur UPZ. |
| **MOD-06** | Kas Masuk (Penerimaan ZIS & Donasi) | Backoffice | 90% | **Production Ready** | Verifikasi berjenjang dengan *pessimistic lock*. |
| **MOD-07** | Kas Keluar (Penyaluran Bantuan & Dana) | Backoffice | 95% | **Production Ready** | Proteksi saldo kas (`InsufficientBalanceException`), cetak PDF SPJ & Kwitansi QR. |
| **MOD-08** | Verifikasi & Konversi Registrasi / Permohonan | Backoffice | 90% | **Production Ready** | Konversi otomatis data JSON pemohon menjadi record master. |
| **MOD-09** | Asesmen Lapangan Mustahik (Desil Kemiskinan) | Backoffice | 85% | **Production Ready** | Form penilaian desil, unggah berkas survei rumah. |
| **MOD-10** | Laporan Keuangan ZIS & Rekapitulasi Kas | Backoffice | 85% | **Production Ready** | Rekap kas masuk-keluar, grafik bulanan, export CSV UTF-8 BOM. |
| **MOD-11** | Notifikasi WA Ucapan Terima Kasih (Fonnte) | Integrasi | 40% | **Setengah Jadi (Fokus Nov M4)** | Logic service siap, butuh webhook/event trigger & token aktif. |
| **MOD-12** | Integrasi Data Muzaki ASN (BKPSDM) | Integrasi | 15% | **Rencana (Fokus Des M2-M3)** | Menunggu koordinasi trilateral BAZNAS-Diskominfo-BKPSDM. |
| **MOD-13** | UI Rekonsiliasi Harian Kas (Closing Kas) | Backoffice | 50% | **Setengah Jadi** | Backend method siap, perlu penyempurnaan UI modal closing. |

---

## 3. ANALISIS AKTOR & USE CASE SISTEM

### 3.1 Identifikasi Aktor Sistem
Sistem ini memfasilitasi 8 entitas aktor (manusia dan sistem luar):

1. **Muzaki Publik (Masyarakat Umum):** Donatur non-ASN yang menyalurkan zakat maal, zakat fitrah, infaq, sedekah, fidyah, atau DSKL secara mandiri.
2. **Muzaki UPZ / ASN Pemkot Kediri:** Pegawai ASN di lingkungan Pemkot Kediri atau anggota UPZ yang memiliki akun personal untuk memantau pemotongan/pembayaran zakatnya dan mengunduh kuitansi resmi.
3. **Mustahik / Pemohon Bantuan:** Warga kurang mampu di Kota Kediri yang mengajukan bantuan konsumtif/produktif dan memantau status validasi berkasnya secara transparan.
4. **Pengurus UPZ (Unit Pengumpul Zakat):** Petugas UPZ instansi, OPD, atau kelurahan yang merekap dan menyetorkan ZIS kelompoknya ke BAZNAS Kota Kediri.
5. **Staf Amil Operasional (Staff Backoffice):** Petugas kantor BAZNAS yang menginput donasi konvensional (kasir meja), memverifikasi berkas mustahik, melakukan survei desil, dan menyiapkan draf penyaluran.
6. **Verifikator / Pimpinan BAZNAS (Admin Keuangan):** Pimpinan atau kabid keuangan yang memiliki wewenang menyetujui (*approval*) kas masuk, merilis pencairan kas keluar, dan memvalidasi closing kas harian.
7. **Super Admin (Admin TI):** Pengelola teknis sistem (pengembang/staf TI Diskominfo-BAZNAS) yang mengelola akun amil, permission matrix, backup database, dan CMS landing page.
8. **Sistem Luar (Diskominfo Server, BKPSDM API/Data, Fonnte WA Gateway):** Penyedia infrastruktur server, sumber data pegawai ASN, dan gateway transmisi notifikasi WhatsApp.

---

### 3.2 Diagram Use Case Global

```mermaid
%%{init: {'theme': 'neutral'}}%%
flowchart LR
    %% Actors
    subgraph Aktor Publik & Mitra
        Muzaki["fa:fa-user Muzaki Publik"]
        Mustahik["fa:fa-hand-holding-heart Mustahik / Pemohon"]
        MuzakiUPZ["fa:fa-id-badge Muzaki UPZ / ASN"]
        PengurusUPZ["fa:fa-users Pengurus UPZ Instansi"]
    end

    subgraph Aktor Internal BAZNAS
        Staff["fa:fa-user-tie Staf Amil"]
        Admin["fa:fa-user-shield Pimpinan / Verifikator"]
        SuperAdmin["fa:fa-laptop-code Super Admin"]
    end

    subgraph Aktor Eksternal
        WA["fa:fa-comment-dots Gateway WA Fonnte"]
        BKPSDM_Sys["fa:fa-database Server BKPSDM / Diskominfo"]
    end

    %% Use Cases
    subgraph SIM BAZNAS Kota Kediri
        UC1([UC-01: Bayar ZIS Online & Unduh Bukti])
        UC2([UC-02: Registrasi Mandiri & Tracking Tiket])
        UC3([UC-03: Ajukan Permohonan Bantuan & Upload Berkas])
        UC4([UC-04: Login & Cek Riwayat Potongan ZIS UPZ])
        UC5([UC-05: Setor ZIS Kolektif & Cetak Kuitansi])
        UC6([UC-06: Input & Verifikasi Kas Masuk ZIS])
        UC7([UC-07: Trigger Pesan Ucapan Terima Kasih WA])
        UC8([UC-08: Verifikasi & Asesmen Desil Mustahik])
        UC9([UC-09: Penyaluran Kas Keluar & Cetak SPJ/Kwitansi])
        UC10([UC-10: Closing Kas Harian & Rekonsiliasi])
        UC11([UC-11: Tarik Laporan Keuangan & Audit Log])
        UC12([UC-12: Kelola Staf Amil & Hak Akses])
        UC13([UC-13: Sinkronisasi/Impor Data Muzaki ASN])
        UC14([UC-14: Kelola Konten CMS Landing Page])
    end

    %% Relationships
    Muzaki --> UC1
    Muzaki --> UC2
    Mustahik --> UC2
    Mustahik --> UC3

    MuzakiUPZ --> UC4
    PengurusUPZ --> UC4
    PengurusUPZ --> UC5

    Staff --> UC6
    Staff --> UC8
    Staff --> UC9
    Staff --> UC11

    Admin --> UC6
    Admin --> UC8
    Admin --> UC9
    Admin --> UC10
    Admin --> UC11

    SuperAdmin --> UC12
    SuperAdmin --> UC14
    SuperAdmin --> UC13

    UC6 -.->|Include saat Approved| UC7
    UC7 --> WA
    UC13 <--> BKPSDM_Sys
```

---

### 3.3 Matriks & Spesifikasi Detail Use Case

| ID Use Case | Nama Use Case | Aktor Terlibat | Deskripsi Alur & Syarat Sistem | Output / Hasil | Status Saat Ini |
|---|---|---|---|---|:---:|
| **UC-01** | Bayar ZIS Online Mandiri | Muzaki Publik | Muzaki memilih jenis dana (Zakat Maal/Fitrah/Infaq/DSKL), mengisi nominal (min. Rp 5.000), memasukkan data/anonim, memilih metode bayar, dan mengunggah bukti transfer. | Tercatat di database `donasis`, kode referensi pembayaran, halaman sukses cetak ringkasan. | **Selesai (Perlu Tes Tipis-Tipis)** |
| **UC-02** | Registrasi Mandiri Publik | Muzaki, Mustahik | Warga mendaftarkan profil pribadi/lembaga dengan input NIK dan kelengkapan identitas tanpa login untuk mendapatkan nomor induk BAZNAS. | Diterbitkan kode registrasi unik `REG-YYYYMMDD-XXXXXXXX`, masuk antrean verifikasi admin. | **Production Ready** |
| **UC-03** | Pengajuan Bantuan Mustahik | Mustahik Publik | Warga kurang mampu memilih program bantuan (Kediri Pintar, Sehat, Makmur, Peduli, Taqwa), menginput NIK, mengunggah berkas SKTM, KTP, KK. | Diterbitkan tiket pelacakan `PRQ-YYYYMMDD-XXXXXXXXXXXXXXXX`, berkas tersimpan aman di disk privat. | **Selesai (Perlu Wiring Rute)** |
| **UC-04** | Akses Portal Muzaki UPZ | Muzaki UPZ, ASN | ASN atau anggota UPZ login dengan email/no hp untuk melihat akumulasi zakat yang telah dipotong/disetorkan instansinya. | Tampilan dashboard grafik kontribusi pribadi, tabel riwayat setoran, dan link download kuitansi per transaksi. | **Production Ready** |
| **UC-05** | Setor ZIS UPZ Kolektif | Pengurus UPZ | Pengurus UPZ mengunggah bukti setor ZIS kolektif instansi dan memasukkan rincian jenis dana yang disetorkan. | Data kas masuk berstatus pending menunggu validasi amil BAZNAS. | **Selesai (Perlu Bimtek)** |
| **UC-06** | Verifikasi Kas Masuk | Staf Amil, Admin | Amil meneliti kesesuaian mutasi bank dengan bukti setor. Admin menekan tombol Verifikasi menggunakan mekanisme *Pessimistic Locking*. | Status donasi berubah menjadi `approved`, saldo kas bertambah secara real-time. | **Production Ready** |
| **UC-07** | Pengiriman Pesan Terima Kasih Otomatis | Sistem, Gateway WA | Sistem memicu event saat donasi berstatus `approved` untuk mengirim WhatsApp ucapan terima kasih beserta rincian dana via Fonnte. | Pesan WhatsApp resmi terkirim ke nomor donatur; log status tercatat di server. | **Setengah Jadi (Target Nov M4)** |
| **UC-08** | Asesmen & Verifikasi Mustahik | Staf Amil, Admin | Amil melakukan verifikasi berkas permohonan, survei lapangan, pengisian desil kemiskinan (1–10), dan konversi menjadi mustahik master. | Data pemohon resmi menjadi Mustahik terdaftar dan siap menerima alokasi program bantuan. | **Production Ready** |
| **UC-09** | Penyaluran Bantuan & Cetak SPJ | Staf Amil, Admin | Input pengajuan penyaluran kepada mustahik tertentu. Sistem memvalidasi ketersediaan saldo kas. Jika lolos, diterbitkan SPJ dan Kwitansi resmi. | Terbit dokumen PDF SPJ & Kwitansi ber-QR Code verifikasi, saldo kas berkurang otomatis. | **Production Ready** |
| **UC-10** | Rekonsiliasi & Closing Kas Harian | Admin Keuangan | Menghitung akumulasi penerimaan, penyaluran, dan menetapkan saldo kas penutupan harian untuk mencegah selisih buku dan kas fisik. | Data rekonsiliasi kas harian terkunci; riwayat audit transaksi harian dibekukan. | **Setengah Jadi (Perlu UI Modal)** |
| **UC-11** | Rekapitulasi Laporan Keuangan | Staf Amil, Admin, Pimpinan | Filter laporan berdasarkan rentang tanggal, jenis dana (Zakat/Infaq/DSKL), asnaf penerima, dan ekspor ke format CSV berstandar audit. | Berkas CSV rekapitulasi keuangan dan grafik tren performa ZIS BAZNAS Kota Kediri. | **Production Ready** |
| **UC-12** | Manajemen Amil & Permission RBAC | Super Admin | Superadmin membuat akun amil baru, menentukan tipe amil (`baznas` atau `upz`), dan mengatur izin spesifik per modul. | Akun staf aktif dengan hak akses terkendali dan terlacak pada `audit_logs`. | **Production Ready** |
| **UC-13** | Integrasi & Impor Data Muzaki ASN | Super Admin, Diskominfo, BKPSDM | Sistem menerima dataset Muzaki ASN Kota Kediri dari BKPSDM, mengecek duplikasi NIK/NIP, dan menyinkronkan data donatur ASN secara periodik. | Basis data Muzaki ASN terupdate otomatis tanpa input manual satu per satu. | **Rencana (Target Des M2-M3)** |
| **UC-14** | Manajemen Konten Landing Page (CMS) | Super Admin | Mengubah informasi berita, pengumuman, visi-misi, dan rekening bank resmi BAZNAS yang tampil di muka website publik. | Perubahan teks dan gambar tayang seketika di portal publik BAZNAS. | **Production Ready** |

---

### 3.4 Skenario Interaksi Kritis (End-to-End)

#### Skenario A: Siklus Kas Masuk & Trigger Pesan Ucapan Terima Kasih (Fokus Rilis Akhir November)
1. **Inisiasi:** Donatur (Muzaki) membayar via transfer bank dan mengunggah bukti di form `/public/bayar-zis` atau Pengurus UPZ menyetorkan dana kolektif di portal UPZ.
2. **Pencatatan:** Sistem menyimpan record donasi dengan status `pending` dan mengunggah bukti ke storage terproteksi (`storage/app/private/bukti_donasi`).
3. **Notifikasi Masuk:** Sistem menembakkan `DonasiPendingNotification` ke database internal para Admin BAZNAS.
4. **Verifikasi Amil:** Admin membuka menu Kas Masuk, mencocokkan nominal dengan mutasi rekening koran, lalu menekan tombol **"Verifikasi / Setujui"**.
5. **Eksekusi Transaksi:** Sistem menjalankan database transaction dengan `lockForUpdate()`, mengubah status menjadi `approved`, mengisi `verified_by` dan `verified_at`, serta mengupdate agregat saldo kas.
6. **Trigger Ucapan Terima Kasih (Nov M4 Target):**
   - Sistem memanggil `WaNotificationService::sendDonationThanks($phone, $nama, $jumlah, $jenisDana)`.
   - Gateway Fonnte mengirim pesan WhatsApp resmi bersahabat:  
     *"Assalamu'alaikum Bapak/Ibu [Nama]. Terima kasih telah menunaikan ZIS di BAZNAS Kota Kediri sebesar Rp [Jumlah] ([Jenis Dana]). Semoga menjadi pembersih harta dan amal jariyah yang barokah. Kuitansi digital dapat diunduh pada tautan resmi berikut..."*
   - Jika donatur tidak memiliki WhatsApp, sistem menyediakan tombol cetak kuitansi PDF instan.

#### Skenario B: Permohonan Bantuan -> Verifikasi Berkas -> Penyaluran Kas Keluar (Cetak SPJ)
1. **Pengajuan:** Warga mengajukan bantuan melalui `/public/permohonan`, mengunggah KTP, KK, dan SKTM dari kelurahan.
2. **Verifikasi Administrasi:** Staf amil meninjau berkas di menu `/permohonans`. Jika lengkap, status diubah menjadi `verified`.
3. **Asesmen Lapangan:** Staf amil mendatangi rumah pemohon, mengisi skor desil kemiskinan pada modul `/mustahiks/{id}/assessment`, dan melampirkan foto kondisi rumah.
4. **Konversi Mustahik:** Admin mengonversi permohonan menjadi Mustahik tetap melalui tombol `convert`.
5. **Pencairan Dana (Kas Keluar):** Staf menginput penyaluran kas keluar di `/transaksi/kas-keluar`. Sistem mengecek `availableBalance`. Jika saldo zakat mencukupi, transaksi disimpan.
6. **Penerbitan Berkas Legal:** Sistem men-generate dokumen resmi:
   - **Surat Pertanggungjawaban (SPJ):** Lengkap dengan tanda tangan digital amil dan terbilang nominal.
   - **Kwitansi Penyerahan Bantuan:** Dilengkapi QR Code verifikasi keaslian dokumen.

---

## 4. TIMELINE IMPLEMENTASI ROADMAP

Timeline di bawah ini disusun secara khusus mengadopsi 7 poin arahan klien BAZNAS Kota Kediri dan dipadukan dengan kesiapan teknis Tugas Akhir mahasiswa.

### 4.1 Master Timeline Matrix (Gantt Visual Bulanan & Mingguan)

> **Keterangan Simbol Kotak Status:**  
> `[████]` = Tahap Pengerjaan Utama / Fokus Eksekusi  
> `[▓▓▓▓]` = Uji Coba, Verifikasi, & Koordinasi Bersama Mitra (Diskominfo/BKPSDM/UPZ)  
> `[░░░░]` = Pemantauan Berkelanjutan (Monitoring & Refinement)  
> `[====]` = Periode Finalisasi, Penyusunan Laporan & Sidang Tugas Akhir  

| No | Rencana Kerja & Milestone Utama | Target Waktu | Nov M2 | Nov M3 | Nov M4 | Des M1 | Des M2-3 | Des M4-Jan M1 | Jan-Feb | Mar | Output Utama (Deliverable) |
|:---:|---|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| **1** | **Penyelesaian Sistem Inti & Tes Tipis-Tipis Internal** *(Cek error, validasi form, perbaikan bug)* | Nov M2 – M3 | `[████]` | `[████]` | `[    ]` | `[    ]` | `[    ]` | `[    ]` | `[    ]` | `[    ]` | Bug report internal bersih, flow permohonan & kas keluar zero error. |
| **2** | **Pemantapan Fitur (Fix) & Pesan Ucapan Terima Kasih** *(Integrasi Fonnte WA + template kuitansi)* | Nov M4 (Akhir) | `[    ]` | `[    ]` | `[████]` | `[    ]` | `[    ]` | `[    ]` | `[    ]` | `[    ]` | Notifikasi WA aktif pasca-verifikasi donasi, modul kuitansi digital 100% fix. |
| **3** | **Presentasi & Pemasangan Sistem ke Server Diskominfo** *(Deploy server BAZNAS, setup database & domain)* | Des M1 (Awal) | `[    ]` | `[    ]` | `[    ]` | `[████]` | `[    ]` | `[    ]` | `[    ]` | `[    ]` | Aplikasi live di server BAZNAS/Diskominfo, presentasi resmi ke tim teknis Diskominfo. |
| **4** | **Rapat Koordinasi BAZNAS, Diskominfo & BKPSDM** *(Kesepakatan data Muzaki ASN Pemkot Kediri)* | Des M2 – M3 | `[    ]` | `[    ]` | `[    ]` | `[    ]` | `[▓▓▓▓]` | `[    ]` | `[    ]` | `[    ]` | Notula kesepakatan format data ASN, skema import/API data Muzaki ASN. |
| **5** | **Implementasi & Bimtek Pengurus UPZ se-Kota Kediri** *(Uji coba lapangan, tes error & limit bersama UPZ)* | Des M4 – Jan M1 | `[    ]` | `[    ]` | `[    ]` | `[    ]` | `[    ]` | `[▓▓▓▓]` | `[    ]` | `[    ]` | Buku panduan pengguna UPZ, hasil UAT/limit testing dari puluhan UPZ. |
| **6** | **Cek Performa & Penambahan Fitur Nilai Tambah TA** *(Monitoring beban server, tambah fitur analitik skripsi)* | Jan – Mar | `[    ]` | `[    ]` | `[    ]` | `[    ]` | `[    ]` | `[    ]` | `[████]` | `[░░░░]` | Fitur nilai tambah skripsi selesai (Export PSAK 109, Dashboard OPD, Closing UI). |
| **7** | **Cek Ulang & Kesiapan Sidang Tugas Akhir (TA)** *(Code freeze, buku skripsi, simulasi presentasi sidang)* | Maret – Selesai | `[    ]` | `[    ]` | `[    ]` | `[    ]` | `[    ]` | `[    ]` | `[    ]` | `[====]` | Berkas pengujian sistem lengkap, slide presentasi sidang, siap wisuda. |

---

### 4.2 Matriks Tanggung Jawab & Deliverables Kunci

| Periode | Poin Arahan Klien | Fokus Utama Pengembang (Mahasiswa) | Keterlibatan Pihak BAZNAS | Keterlibatan Mitra Luar | Dokumen / Artefak yang Dihasilkan |
|---|---|---|---|---|---|
| **Nov M2–M3** | Poin 1 (Tes Tipis-Tipis Internal) | Fix validasi, sanitasi input, test limit unggah berkas, uji saldo kas. | Amil internal mencoba simulasi input kas masuk & permohonan. | - | Log Pengujian Internal & Daftar Perbaikan Bug (*Issue Tracker*). |
| **Nov M4** | Poin 2 (Pesan Terima Kasih Fix) | Sambungkan `WaNotificationService` ke event verifikasi donasi & testing sandbox Fonnte. | Menyiapkan nomor WA resmi BAZNAS & menyetujui draf redaksi pesan. | Fonnte API Provider | Modul Notifikasi WA Aktif & Panduan Konfigurasi Token `.env`. |
| **Des M1** | Poin 3 (Presentasi & Pasang di Server) | Menyiapkan script migrasi database, dump data awal, panduan deployment Nginx/Apache. | Mendampingi mahasiswa presentasi di hadapan Diskominfo. | Tim Jaringan & Data Center Diskominfo Kota Kediri | Berita Acara Pemasangan Aplikasi di Server Diskominfo. |
| **Des M2–M3** | Poin 4 (Rakor BAZNAS, Kominfo, BKPSDM) | Merancang format tabel/skema impor data Muzaki ASN berbasis NIP/NIK & instansi. | Pimpinan BAZNAS memimpin audiensi bersama kepala dinas terkait. | Pejabat BKPSDM & Diskominfo Pemkot Kediri | Kesepakatan Format Kolaborasi Data Muzaki ASN Kediri. |
| **Des M4–Jan M1** | Poin 5 (Implementasi & Bimtek UPZ) | Menyusun Buku Panduan Pengguna (User Manual) portal UPZ & mendampingi teknis bimtek. | Menyelenggarakan acara Bimtek resmi mengundang perwakilan UPZ. | Pengurus UPZ Dinas, Instansi, Sekolah, dan Kelurahan | Berita Acara UAT (*User Acceptance Testing*) & Feedback Pengguna UPZ. |
| **Jan–Mar** | Poin 6 (Cek Performa & Fitur Tambahan) | Optimasi query database, tambah fitur nilai plus (PSAK 109, closing kas UI, matriks kepatuhan). | Mengevaluasi kemanfaatan fitur baru dalam operasional harian. | Dosen Pembimbing Tugas Akhir | Kode Fitur Tambahan & Draf Bab IV-V Laporan Tugas Akhir. |
| **Maret–Akhir** | Poin 7 (Cek Ulang & Siap Sidang) | Pengujian Blackbox komprehensif, persiapan demo sidang live, pembuatan video demo cadangan. | Memberikan Surat Keterangan Implementasi & Rekomendasi BAZNAS. | Dosen Penguji Sidang Skripsi | Buku Laporan Skripsi Lengkap, Sertifikat Kontribusi Beasiswa IUB. |

---

## 5. RENCANA TINDAK LANJUT DETAIL SESUAI ARAHAN KLIEN

### 5.1 Tahap 1: Pengujian Internal Tipis-Tipis & Bug Fixing (November M2–M3)
*Target: Menghilangkan error fundamental dan memastikan logika bisnis tidak ada yang cacat sebelum dilihat pihak eksternal.*
- [ ] **Validasi Form Permohonan Publik:** Memastikan routing publik permohonan bantuan sudah aktif di `routes/public.php` dan file SKTM/KTP hanya menerima ekstensi yang diizinkan (PDF/JPG/PNG max 2MB).
- [ ] **Uji Concurrency Kas Masuk:** Menjalankan skenario verifikasi donasi simultan untuk memastikan `lockForUpdate` bekerja sempurna dan tidak terjadi duplikasi saldo.
- [ ] **Uji Saldo Kas Keluar (Penyaluran):** Memvalidasi bahwa jika pengeluaran melebihi saldo kas yang tersedia, sistem memblokir pencairan dengan peringatan yang ramah dan jelas.
- [ ] **Uji Download Dokumen:** Memastikan cetak SPJ PDF dan Kwitansi kas keluar dapat digenerate secara mulus tanpa memory limit di engine DomPDF.

### 5.2 Tahap 2: Pemantapan Fitur & Pesan Ucapan Terima Kasih (November M4)
*Target: Memastikan fungsi notifikasi terima kasih siap 100% sebagai tanda apresiasi tertinggi kepada para muzaki/donatur.*
- [ ] **Aktivasi Service Notifikasi WhatsApp:**
  - Mengubah status `WA_NOTIF_ENABLED=true` di file `.env`.
  - Menginput token resmi Fonnte milik BAZNAS Kota Kediri.
- [ ] **Wiring Event & Listener:**
  - Memanggil `WaNotificationService` secara otomatis di `Transaksi\KasMasukController@verify` dan `Public\BayarZisController@store` (jika status langsung approved).
  - Menambahkan tombol manual **"Kirim Ulang WA Terima Kasih"** pada tabel detail donasi jika pengiriman pertama gagal karena gangguan jaringan.
- [ ] **Finalisasi Redaksi Pesan:**
  - Menyusun pesan WhatsApp yang sopan, islami, dan memuat tautan bukti kuitansi digital resmi ber-QR Code.

### 5.3 Tahap 3: Presentasi & Deployment Server Diskominfo (Desember M1)
*Target: Aplikasi terpasang resmi di infrastruktur Data Center Pemkot Kediri dan memiliki domain resmi.*
- [ ] **Bahan Presentasi:** Menyiapkan slide ringkas (10-15 slide) yang menonjolkan manfaat efisiensi anggaran, transparansi akuntabilitas ZIS, dan kesiapan infrastruktur SIM BAZNAS.
- [ ] **Persiapan Teknis Deployment:**
  - Menyiapkan spesifikasi server (PHP 8.3/8.4, MariaDB/MySQL 8, Nginx/Apache, Composer, Node/NPM).
  - Konfigurasi permission folder `storage` dan `bootstrap/cache`.
  - Konfigurasi Symbolic Link Storage dan proteksi berkas private.
  - Setup SSL (HTTPS) dan subdomain resmi (misal: `sim.baznaskotakediri.or.id` atau `baznas.kedirikota.go.id`).

### 5.4 Tahap 4: Koordinasi Data Muzaki ASN BAZNAS-Diskominfo-BKPSDM (Desember M2–M3)
*Target: Terbukanya akses data potensi zakat profesi ASN se-Kota Kediri.*
- [ ] **Penyusunan Format Pertukaran Data:**
  - Menyiapkan skema data standar: NIP, NIK, Nama Lengkap, Unit Kerja / OPD, Golongan, Status Zakat (Zakat Profesi / Infaq Sukarela).
- [ ] **Fitur Impor Khusus ASN:**
  - Membangun antarmuka impor massal khusus data pemotongan zakat gaji ASN dari bendahara OPD / BKPSDM dengan deteksi NIP otomatis.
- [ ] **Kerahasiaan & Keamanan Data (Data Privacy):**
  - Menjamin NIK dan data pribadi ASN terenkripsi dan hanya dapat diakses amil berwenang sesuai regulasi perlindungan data pribadi.

### 5.5 Tahap 5: Implementasi & Bimtek UPZ (Desember M4 – Januari M1)
*Target: Pengurus UPZ di lapangan paham cara menggunakan aplikasi dan menguji batas beban sistem.*
- [ ] **Pembuatan Panduan Praktis:** Menyusun buku saku/PDF panduan singkat bergambar (Step-by-step) untuk operator UPZ.
- [ ] **Pelaksanaan Bimtek:** Memandu perwakilan UPZ melakukan login, mengecek anggota muzaki, memasukkan setoran, dan mengunduh tanda terima.
- [ ] **Limit & Stress Testing Lapangan:** Mengamati respon server saat 30–50 UPZ mengakses sistem dan mengunggah berkas secara bersamaan; mengidentifikasi potensi bottleneck memori atau upload timeout.

### 5.6 Tahap 6: Pemantauan Performa & Fitur Nilai Tambah Sidang TA (Januari – Maret)
*Target: Menjaga stabilitas operasional harian sembari menuntaskan inovasi tambahan untuk mengangkat nilai akademik Tugas Akhir.*
- [ ] **Monitoring Kinerja:** Memeriksa log error aplikasi (`storage/logs/laravel.log`) dan penggunaan query database (`EXPLAIN query` pada tabel transaksi besar).
- [ ] **Realisasi Fitur Nilai Tambah:** Membangun fitur-fitur analitik mutakhir yang direncanakan untuk membuat penguji sidang terkesan (lihat Bagian 6).
- [ ] **Evaluasi Umpan Balik Pengguna:** Memperbaiki saran-saran minor yang masuk dari staf BAZNAS dan UPZ selama pemakaian dua bulan pertama.

### 5.7 Tahap 7: Evaluasi Akhir & Kesiapan Sidang Tugas Akhir (Maret – Selesai)
*Target: Sistem matang, mahasiswa lulus dengan nilai terbaik, dan program BAZNAS memiliki suksesor.*
- [ ] **Code Freeze:** Mengunci pengembangan fitur baru untuk memastikan sistem berada pada kondisi paling stabil.
- [ ] **Penyusunan Bab Pengujian Tugas Akhir:** Memasukkan data hasil pengujian Blackbox, UAT UPZ, dan metrik keberhasilan implementasi nyata ke dalam naskah skripsi.
- [ ] **Simulasi Sidang:** Menyiapkan video demo sistem cadangan (offline) dan skenario presentasi live yang menunjukkan integrasi menyeluruh dari publik hingga laporan keuangan.
- [ ] **Serah Terima Sistem:** Menyerahkan dokumentasi teknis lengkap dan repositori kepada pihak BAZNAS sebagai warisan kebanggaan penerima beasiswa IUB.

---

## 6. KATALOG FITUR NILAI TAMBAH (NILAI PLUS SIDANG TUGAS AKHIR)

Fitur-fitur ini dirancang khusus untuk dikerjakan pada rentang **Januari – Maret** guna memberikan nilai pembeda (*competitive advantage*) pada sidang skripsi:

1. **Dashboard Monitoring Kepatuhan UPZ & OPD (Tingkat Kedisiplinan Setoran):**
   - Menampilkan visualisasi persentase keaktifan UPZ instansi per bulan (hijau: sudah setor, kuning: setor sebagian, merah: belum setor).
   - Memberikan *insight* strategis kepada pimpinan BAZNAS mengenai OPD mana yang potensi zakatnya belum maksimal.
2. **Ekspor Laporan Keuangan Standar Akuntansi Syariah (PSAK 109):**
   - Mengelompokkan penerimaan dan penyaluran secara ketat berdasarkan pemisahan pos Dana Zakat, Dana Infaq/Sedekah, dan Dana Amil.
   - Sangat bernilai tinggi di mata dosen penguji karena menyelaraskan ilmu informatika dengan regulasi baku akuntansi syariah nasional.
3. **Antarmuka Rekonsiliasi Kas Harian (Closing Kas Modal & Berita Acara):**
   - Menyediakan antarmuka pop-up di dashboard kasir amil untuk mengunci buku kas di akhir jam kerja, membandingkan fisik uang vs catatan sistem, dan mencetak Berita Acara Kas Harian.
4. **Peta Sebaran Mustahik (Geotagging Sebaran Bantuan):**
   - Rekapitulasi titik kecamatan/kelurahan penerima manfaat di Kota Kediri (Kecamatan Mojoroto, Kota, Pesantren) guna memastikan pemerataan penyaluran dan mencegah tumpang tindih bantuan.

---

## 7. CATATAN INTEGRITAS & KONTRIBUSI PENERIMA BEASASWA IUB

> *"Semoga gak ada kendala selama pengerjaan sampai Saman lulus nanti. Biar nanti buat sample bahwa penerima beasiswa IUB banyak kontribusi di BAZNAS Kota Kediri. Jadi nanti ada penerus² IUB yg siap kerja setelah lulus."*  
> — **Pimpinan / Mentor BAZNAS Kota Kediri**

Kutipan di atas menegaskan bahwa pengembangan SIM BAZNAS ini bukan sekadar pemenuhan syarat kelulusan kuliah, melainkan sebuah **manifestasi amanah dan bukti nyata pengabdian mahasiswa beasiswa Satu Keluarga Satu Sarjana (IUB)**.

Dengan menyelesaikan sistem ini secara tepat waktu, berkualitas tinggi, dan terpasang di Data Center Diskominfo Kota Kediri:
1. Mahasiswa membuktikan bahwa investasi zakat para muzaki Kota Kediri untuk membiayai program beasiswa IUB telah membuahkan hasil nyata dalam bentuk inovasi tata kelola digital.
2. Menjadi proyek percontohan (*success story*) yang dapat dipresentasikan kepada Walikota dan masyarakat Kota Kediri bahwa sarjana binaan BAZNAS memiliki kompetensi kerja tingkat tinggi dan berakhlak mulia.
3. Membuka jalan dan mempermudah adik-adik angkatan penerima beasiswa IUB berikutnya untuk mendapatkan kepercayaan magang, beasiswa lanjutan, dan kesempatan kerja profesional di masa depan.
