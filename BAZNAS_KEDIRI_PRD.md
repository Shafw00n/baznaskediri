# Product Requirements Document (PRD)
## Aplikasi Manajemen Data Baznas Kota Kediri

**Versi:** 1.0  
**Tanggal:** Agustus 2026  
**Status:** Under Development (Refactoring)  
**Stack:** Laravel 10+, PHP 8.1+, MySQL 8.0+

---

## Table of Contents

1. [Executive Summary](#1-executive-summary)
2. [Audit Findings & Current State](#2-audit-findings--current-state)
3. [System Architecture](#3-detailed-system-architecture)
   - 3.1 [Technology Stack](#31-technology-stack)
   - 3.2 [Database Schema](#32-database-schema-normalized)
   - 3.3 [Entity Relationship Diagram](#33-entity-relationship-diagram-erd)
   - 3.4 [Enum Reference](#34-enum-reference-complete)
   - 3.5 [Lookup Table Master Data](#35-lookup-table-master-data)
4. [Feature Specification & Endpoints](#4-feature-specification--endpoints)
   - 4.1 [Muzaki Management](#41-admin-module-muzaki-management-donorszakat-givers)
   - 4.2 [Mustahik Management](#42-admin-module-mustahik-management-beneficiarieszakat-recipients)
   - 4.3 [Cash In](#43-transaction-module-cash-in-zis-collectionreceipts)
   - 4.4 [Cash Out](#44-transaction-module-cash-out-fund-distributiondisbursement)
   - 4.5 [Amil Management](#45-admin-module-amil-management-staffoperators)
   - 4.6 [Dashboard & Statistics](#46-dashboard--statistik)
   - 4.7 [Public Portal](#47-public-module-assistance-request-portal-citizen-portal)
5. [API Endpoints Quick Reference](#5-api-endpoints-quick-reference)
6. [Technical Requirements](#6-technical-requirements)
   - 6.1 [Project Structure](#51-laravel-project-structure-dddlayered-architecture)
   - 6.2 [Implementation Details](#62-key-implementation-details)
   - 6.3 [External Integration](#63-external-integration)
7. [Security Requirements](#7-security-requirements)
8. [Deployment & Infrastructure](#8-deployment--infrastructure)
9. [Testing Strategy](#9-testing-strategy)
10. [Migration Path](#10-migration-path-from-current-code)
11. [Deliverables Checklist](#11-deliverables-checklist)
12. [Success Criteria](#12-success-criteria)
13. [Known Constraints](#13-known-constraints--future-considerations)
14. [Appendices](#appendix-a-validation-rules-reference)
    - A [Validation Rules](#appendix-a-validation-rules-reference)
    - B [Glossary](#appendix-a-glossary)
    - C [Reference Documents](#appendix-b-reference-documents)

---

# Product Requirements Document (PRD)
## Aplikasi Manajemen Data Baznas Kota Kediri

**Versi:** 1.0  
**Tanggal:** Agustus 2026  
**Status:** Under Development (Refactoring)  
**Stack:** Laravel 10+, PHP 8.1+, MySQL 8.0+

---

## 1. EXECUTIVE SUMMARY

Aplikasi Baznas Kota Kediri adalah sistem manajemen terintegrasi untuk mengelola data zakat, infaq, sedekah (ZIS) di wilayah Kota Kediri. Sistem ini dirancang untuk memfasilitasi proses registrasi muzaki (pemberi zakat), manajemen mustahik (penerima zakat), pencatatan penerimaan dan penyaluran dana, serta pelaporan dan audit yang akurat.

**Tujuan Utama:**
- Digitalisasi proses administrasi Baznas Kota Kediri
- Meningkatkan akurasi pencatatan ZIS
- Memudahkan proses verifikasi dan approval
- Menghasilkan laporan dan statistik real-time
- Integrasi data dengan sistem eksternal (Dispenduk, Dinsos)

---

## 2. AUDIT FINDINGS & CURRENT STATE

### 2.1 Struktur Kode Existing
Aplikasi sudah memiliki struktur dasar:
- **Framework:** Laravel (CRUD operations)
- **Database:** MySQL dengan model Eloquent
- **Authentication:** Sudah ada (Auth & Verified middleware)
- **Authorization:** Policy-based (DonasiPolicy, MuzakiPolicy, dll)

### 2.2 Issues yang Ditemukan (Critical)

#### A. HARDCODED VALUES (HIGH PRIORITY)
**Problem:** Banyak nilai lookup yang dihard-code di berbagai file

**Lokasi (Hard-coded values to migrate):**
- Jenis dana: `zakat`, `infaq`, `sedekah`, `istt`, `fidyah`, `dskl`
- Tipe muzaki: `individu`, `lembaga`
- Kategori mustahik: `fakir`, `miskin`, `lainnya`
- Status mustahik: `aktif`, `nonaktif`
- Asnaf (penerima): `fakir`, `miskin`, `riqab`, `muallaf`, `gharim`, `ibnu_sabil`, `fisabilillah`, `lainnya`
- Role user: `admin`, `staff`, `verifier`
- Status donasi: `pending`, `approved`, `rejected`
- Status penyaluran: `pending`, `approved`, `rejected`
- Status permohonan: `pending_verifikasi`, `disetujui`, `ditolak`
- Format file: `jpg`, `jpeg`, `png`, `pdf`
- Metode pembayaran: `transfer`, `tunai`, `cek`

**Impact:**
- Maintenance nightmare – perubahan sedikit memerlukan edit di multiple files
- Tidak scalable untuk menambah kategori baru
- Mudah terjadi inconsistency

**Solution:**
- Migrasikan ke `Enum` (PHP 8.1+ feature)
- Buat `Lookup` atau `Config` table untuk master data
- Gunakan trait/helper untuk centralize business logic

#### B. OTORISASI & AKSES KONTROL (MEDIUM-HIGH PRIORITY)
**Problem:** Policy `viewAny`, `view`, `create`, `update` mengembalikan `true` tanpa pengecekan role

```php
// Current (TOO PERMISSIVE)
public function view(User $user, Donasi $donasi): bool
{
    return true; // WRONG!
}
```

**Impact:**
- Semua user bisa melihat/mengedit semua data
- Tidak ada role-based filtering
- Potensi data leak untuk informasi sensitif

**Solution:**
- Implement granular permission system
- Buat `Permission` enum atau table
- Lakukan role-based filtering di queries

#### C. LOGIKA BISNIS DI CONTROLLER (MEDIUM PRIORITY)
**Problem:** Business logic tertanam di controller, bukan di service/domain layer

**Current Structure:**
```
Controller → Eloquent Model (validasi & update langsung)
```

**Ideal Structure:**
```
Controller → Request/DTO → Service → Repository → Model
```

**Impact:**
- Sulit di-test
- Sulit di-reuse
- Tight coupling dengan framework

**Solution:**
- Buat Service layer untuk business logic
- Gunakan Repository pattern untuk data access
- Implementasikan DTO/FormRequest untuk data validation

#### D. FILE UPLOAD MANAGEMENT (MEDIUM PRIORITY)
**Problem:** File disimpan di disk `public` tanpa validasi ketat dan cleanup

**Current:**
- Path: `bukti_donasi/`, `bukti_penyaluran/`
- Validasi: hanya file extension
- Tidak ada: virus scan, file size enforcement, cleanup orphaned files

**Solution:**
- Gunakan Laravel Storage Facade (bukan hardcoded path)
- Implementasikan virus scanning
- Buat scheduled job untuk cleanup
- Generate secure download URLs dengan expiration

#### E. TRANSACTION & DATA INTEGRITY (MEDIUM PRIORITY)
**Issue:** Verifikasi donasi menggunakan transaksi, tapi tidak semua operasi atomic

**Solution:**
- Wrap semua multi-step operations dalam transaction
- Implementasikan optimistic/pessimistic locking

---

## 3. DETAILED SYSTEM ARCHITECTURE

### 3.1 Technology Stack

| Component | Technology | Version |
|-----------|-----------|---------|
| Framework | Laravel | 10+ |
| PHP Version | PHP | 8.1+ |
| Database | MySQL | 8.0+ |
| Frontend | Blade + TailwindCSS | Latest |
| Queue | Redis (opsional) | - |
| Cache | Redis/Memcached | - |
| Authentication | Laravel Fortify | Built-in |

### 3.2 Database Schema (Normalized)

#### USERS TABLE
```sql
CREATE TABLE users (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') DEFAULT 'staff',
    is_active TINYINT DEFAULT 1,
    email_verified_at TIMESTAMP NULL,
    remember_token VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL -- soft delete
);

CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
```

#### MUZAKIS TABLE
```sql
CREATE TABLE muzakis (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(255) NOT NULL,
    jenis ENUM('individu', 'lembaga') NOT NULL,
    npwp VARCHAR(20) NULLABLE UNIQUE,
    nik VARCHAR(16) NULLABLE UNIQUE,
    tempat_lahir VARCHAR(255) NULLABLE,
    tanggal_lahir DATE NULLABLE,
    jenis_kelamin ENUM('L', 'P') NULLABLE,
    alamat_rumah TEXT NULLABLE,
    alamat_kerja TEXT NULLABLE,
    no_hp VARCHAR(20) NULLABLE,
    email VARCHAR(255) NULLABLE,
    is_active TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

CREATE INDEX idx_muzakis_nama ON muzakis(nama);
CREATE INDEX idx_muzakis_jenis ON muzakis(jenis);
```

#### MUSTAHIKS TABLE
```sql
CREATE TABLE mustahiks (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(255) NOT NULL,
    kategori ENUM('fakir', 'miskin', 'lainnya') NOT NULL,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    desil TINYINT NULL, -- 1-10 berdasarkan SKTM
    alamat TEXT,
    no_hp VARCHAR(20),
    email VARCHAR(255),
    nik VARCHAR(16) NULLABLE,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

CREATE INDEX idx_mustahiks_kategori ON mustahiks(kategori);
CREATE INDEX idx_mustahiks_status ON mustahiks(status);
CREATE INDEX idx_mustahiks_desil ON mustahiks(desil);
```

#### DONASIS TABLE (PENERIMAAN ZIS)
```sql
CREATE TABLE donasis (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    muzaki_id BIGINT NOT NULL,
    jenis_dana ENUM('zakat', 'infaq', 'sedekah') NOT NULL,
    jumlah DECIMAL(15, 2) NOT NULL,
    metode VARCHAR(100) NULLABLE, -- 'transfer', 'tunai', 'cek'
    tanggal_donasi DATE NOT NULL,
    bukti_file VARCHAR(255) NULLABLE, -- path relative
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    verified_by BIGINT NULLABLE,
    verified_at TIMESTAMP NULL,
    rejection_reason TEXT NULLABLE,
    catatan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (muzaki_id) REFERENCES muzakis(id),
    FOREIGN KEY (verified_by) REFERENCES users(id)
);

CREATE INDEX idx_donasis_muzaki_id ON donasis(muzaki_id);
CREATE INDEX idx_donasis_status ON donasis(status);
CREATE INDEX idx_donasis_tanggal_donasi ON donasis(tanggal_donasi);
CREATE INDEX idx_donasis_jenis_dana ON donasis(jenis_dana);
```

#### PENYALURANS TABLE (PENYALURAN DANA)
```sql
CREATE TABLE penyalurans (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    mustahik_id BIGINT NOT NULL,
    jenis_bantuan VARCHAR(255) NOT NULL,
    kategori_program VARCHAR(255),
    sumber_dana ENUM('zakat', 'infaq', 'sedekah', 'lainnya') NOT NULL,
    asnaf ENUM('fakir', 'miskin', 'riqab', 'muallaf', 'gharim', 'ibnu_sabil', 'fisabilillah', 'lainnya') NOT NULL,
    program_id BIGINT NULLABLE,
    jumlah DECIMAL(15, 2) NOT NULL,
    tanggal_penyaluran DATE NOT NULL,
    bukti_file VARCHAR(255) NULLABLE,
    verified_by BIGINT NULLABLE,
    verified_at TIMESTAMP NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (mustahik_id) REFERENCES mustahiks(id),
    FOREIGN KEY (program_id) REFERENCES programs(id),
    FOREIGN KEY (verified_by) REFERENCES users(id)
);

CREATE INDEX idx_penyalurans_mustahik_id ON penyalurans(mustahik_id);
CREATE INDEX idx_penyalurans_tanggal ON penyalurans(tanggal_penyaluran);
CREATE INDEX idx_penyalurans_sumber_dana ON penyalurans(sumber_dana);
CREATE INDEX idx_penyalurans_status ON penyalurans(status);
```

#### PROGRAMS TABLE (MASTER DATA)
```sql
CREATE TABLE programs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(255) NOT NULL UNIQUE,
    deskripsi TEXT,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP
);
```

#### PERMOHONAN TABLE (ASSISTANCE REQUEST)
```sql
CREATE TABLE permohonan (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    reference_number VARCHAR(50) UNIQUE NOT NULL,
    mustahik_id BIGINT NULLABLE,
    nama VARCHAR(255) NOT NULL,
    nik VARCHAR(16) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    email VARCHAR(255),
    program_id BIGINT NOT NULL,
    status ENUM('pending_verifikasi', 'disetujui', 'ditolak') DEFAULT 'pending_verifikasi',
    catatan TEXT,
    verified_by BIGINT NULLABLE,
    verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (mustahik_id) REFERENCES mustahiks(id),
    FOREIGN KEY (program_id) REFERENCES programs(id),
    FOREIGN KEY (verified_by) REFERENCES users(id)
);

CREATE INDEX idx_permohonan_reference ON permohonan(reference_number);
CREATE INDEX idx_permohonan_status ON permohonan(status);
CREATE INDEX idx_permohonan_nik ON permohonan(nik);
```

#### PERMOHONAN_FILES TABLE (DOCUMENT STORAGE)
```sql
CREATE TABLE permohonan_files (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    permohonan_id BIGINT NOT NULL,
    file_type ENUM('surat_permohonan', 'sktm', 'ktp', 'kk', 'dokumen_lainnya') NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_size INT,
    mime_type VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP,
    
    FOREIGN KEY (permohonan_id) REFERENCES permohonan(id) ON DELETE CASCADE
);

CREATE INDEX idx_permohonan_files_permohonan ON permohonan_files(permohonan_id);
```

#### LOOKUP_VALUES TABLE (MASTER DATA)
```sql
CREATE TABLE lookup_values (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    lookup_type VARCHAR(100) NOT NULL,
    lookup_code VARCHAR(50) NOT NULL,
    lookup_label VARCHAR(255) NOT NULL,
    description TEXT,
    is_active TINYINT DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP,
    
    UNIQUE KEY unique_type_code (lookup_type, lookup_code)
);
```

---

### 3.3 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ AUDIT_LOGS : "creates"
    USERS ||--o{ DONASIS : "verifies"
    USERS ||--o{ PENYALURANS : "verifies"
    USERS ||--o{ PERMOHONAN : "verifies"
    
    MUZAKIS ||--o{ DONASIS : "donates"
    MUSTAHIKS ||--o{ PENYALURANS : "receives"
    PROGRAMS ||--o{ PENYALURANS : "uses"
    PROGRAMS ||--o{ PERMOHONAN : "requested"
    
    DONASIS ||--o{ AUDIT_LOGS : "logged"
    PENYALURANS ||--o{ AUDIT_LOGS : "logged"
    PENYALURANS ||--o{ PERMOHONAN : "fulfills"
    PERMOHONAN ||--o{ PERMOHONAN_FILES : "has"
    
    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role
        tinyint is_active
        timestamp email_verified_at
        timestamp created_at
        timestamp updated_at
    }
    
    MUZAKIS {
        bigint id PK
        string nama
        enum jenis
        string npwp UK
        string nik UK
        string tempat_lahir
        date tanggal_lahir
        enum jenis_kelamin
        text alamat_rumah
        text alamat_kerja
        string no_hp
        string email
        tinyint is_active
        timestamp created_at
        timestamp updated_at
    }
    
    MUSTAHIKS {
        bigint id PK
        string nama
        enum kategori
        enum status
        tinyint desil
        text alamat
        string no_hp
        string email
        string nik UK
        text keterangan
        timestamp created_at
        timestamp updated_at
    }
    
    DONASIS {
        bigint id PK
        bigint muzaki_id FK
        enum jenis_dana
        decimal jumlah
        string metode
        date tanggal_donasi
        string bukti_file
        enum status
        bigint verified_by FK
        timestamp verified_at
        text rejection_reason
        text catatan
        timestamp created_at
        timestamp updated_at
    }
    
    PENYALURANS {
        bigint id PK
        bigint mustahik_id FK
        string jenis_bantuan
        string kategori_program
        enum sumber_dana
        enum asnaf
        bigint program_id FK
        decimal jumlah
        date tanggal_penyaluran
        string bukti_file
        enum status
        bigint verified_by FK
        timestamp verified_at
        text keterangan
        timestamp created_at
        timestamp updated_at
    }
    
    PROGRAMS {
        bigint id PK
        string nama UK
        text deskripsi
        enum status
        timestamp created_at
        timestamp updated_at
    }
    
    PERMOHONAN {
        bigint id PK
        string reference_number UK
        bigint mustahik_id FK
        string nama
        string nik
        string no_hp
        string email
        bigint program_id FK
        enum status
        text catatan
        bigint verified_by FK
        timestamp verified_at
        timestamp created_at
        timestamp updated_at
    }
    
    PERMOHONAN_FILES {
        bigint id PK
        bigint permohonan_id FK
        enum file_type
        string file_path
        int file_size
        string mime_type
        timestamp created_at
        timestamp updated_at
    }
    
    LOOKUP_VALUES {
        bigint id PK
        string lookup_type
        string lookup_code
        string lookup_label
        text description
        tinyint is_active
        int sort_order
        timestamp created_at
        timestamp updated_at
    }
    
    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string model_type
        bigint model_id
        enum action
        json changes
        timestamp created_at
        timestamp updated_at
    }
```

---

### 3.4 Enum Reference (Complete)

#### JenisDanaEnum
```php
enum JenisDanaEnum: string {
    case ZAKAT = 'zakat';         // Zakat (mandatory alms)
    case INFAQ = 'infaq';         // Voluntary giving
    case SEDEKAH = 'sedekah';     // Charity/alms
    case ISTT = 'istt';           // Other sources
    case FIDYAH = 'fidyah';       // Compensation for breaking fast
    case DSKL = 'dskl';           // Institution contributions
}
```

#### JenisMuzakiEnum
```php
enum JenisMuzakiEnum: string {
    case INDIVIDU = 'individu';   // Individual donor
    case LEMBAGA = 'lembaga';     // Institutional donor
}
```

#### KategoriMustahikEnum
```php
enum KategoriMustahikEnum: string {
    case FAKIR = 'fakir';         // Poor/destitute
    case MISKIN = 'miskin';       // Poor
    case LAINNYA = 'lainnya';     // Other category
}
```

#### StatusMustahikEnum
```php
enum StatusMustahikEnum: string {
    case AKTIF = 'aktif';         // Active beneficiary
    case NONAKTIF = 'nonaktif';   // Inactive beneficiary
}
```

#### AsnafEnum (8 Categories of Zakat Recipients)
```php
enum AsnafEnum: string {
    case FAKIR = 'fakir';               // The poor
    case MISKIN = 'miskin';             // The needy
    case RIQAB = 'riqab';               // Freeing slaves/captives
    case MUALLAF = 'muallaf';           // Those whose hearts are reconciled
    case GHARIM = 'gharim';             // Those in debt
    case IBNU_SABIL = 'ibnu_sabil';     // Travelers/stranded
    case FISABILILLAH = 'fisabilillah'; // Fighters in the way of Allah (education/social)
    case LAINNYA = 'lainnya';           // Other legitimate purposes
}
```

#### DonationStatusEnum
```php
enum DonationStatusEnum: string {
    case PENDING = 'pending';       // Awaiting verification
    case APPROVED = 'approved';     // Verified and approved
    case REJECTED = 'rejected';     // Rejected by verifier
}
```

#### PenyaluranStatusEnum
```php
enum PenyaluranStatusEnum: string {
    case PENDING = 'pending';       // Awaiting verification
    case APPROVED = 'approved';     // Approved and disbursed
    case REJECTED = 'rejected';     // Rejected by verifier
}
```

#### RoleEnum
```php
enum RoleEnum: string {
    case ADMIN = 'admin';           // System administrator - full access
    case STAFF = 'staff';           // Staff member - limited to input/view
    case VERIFIER = 'verifier';     // Verification specialist - approval authority
}
```

#### PermohonanStatusEnum
```php
enum PermohonanStatusEnum: string {
    case PENDING_VERIFIKASI = 'pending_verifikasi';   // Submitted, awaiting verification
    case DISETUJUI = 'disetujui';                     // Approved
    case DITOLAK = 'ditolak';                         // Rejected
}
```

#### FileTypeEnum
```php
enum FileTypeEnum: string {
    case SURAT_PERMOHONAN = 'surat_permohonan';   // Assistance request letter
    case SKTM = 'sktm';                           // Certificate of unable to afford
    case KTP = 'ktp';                             // ID card
    case KK = 'kk';                               // Family card
    case DOKUMEN_LAINNYA = 'dokumen_lainnya';     // Other supporting documents
}
```

#### MetodePembayaranEnum
```php
enum MetodePembayaranEnum: string {
    case TRANSFER = 'transfer';     // Bank transfer
    case TUNAI = 'tunai';           // Cash
    case CEK = 'cek';               // Check
}
```

#### AksiEnum
```php
enum AksiEnum: string {
    case CREATED = 'created';       // Record created
    case UPDATED = 'updated';       // Record updated
    case DELETED = 'deleted';       // Record deleted
    case VERIFIED = 'verified';     // Record verified/approved
}
```

#### JenisKelaminEnum
```php
enum JenisKelaminEnum: string {
    case LAKI_LAKI = 'L';           // Male
    case PEREMPUAN = 'P';           // Female
}
```

---

### 3.5 Lookup Table Master Data

The lookup_values table stores all configurable enums. Seed during initial setup:

```sql
-- Jenis Dana
INSERT INTO lookup_values (lookup_type, lookup_code, lookup_label, description) VALUES
('jenis_dana', 'zakat', 'Zakat', 'Zakat obligatory alms'),
('jenis_dana', 'infaq', 'Infaq', 'Voluntary additional giving'),
('jenis_dana', 'sedekah', 'Sedekah', 'Charity and alms'),
('jenis_dana', 'istt', 'ISTT', 'Institution source'),
('jenis_dana', 'fidyah', 'Fidyah', 'Compensation'),
('jenis_dana', 'dskl', 'DSKL', 'Other sources');

-- Jenis Muzaki
INSERT INTO lookup_values (lookup_type, lookup_code, lookup_label) VALUES
('jenis_muzaki', 'individu', 'Individual'),
('jenis_muzaki', 'lembaga', 'Institution');

-- Kategori Mustahik
INSERT INTO lookup_values (lookup_type, lookup_code, lookup_label) VALUES
('kategori_mustahik', 'fakir', 'Fakir (Poor)'),
('kategori_mustahik', 'miskin', 'Miskin (Needy)'),
('kategori_mustahik', 'lainnya', 'Others');

-- Asnaf (8 categories)
INSERT INTO lookup_values (lookup_type, lookup_code, lookup_label) VALUES
('asnaf', 'fakir', 'The Poor'),
('asnaf', 'miskin', 'The Needy'),
('asnaf', 'riqab', 'Freeing Captives'),
('asnaf', 'muallaf', 'Reconciling Hearts'),
('asnaf', 'gharim', 'Those in Debt'),
('asnaf', 'ibnu_sabil', 'Travelers/Stranded'),
('asnaf', 'fisabilillah', 'In the Way of Allah'),
('asnaf', 'lainnya', 'Other Purposes');
```

---

## 4. FEATURE SPECIFICATION & ENDPOINTS

### 4.1 Admin Module: Muzaki Management (Donors/Zakat Givers)

#### 4.1.1 Daftar Muzaki (List View)
**Endpoint:** `GET /admin/muzakis`  
**Akses:** Admin + Staff  
**Fitur:**
- Tampilkan tabel muzaki dengan pagination (20 per halaman)
- Kolom: Nama, NPWP, NIK, Jenis, No. HP, Status, Actions
- Filter: Jenis (individu/lembaga), Status (aktif/nonaktif), Search by nama/NPWP
- Sorting: Nama, Tanggal Daftar
- Export: CSV, Excel
- Bulk Action: Activate/Deactivate
- Aksi: View, Edit, Delete (soft delete)

**Response Fields:**
```json
{
  "id": 1,
  "nama": "Budi Santoso",
  "npwp": "123456789012345",
  "nik": "3507010101900001",
  "jenis": "individu",
  "no_hp": "081234567890",
  "alamat_rumah": "Jl. Merdeka No. 10",
  "status": "aktif",
  "total_donasi": 50000000,
  "created_at": "2024-01-15"
}
```

#### 4.1.2 Registrasi Muzaki Baru
**Endpoint:** `GET/POST /admin/muzakis/create`  
**Validasi:**
- Nama (required, max 255)
- NPWP (optional, unique, format: 15 digit)
- NIK (required for individu, unique, format: 16 digit)
- Jenis (required, enum: individu/lembaga)
- Tempat Lahir (optional)
- Tanggal Lahir (optional, date format)
- Jenis Kelamin (optional for individu, enum: L/P)
- Alamat Rumah (required)
- Alamat Kerja/UPZ (optional)
- No. HP (required, format: 0812-xxxx)
- Email (optional, email format)

**Business Rules:**
- Jika jenis = "lembaga", NIK tidak wajib (gunakan NPWP)
- Duplicate check untuk NPWP & NIK dengan case-insensitive
- Otomatis set status = 'aktif'
- Create audit log

**Notification:**
- Send WhatsApp notif ke admin

#### 4.1.3 Edit Muzaki
**Endpoint:** `GET/PUT /admin/muzakis/{id}/edit`  
**Fitur:**
- Bisa edit semua field kecuali NIK & NPWP (read-only setelah dibuat)
- Audit trail untuk perubahan
- Version control (track who changed what when)

#### 4.1.4 Migrasi Data Muzaki
**Endpoint:** `POST /admin/muzakis/migrate`  
**Fitur:**
- Upload CSV template
- Validasi bulk data
- Dry-run preview sebelum insert
- Error report jika ada data yang invalid
- Batch insert dengan progress tracking

**CSV Format:**
```
nama,npwp,nik,jenis,tempat_lahir,tanggal_lahir,jenis_kelamin,alamat_rumah,alamat_kerja,no_hp,email
```

---

### 4.2 Admin Module: Mustahik Management (Beneficiaries/Zakat Recipients)

#### 4.2.1 Daftar Mustahik
**Endpoint:** `GET /admin/mustahiks`  
**Fitur:**
- Tabel dengan pagination
- Filter: Kategori (fakir/miskin/lainnya), Status, Desil, Search by nama/NIK
- Sorting: Nama, Status, Kategori
- Export: CSV, Excel
- Aksi: View, Edit, Delete, Assessment

#### 4.2.2 Assessment Mustahik
**Endpoint:** `GET/POST /admin/mustahiks/{id}/assessment`  
**Fitur:**
- Form untuk input data assessment
- Validasi dokumen yang diperlukan (SKTM, KTP, KK)
- Upload file bukti
- Calculate desil based on SKTM (1-10)
- Simpan hasil assessment ke database
- Assign program based on kategori

**Fields:**
- Status: aktif/nonaktif
- Kategori: fakir/miskin/lainnya
- Desil: 1-10 (berdasarkan SKTM)
- Program yang siap: multi-select

#### 4.2.3 Migrasi Data Mustahik
**Endpoint:** `POST /admin/mustahiks/migrate`  
**Sama seperti muzaki dengan format:**
```
nama,kategori,status,desil,alamat,no_hp,email,nik,keterangan
```

---

### 4.3 Transaction Module: Cash In (ZIS Collection/Receipts)

#### 4.3.1 Input Penerimaan ZIS (Record Donation)
**Endpoint:** `POST /transaksi/kas-masuk`  
**Fitur:**
- Form input dengan field:
  - Tanggal Transaksi (required, date, default: today)
  - Jenis Penerimaan (required, enum: zakat, infaq, sedekah, istt, fidyah, dskl)
  - Nominal (required, decimal, > 0)
  - Metode (required, enum: transfer, tunai, cek)
  - Referensi Muzaki (optional, autocomplete search)
  - Keterangan/Uraian (optional, text)
  - Bukti File (optional, jpg/png/pdf max 2MB)

**Validasi:**
- Minimal satu dari: referensi muzaki atau manual entry nama/no rekening
- Jumlah harus numeric dan > 0
- File upload: max 2MB, format: jpg,jpeg,png,pdf
- Tanggal tidak boleh lebih dari 30 hari ke belakang (configurable)

**Business Rules:**
- Jika referensi muzaki dipilih, update last_donation_date di tabel muzakis
- Create entry di tabel donasis dengan status = 'pending'
- Generate temporary receipt number (untuk bukti)
- Simpan file ke storage (bukan public folder)
- Trigger notification ke verifier

#### 4.3.2 Verifikasi Penerimaan
**Endpoint:** `POST /transaksi/kas-masuk/{id}/verify`  
**Akses:** Admin only  
**Fitur:**
- Modal/page untuk approval/rejection
- Field: Decision (approve/reject), Rejection Reason (conditional)
- Validasi: field alasan wajib jika reject

**Business Rules:**
- Wrap dalam transaction
- Optimistic locking (check updated_at)
- Jika approve: status = 'approved', verified_by = auth user, verified_at = now
- Jika reject: status = 'rejected', rejection_reason = input, verified_by = auth user
- Send WA notif ke muzaki dengan hasil verifikasi
- Update summary statistik

#### 4.3.3 Export & Laporan KAS MASUK
**Endpoint:** `GET /transaksi/kas-masuk/export`  
**Format:** CSV, Excel, PDF  
**Filter:** Tanggal range, Jenis penerimaan, Status verifikasi  
**Kolom:**
```
Tanggal, Jenis Penerimaan, Nominal, Status, Verifikasi Oleh, Tanggal Verifikasi
```

---

### 4.4 Transaction Module: Cash Out (Fund Distribution/Disbursement)

#### 4.4.1 Input Penyaluran Dana (Record Disbursement)
**Endpoint:** `POST /transaksi/kas-keluar`  
**Fitur:**
- Form dengan field:
  - Tanggal Penyaluran (required, date)
  - Mustahik (required, dropdown/search dari mustahiks table)
  - Kategori Program (required, dropdown dari programs table)
  - Sumber Dana (required, enum: zakat, infaq, sedekah, lainnya)
  - Asnaf (required, enum: fakir, miskin, riqab, muallaf, gharim, ibnu_sabil, fisabilillah, lainnya)
  - Jenis Bantuan (required, text, max 255)
  - Nominal (required, decimal > 0)
  - Keterangan (optional, text)
  - Bukti File (optional, jpg/png/pdf max 2MB)

**Validasi:**
- Nominal <= saldo tersedia (dari kas masuk yang approved)
- Mustahik harus status = 'aktif'
- File max 2MB

**Business Rules:**
- Create entry di penyalurans table dengan status = 'pending'
- Deduct dari saldo kas setelah verified
- Generate receipt/SPJ number
- Simpan file ke storage
- Create audit log
- Trigger notification ke beneficiary

#### 4.4.2 Verifikasi Penyaluran
**Endpoint:** `POST /transaksi/kas-keluar/{id}/verify`  
**Akses:** Admin only  
**Fitur:**
- Modal/page untuk approval/rejection
- Field: Decision (approve/reject), Rejection Reason (conditional)
- Validasi: field alasan wajib jika reject

**Business Rules:**
- Wrap dalam database transaction
- Optimistic locking (check updated_at)
- Jika approve: status = 'approved', verified_by = auth user, verified_at = now, deduct cash
- Jika reject: status = 'rejected', rejection_reason = input, verified_by = auth user
- Send WA notif ke mustahik dengan hasil verifikasi
- Update summary statistik

#### 4.4.3 Export & Laporan KAS KELUAR
**Endpoint:** `GET /transaksi/kas-keluar/export`  
**Format:** CSV, Excel, PDF  
**Filter:** Tanggal range, Sumber dana, Status verifikasi, Asnaf  
**Kolom:**
```
Tanggal, Mustahik, Program, Asnaf, Sumber Dana, Nominal, Status, Verifikasi Oleh, Tanggal Verifikasi
```

#### 4.4.4 Closing Harian KAS KELUAR
**Endpoint:** `POST /transaksi/kas-keluar/closing`  
**Akses:** Admin  
**Fitur:**
- Daily reconciliation report
- Input: Tanggal closing
- Fields:
  - Saldo Awal (otomatis dari closing hari sebelumnya)
  - Total Penerimaan (otomatis, approved only)
  - Total Penyaluran (otomatis, approved only)
  - Saldo Akhir (otomatis = awal + terima - keluar)
  - Catatan/Selisih (manual jika ada perbedaan)
  - Approve/Reject

**Business Rules:**
- Generate closing report PDF
- Lock transaksi untuk hari tersebut (read-only)
- Send notif ke management
- Prevent manual edit setelah closing disetujui

#### 4.4.5 SPJ & Kwitansi
**Endpoint:** `GET /transaksi/kas-keluar/{id}/spj`, `GET /transaksi/kas-keluar/{id}/kwitansi`  
**Fitur:**
- Generate PDF SPJ (Surat Pertanggungjawaban)
- Generate PDF Kwitansi (print-ready receipt)
- Template sudah dibuat dengan logo Baznas
- Include QR code untuk verifikasi (link ke tracking)
- Valid signature placeholder untuk pengesah

---

### 4.5 Admin Module: Amil Management (Staff/Operators)

#### 4.5.1 Daftar Amil/UPZ
**Endpoint:** `GET /admin/amils`  
**Fitur:**
- Manage staff/amil yang mengelola ZIS
- CRUD untuk amil/UPZ data
- Assign ke regional/area tertentu
- Set role & permission

#### 4.5.2 Setting Role & Permission
**Endpoint:** `GET/POST /admin/amils/{id}/settings`  
**Fitur:**
- Role assignment (admin, staff, verifier)
- Permission management:
  - view_muzakis, create_donasi, verify_donasi
  - view_penyaluran, create_penyaluran
  - view_laporan, export_data
- Assign area/wilayah (jika multi-area)

---

### 4.6 DASHBOARD & STATISTIK

#### 4.6.1 Dashboard Utama
**Endpoint:** `GET /dashboard`  
**Akses:** Auth users  
**Widget:**

1. **KPI Cards (Top Section)**
   - Total Muzakis (aktif)
   - Total Mustahiks (aktif)
   - Total Donasi (year-to-date)
   - Total Penyaluran (year-to-date)

2. **Monthly Summary**
   - Donasi bulan ini (by jenis)
   - Penyaluran bulan ini (by kategori)

3. **Recent Transactions**
   - 5 donasi terbaru dengan status
   - 5 penyaluran terbaru

4. **Charts**
   - Grafik donasi 7 hari terakhir (area chart)
   - Grafik penyaluran 7 hari terakhir (area chart)
   - Pie chart: Komposisi donasi (zakat/infaq/sedekah)
   - Pie chart: Distribusi mustahik by kategori

5. **Alerts**
   - Pending verifikasi count
   - Low cash balance warning

#### 4.6.2 Report Page
**Endpoint:** `GET /laporan`  
**Fitur:**
- Custom date range picker
- Filter by: jenis_dana, kategori_program, status
- Export to: CSV, Excel, PDF
- Pre-built reports:
  - Realisasi vs Target (monthly/yearly)
  - ZIS Collected vs Distributed
  - Top Muzakis
  - Beneficiary Distribution
  - Program Performance

---

### 4.7 Public Module: Assistance Request Portal (Citizen Portal)

#### 4.7.1 Form Permohonan (User Portal)
**Endpoint:** `GET/POST /public/permohonan`  
**Akses:** Public (no login required, tapi recommend login)  
**Fitur:**

1. **Step 1: Input NIK**
   - Input NIK
   - Validasi format 16 digit
   - Query ke database mustahiks
   - Jika ada: pre-populate data
   - Jika tidak ada: input manual

2. **Step 2: Pilih Program**
   - Display list program aktif dengan icon & deskripsi
   - Syarat & ketentuan per program
   - Multi-select atau single-select based on program type

3. **Step 3: Upload File Pendukung**
   - File requirements:
     1. Surat Permohonan (PDF/JPG)
     2. SKTM dari Kelurahan (PDF/JPG, max 6 months old)
     3. KTP (JPG/PDF)
     4. KK (JPG/PDF)
     5. File pendukung lainnya (optional)
   - Drag & drop upload
   - Progress indication
   - File size validation (max 2MB per file)

4. **Step 4: Verifikasi Data**
   - Display summary
   - Confirm checkbox
   - Capture HP number untuk notif
   - Capture email

**Business Rules:**
- Create entry di mustahiks table jika baru
- Status = 'proses'
- Create permohonan record dengan status = 'pending_verifikasi'
- Send notif ke admin & Dinsos (jika auto-integration aktif)
- Send konfirmasi ke user via email & WhatsApp
- Manual verification step untuk admin

#### 4.7.2 Tracking Permohonan
**Endpoint:** `GET /public/permohonan/track/{reference_number}`  
**Akses:** Public (dengan reference number + NIK verification)  
**Fitur:**
- Display status timeline dengan visual progress indicator
- Status progression: submitted → verified → approved → processed
- Show submission date, verification date, approval date
- Notes dari admin jika rejected
- Estimated timeline untuk processing
- Contact info untuk follow-up

**Response:**
```json
{
  "reference_number": "PRQ-20240815-001",
  "status": "verified",
  "submission_date": "2024-08-15",
  "verification_date": "2024-08-16",
  "approval_date": null,
  "estimated_approval_date": "2024-08-20",
  "timeline": [
    {"status": "submitted", "date": "2024-08-15", "description": "Permohonan diterima"},
    {"status": "verified", "date": "2024-08-16", "description": "Data terverifikasi"},
    {"status": "pending", "date": null, "description": "Menunggu approval"}
  ],
  "notes": null
}
```

---

## 5. API ENDPOINTS QUICK REFERENCE

### Muzaki Management (Donors)
| Endpoint | Method | Purpose | Auth |
|----------|--------|---------|------|
| /admin/muzakis | GET | List all donors (paginated) | Admin, Staff |
| /admin/muzakis | POST | Create new donor | Admin |
| /admin/muzakis/{id} | GET | Get donor details | Admin, Staff |
| /admin/muzakis/{id} | PUT | Update donor info | Admin |
| /admin/muzakis/{id} | DELETE | Soft delete donor | Admin |
| /admin/muzakis/migrate | POST | Bulk import from CSV | Admin |

### Mustahik Management (Beneficiaries)
| Endpoint | Method | Purpose | Auth |
|----------|--------|---------|------|
| /admin/mustahiks | GET | List all beneficiaries | Admin, Staff |
| /admin/mustahiks | POST | Register new beneficiary | Admin |
| /admin/mustahiks/{id} | GET | Get beneficiary details | Admin, Staff |
| /admin/mustahiks/{id} | PUT | Update beneficiary | Admin |
| /admin/mustahiks/{id}/assessment | GET/POST | Assessment form & save | Admin |
| /admin/mustahiks/{id} | DELETE | Soft delete beneficiary | Admin |
| /admin/mustahiks/migrate | POST | Bulk import from CSV | Admin |

### Cash In (Donations/Receipts)
| Endpoint | Method | Purpose | Auth |
|----------|--------|---------|------|
| /transaksi/kas-masuk | GET | List donations | Admin, Staff |
| /transaksi/kas-masuk | POST | Record new donation | Admin, Staff |
| /transaksi/kas-masuk/{id} | GET | Donation details | Admin, Staff |
| /transaksi/kas-masuk/{id}/verify | POST | Approve/reject donation | Admin |
| /transaksi/kas-masuk/export | GET | Export (CSV/Excel/PDF) | Admin, Staff |

### Cash Out (Disbursements)
| Endpoint | Method | Purpose | Auth |
|----------|--------|---------|------|
| /transaksi/kas-keluar | GET | List disbursements | Admin, Staff |
| /transaksi/kas-keluar | POST | Record new disbursement | Admin, Staff |
| /transaksi/kas-keluar/{id} | GET | Disbursement details | Admin, Staff |
| /transaksi/kas-keluar/{id}/verify | POST | Approve/reject disbursement | Admin |
| /transaksi/kas-keluar/{id}/spj | GET | Generate SPJ PDF | Admin, Staff |
| /transaksi/kas-keluar/{id}/kwitansi | GET | Generate receipt PDF | Admin, Staff |
| /transaksi/kas-keluar/closing | POST | Daily reconciliation | Admin |
| /transaksi/kas-keluar/export | GET | Export (CSV/Excel/PDF) | Admin, Staff |

### Amil/Staff Management
| Endpoint | Method | Purpose | Auth |
|----------|--------|---------|------|
| /admin/amils | GET | List amil/staff | Admin |
| /admin/amils | POST | Create new amil | Admin |
| /admin/amils/{id} | GET | Get amil details | Admin |
| /admin/amils/{id} | PUT | Update amil | Admin |
| /admin/amils/{id}/settings | GET/POST | Role & permission settings | Admin |
| /admin/amils/{id} | DELETE | Deactivate amil | Admin |

### Dashboard & Reports
| Endpoint | Method | Purpose | Auth |
|----------|--------|---------|------|
| /dashboard | GET | Main dashboard KPIs | Auth Users |
| /laporan | GET | Report page with filters | Admin, Staff |
| /laporan/export | GET | Export reports (CSV/Excel/PDF) | Admin, Staff |

### Public Portal (Assistance Request)
| Endpoint | Method | Purpose | Auth |
|----------|--------|---------|------|
| /public/permohonan | GET | Assistance request form | Public |
| /public/permohonan | POST | Submit request | Public |
| /public/permohonan/track/{ref} | GET | Track request status | Public |

---

## 6. TECHNICAL REQUIREMENTS

### 5.1 Laravel Project Structure (DDD/Layered Architecture)

```
app/
├── Enums/                           # PHP 8.1 Enums
│   ├── JenisDanaEnum.php           # zakat, infaq, sedekah
│   ├── JenisMuzakiEnum.php
│   ├── KategoriMustahikEnum.php
│   ├── StatusMustahikEnum.php
│   ├── RoleEnum.php
│   └── DonationStatusEnum.php
├── Models/
│   ├── User.php
│   ├── Muzaki.php
│   ├── Mustahik.php
│   ├── Donasi.php
│   ├── Penyaluran.php
│   ├── Program.php
│   ├── LookupValue.php
│   └── AuditLog.php
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   ├── MuzakiController.php
│   │   │   ├── MustahikController.php
│   │   │   ├── AmilController.php
│   │   │   └── SettingController.php
│   │   ├── Transaksi/
│   │   │   ├── KasMasukController.php
│   │   │   └── KasKeluarController.php
│   │   ├── Report/
│   │   │   └── ReportController.php
│   │   ├── Dashboard/
│   │   │   └── DashboardController.php
│   │   └── Public/
│   │       └── PermohonanController.php
│   ├── Requests/
│   │   ├── StoreMuzakiRequest.php
│   │   ├── UpdateMuzakiRequest.php
│   │   ├── StoreDonasRequest.php
│   │   ├── VerifyDonasRequest.php
│   │   ├── MigrateMuzakiRequest.php
│   │   └── ... (other requests)
│   └── Resources/
│       ├── MuzakiResource.php
│       ├── MustahikResource.php
│       └── ... (other resources)
├── Services/
│   ├── MuzakiService.php           # Business logic
│   ├── MustahikService.php
│   ├── DonationService.php
│   ├── DistributionService.php
│   ├── FileUploadService.php
│   ├── ReportService.php
│   └── AuditService.php
├── Repositories/
│   ├── MuzakiRepository.php        # Data access abstraction
│   ├── MustahikRepository.php
│   ├── DonasRepository.php
│   └── PenyaluranRepository.php
├── Policies/
│   ├── MuzakiPolicy.php
│   ├── MustahikPolicy.php
│   ├── DonasiPolicy.php
│   ├── PenyaluranPolicy.php
│   └── UserPolicy.php
├── Actions/                         # Single responsibility actions
│   ├── MigrateMuzakiAction.php
│   ├── VerifyDonasiAction.php
│   ├── ProcessDistributionAction.php
│   └── GenerateReportAction.php
├── Events/
│   ├── DonasiVerified.php
│   ├── PermohonanSubmitted.php
│   └── PenyaluranProcessed.php
├── Listeners/
│   ├── SendDonasiVerificationNotif.php
│   ├── SendPermohonanConfirmation.php
│   └── UpdateAuditLog.php
├── Notifications/
│   ├── DonasiApprovedNotification.php
│   ├── DonasiRejectedNotification.php
│   └── PermohonanStatusNotification.php
├── Jobs/
│   ├── ProcessBulkMigration.php
│   ├── GenerateDailyReport.php
│   ├── CleanupOrphanedFiles.php
│   └── SyncWithDispenduk.php
├── Exceptions/
│   ├── InsufficientBalanceException.php
│   ├── InvalidMustahikStatusException.php
│   └── FileUploadException.php
└── Traits/
    ├── HasAuditLog.php
    ├── HasFileUpload.php
    └── FilterableByRole.php

routes/
├── web.php                          # Main web routes
├── admin.php                        # Admin routes (prefix: /admin)
├── transaksi.php                    # Transaction routes
├── api.php                          # Optional API routes (future)
└── public.php                       # Public portal routes

resources/views/
├── layouts/
│   ├── app.blade.php               # Main layout
│   ├── admin.blade.php             # Admin layout
│   └── public.blade.php            # Public layout
├── admin/
│   ├── muzakis/
│   │   ├── index.blade.php
│   │   ├── create.blade.php
│   │   └── edit.blade.php
│   ├── mustahiks/
│   │   ├── index.blade.php
│   │   ├── create.blade.php
│   │   ├── assessment.blade.php
│   │   └── edit.blade.php
│   ├── amils/
│   │   ├── index.blade.php
│   │   ├── create.blade.php
│   │   └── settings.blade.php
│   └── settings/
├── transaksi/
│   ├── kas-masuk/
│   │   ├── create.blade.php
│   │   ├── verify.blade.php
│   │   └── list.blade.php
│   └── kas-keluar/
│       ├── create.blade.php
│       └── list.blade.php
├── dashboard.blade.php
├── laporan.blade.php
└── public/
    ├── permohonan/
    │   ├── form-step1.blade.php
    │   ├── form-step2.blade.php
    │   ├── form-step3.blade.php
    │   └── tracking.blade.php
    └── layouts/

database/
├── migrations/
│   ├── 2024_01_01_create_users_table.php
│   ├── 2024_01_02_create_muzakis_table.php
│   ├── 2024_01_03_create_mustahiks_table.php
│   ├── 2024_01_04_create_donasis_table.php
│   ├── 2024_01_05_create_penyalurans_table.php
│   ├── 2024_01_06_create_programs_table.php
│   ├── 2024_01_07_create_lookup_values_table.php
│   ├── 2024_01_08_create_audit_logs_table.php
│   └── 2024_01_09_create_permohonan_table.php
└── seeders/
    ├── DatabaseSeeder.php
    ├── UserSeeder.php
    ├── ProgramSeeder.php
    ├── LookupValueSeeder.php
    └── DemoDataSeeder.php

config/
├── baznas.php                       # App configuration
├── storage.php                      # Storage configuration
└── notification.php                 # Notification settings

tests/
├── Unit/
│   ├── Services/
│   └── Models/
└── Feature/
    ├── Admin/
    ├── Transaksi/
    └── Public/
```

### 6.2 Key Implementation Details

#### A. Enum Implementation (Replace Hardcoding)

**Example: JenisDanaEnum.php**
```php
<?php
namespace App\Enums;

enum JenisDanaEnum: string {
    case ZAKAT = 'zakat';
    case INFAQ = 'infaq';
    case SEDEKAH = 'sedekah';
    
    public function label(): string {
        return match($this) {
            JenisDanaEnum::ZAKAT => 'Zakat',
            JenisDanaEnum::INFAQ => 'Infaq',
            JenisDanaEnum::SEDEKAH => 'Sedekah',
        };
    }
    
    public static function options(): array {
        return collect(self::cases())
            ->mapWithKeys(fn($case) => [$case->value => $case->label()])
            ->toArray();
    }
}
```

**Usage dalam Model:**
```php
class Donasi extends Model {
    protected $casts = [
        'jenis_dana' => JenisDanaEnum::class,
    ];
}
```

#### B. Repository Pattern

**Example: MuzakiRepository.php**
```php
<?php
namespace App\Repositories;

class MuzakiRepository {
    public function __construct(private Muzaki $model) {}
    
    public function getActive() {
        return $this->model->where('is_active', true)->get();
    }
    
    public function findByNpwp(string $npwp) {
        return $this->model->where('npwp', $npwp)->first();
    }
    
    public function getPaginated(int $perPage = 20) {
        return $this->model->paginate($perPage);
    }
}
```

#### C. Service Layer dengan Business Logic

**Example: DonationService.php**
```php
<?php
namespace App\Services;

class DonationService {
    public function __construct(
        private DonasRepository $repository,
        private AuditService $auditService
    ) {}
    
    public function verify(Donasi $donasi, string $decision, ?string $reason): void {
        DB::transaction(function () use ($donasi, $decision, $reason) {
            if ($decision === 'approved') {
                $donasi->update([
                    'status' => DonationStatusEnum::APPROVED,
                    'verified_by' => auth()->id(),
                    'verified_at' => now(),
                ]);
            } else {
                $donasi->update([
                    'status' => DonationStatusEnum::REJECTED,
                    'rejection_reason' => $reason,
                    'verified_by' => auth()->id(),
                ]);
            }
            
            $this->auditService->log('donation_verified', $donasi);
        });
    }
}
```

#### D. Authorization dengan Proper Policy

**Example: DonasiPolicy.php**
```php
<?php
namespace App\Policies;

class DonasiPolicy {
    public function view(User $user, Donasi $donasi): bool {
        // Hanya admin, atau staff yang membuat donasi
        return $user->is_admin || $donasi->created_by === $user->id;
    }
    
    public function verify(User $user): bool {
        return $user->is_admin || $user->hasPermission('verify_donasi');
    }
    
    public function delete(User $user, Donasi $donasi): bool {
        return $user->is_admin;
    }
}
```

#### E. Request Validation dengan FormRequest

**Example: StoreDonasRequest.php**
```php
<?php
namespace App\Http\Requests;

class StoreDonasRequest extends FormRequest {
    public function authorize(): bool {
        return auth()->check();
    }
    
    public function rules(): array {
        return [
            'muzaki_id' => 'required|exists:muzakis,id',
            'jenis_dana' => 'required|in:zakat,infaq,sedekah',
            'jumlah' => 'required|numeric|min:1',
            'tanggal_donasi' => 'required|date',
            'metode' => 'nullable|string',
            'bukti_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ];
    }
}
```

#### F. File Upload dengan Storage Facade

**Example dalam FileUploadService:**
```php
<?php
namespace App\Services;

use Illuminate\Support\Facades\Storage;

class FileUploadService {
    public function storeDonationProof(UploadedFile $file): string {
        $path = Storage::disk('private')
            ->putFile('donasi', $file);
        
        return $path;
    }
    
    public function getSecureUrl(string $path, int $expirationMinutes = 60): string {
        return Storage::disk('private')
            ->temporaryUrl($path, now()->addMinutes($expirationMinutes));
    }
}
```

#### G. Audit Logging dengan Trait

**Example: HasAuditLog.php**
```php
<?php
namespace App\Traits;

trait HasAuditLog {
    public static function bootHasAuditLog() {
        static::created(function ($model) {
            AuditLog::create([
                'user_id' => auth()->id(),
                'model_type' => get_class($model),
                'model_id' => $model->id,
                'action' => 'created',
                'changes' => $model->toArray(),
            ]);
        });
        
        static::updated(function ($model) {
            AuditLog::create([
                'user_id' => auth()->id(),
                'model_type' => get_class($model),
                'model_id' => $model->id,
                'action' => 'updated',
                'changes' => $model->getChanges(),
            ]);
        });
    }
}
```

---

### 6.3 External Integration

#### A. WhatsApp Notification (Broadcast to Staff/User)
**Service:** Twilio/Fonnte/Local API  
**Use Cases:**
- Donation verification result
- Permohonan status update
- Reminder ulang tahun muzaki
- Daily closing notification

**Implementation:**
```php
// Dalam notification class
class DonasiApprovedNotification extends Notification {
    public function via($notifiable) {
        return ['whatsapp', 'email'];
    }
    
    public function toWhatsapp($notifiable) {
        return (new WhatsappMessage)
            ->content("Donasi Anda sebesar Rp. " . number_format($this->donasi->jumlah) . " telah diverifikasi.");
    }
}
```

#### B. Dispenduk Integration (Future - Phase 2)
- Query NIK validation
- Auto-populate data from govt database
- Scheduled sync job

#### C. Email Notification
- Built-in Laravel Mail
- Template untuk berbagai notif

---

## 7. SECURITY REQUIREMENTS

### 6.1 Authentication & Authorization
- [ ] Laravel Fortify dengan 2FA optional
- [ ] Session timeout: 24 jam
- [ ] Password policy: min 12 char, uppercase + lowercase + number + special
- [ ] Role-based access control (RBAC)
- [ ] Policy authorization di setiap endpoint

### 6.2 Data Protection
- [ ] Encrypt sensitive data: NIK, NPWP, No. Rekening
- [ ] Hash password dengan bcrypt
- [ ] HTTPS only
- [ ] CORS properly configured
- [ ] CSRF protection di semua form

### 6.3 File Security
- [ ] Store uploaded files di private storage (outside public folder)
- [ ] Virus scanning sebelum save (ClamAV integration)
- [ ] File size validation
- [ ] Whitelist MIME types
- [ ] Cleanup orphaned files via scheduled job

### 6.4 Audit & Logging
- [ ] Log semua CREATE/UPDATE/DELETE operations
- [ ] Log verification actions dengan user & timestamp
- [ ] Activity log retention: 2 tahun
- [ ] Export audit log untuk compliance

### 6.5 API Security (jika ada API layer)
- [ ] Rate limiting
- [ ] API key authentication
- [ ] Proper error messages (no sensitive data)

---

## 8. DEPLOYMENT & INFRASTRUCTURE

### 7.1 Environment & Dependencies
```bash
# Production Requirements
- PHP 8.1+
- MySQL 8.0+
- Redis (untuk queue/cache)
- Nginx/Apache
- SSL Certificate
- Backup system
```

### 7.2 Deployment Checklist
- [ ] Environment variables (.env configuration)
- [ ] Database migrations & seeding
- [ ] Storage permissions setup
- [ ] Queue configuration
- [ ] Log rotation
- [ ] Backup automation
- [ ] Monitoring & alerting

### 7.3 CI/CD Pipeline (GitHub Actions)
```yaml
# Basic workflow
- PHP Linting
- Unit Tests
- Feature Tests
- Code Coverage
- Security scan (Psalm/PHPStan)
- Deploy to staging
- Deploy to production (manual approval)
```

---

## 9. TESTING STRATEGY

### 8.1 Unit Tests
- Service layer logic
- Enum & trait functionality
- Model scopes & relationships

### 8.2 Feature Tests
- Authentication & authorization
- CRUD operations per module
- File upload & processing
- Verification workflow
- Report generation

### 8.3 Test Coverage Goal
- Minimum 80% code coverage
- 100% coverage for business-critical paths

---

## 10. MIGRATION PATH FROM CURRENT CODE

### Phase 1: Foundational (Week 1-2)
1. [ ] Setup PHP 8.1 Enums untuk mengganti hardcoded values
2. [ ] Refactor models dengan relationships & casts
3. [ ] Create repository layer
4. [ ] Create service layer dengan business logic
5. [ ] Write unit tests
6. [ ] Database migration untuk new tables

### Phase 2: Authorization & Security (Week 3-4)
1. [ ] Implement proper Policy authorization
2. [ ] Add role-based filtering ke queries
3. [ ] Setup file storage & security
4. [ ] Add audit logging
5. [ ] Implement encryption untuk sensitive data

### Phase 3: Feature Enhancement (Week 5-6)
1. [ ] Implement all features dari PRD
2. [ ] Add file upload dengan virus scanning
3. [ ] Setup notification system
4. [ ] Create dashboard & reports
5. [ ] Create public permohonan portal

### Phase 4: Testing & Documentation (Week 7-8)
1. [ ] Write comprehensive tests
2. [ ] Create API documentation
3. [ ] Create user manual
4. [ ] Performance optimization
5. [ ] Security audit

### Phase 5: Deployment (Week 9)
1. [ ] Setup production environment
2. [ ] Database backup & recovery procedure
3. [ ] Monitoring & alerting setup
4. [ ] Go-live checklist
5. [ ] Post-launch support

---

## 11. DELIVERABLES CHECKLIST

### Documentation
- [ ] This PRD (complete)
- [ ] Database Schema diagram (ERD)
- [ ] API Documentation (OpenAPI/Swagger)
- [ ] Architecture Decision Records (ADR)
- [ ] User Manual
- [ ] Admin Guide
- [ ] Installation & Deployment Guide

### Code
- [ ] Refactored Laravel project per architecture
- [ ] All tests (unit + feature)
- [ ] GitHub repository dengan README
- [ ] CI/CD pipeline configuration
- [ ] Environment setup guide

### Database
- [ ] All migrations
- [ ] Seeders for lookup data
- [ ] Backup & recovery procedures

### Deployment
- [ ] Docker configuration (optional)
- [ ] Nginx configuration
- [ ] SSL setup
- [ ] Monitoring setup

---

## 12. SUCCESS CRITERIA

### Functional
- [ ] Semua CRUD operations berjalan sesuai spek
- [ ] Verification workflow berfungsi dengan atomic transactions
- [ ] Report generation akurat & tepat waktu
- [ ] File upload aman & terenkripsi
- [ ] Notification system reliable (delivery rate > 95%)

### Performance
- [ ] Dashboard load time < 2 seconds
- [ ] Report generation < 10 seconds (untuk 1 tahun data)
- [ ] Database query optimization (no N+1 queries)
- [ ] Concurrent users: minimal 50 simultaneous

### Security
- [ ] 100% HTTPS
- [ ] No SQL injection vulnerability
- [ ] No XSS vulnerability
- [ ] No unauthorized access
- [ ] Audit log 100% complete

### Code Quality
- [ ] Code coverage ≥ 80%
- [ ] PHPStan level 8 (or strict)
- [ ] Zero security warnings (Psalm)
- [ ] PSR-12 coding standard compliant

---

## 13. KNOWN CONSTRAINTS & FUTURE CONSIDERATIONS

### Current Limitations
1. Hardcoded values (partially addressed with Enums)
2. Monolithic architecture (consider microservices in future)
3. No multi-tenant support (single Baznas only)
4. Limited reporting capabilities (can expand)
5. No offline support

### Future Enhancements (Phase 2+)
1. Mobile app (Flutter/React Native)
2. Advanced analytics & BI dashboard
3. Dispenduk/Dinsos API integration
4. Program management optimization
5. Automated fund distribution
6. Multi-year reporting & trend analysis
7. API public (untuk pihak ketiga)

---

## APPENDIX A: VALIDATION RULES REFERENCE

### Muzaki Validation
```
nama:          required, string, max:255
npwp:          nullable, regex:/^\d{15}$/, unique:muzakis
nik:           required_if:jenis,individu, regex:/^\d{16}$/, unique:muzakis
jenis:         required, in:individu,lembaga
tempat_lahir:  nullable, string, max:255
tanggal_lahir: nullable, date, before:today, after:1920-01-01
jenis_kelamin: nullable, in:L,P
alamat_rumah:  required, string, min:10, max:500
alamat_kerja:  nullable, string, max:500
no_hp:         required, regex:/^(08)\d{8,11}$/, unique:muzakis
email:         nullable, email, unique:muzakis
```

### Donasi Validation
```
muzaki_id:     required_if:metode_input,referensi, exists:muzakis,id
jenis_dana:    required, in:zakat,infaq,sedekah,istt,fidyah,dskl
jumlah:        required, numeric, min:1, max:9999999999
metode:        required, in:transfer,tunai,cek
tanggal_donasi: required, date, before_or_equal:today, after:today - 30 days
bukti_file:    nullable, file, mimes:jpg,jpeg,png,pdf, max:2048
```

### Mustahik Validation
```
nama:         required, string, max:255
kategori:     required, in:fakir,miskin,lainnya
status:       required, in:aktif,nonaktif
desil:        nullable, integer, min:1, max:10
alamat:       required, string, min:10, max:500
no_hp:        required, regex:/^(08)\d{8,11}$/
email:        nullable, email, unique:mustahiks
nik:          nullable, regex:/^\d{16}$/, unique:mustahiks
```

### Penyaluran Validation
```
mustahik_id:      required, exists:mustahiks,id
jenis_bantuan:    required, string, max:255
sumber_dana:      required, in:zakat,infaq,sedekah,lainnya
asnaf:            required, in:fakir,miskin,riqab,muallaf,gharim,ibnu_sabil,fisabilillah,lainnya
program_id:       required, exists:programs,id
jumlah:           required, numeric, min:1, max:available_balance
tanggal_penyaluran: required, date, before_or_equal:today
bukti_file:       nullable, file, mimes:jpg,jpeg,png,pdf, max:2048
```

### Permohonan Validation
```
nik:              required, regex:/^\d{16}$/
nama:             required, string, max:255
no_hp:            required, regex:/^(08)\d{8,11}$/
email:            nullable, email
program_id:       required, exists:programs,id
surat_permohonan: required, file, mimes:pdf,jpg,jpeg, max:2048
sktm:             required, file, mimes:pdf,jpg,jpeg, max:2048, not_older_than:6 months
ktp:              required, file, mimes:jpg,jpeg,pdf, max:2048
kk:               required, file, mimes:jpg,jpeg,pdf, max:2048
dokumen_lainnya:  nullable, file, mimes:pdf,jpg,jpeg, max:2048
```

---

## APPENDIX A: GLOSSARY

| Term | Definition |
|------|-----------|
| **Muzaki** | Pemberi zakat (individu/lembaga) |
| **Mustahik** | Penerima zakat (asnaf) |
| **Donasi** | Penerimaan ZIS dari muzaki |
| **Penyaluran** | Pemberian bantuan kepada mustahik |
| **ZIS** | Zakat, Infaq, Sedekah |
| **SKTM** | Surat Keterangan Tidak Mampu (dari Kelurahan) |
| **Desil** | Pengelompokan tingkat kemiskinan 1-10 |
| **Asnaf** | Golongan penerima zakat (8 golongan) |
| **UPZ** | Unit Pengumpul Zakat |
| **Amil** | Pengelola/operator Baznas |
| **SPJ** | Surat Pertanggungjawaban |

---

## APPENDIX B: REFERENCE DOCUMENTS

- Original audit-summary.md (attached)
- RENCANA_APLIKASI_BAZNAS mockup (attached)
- Existing Laravel codebase

---

**Document Version History:**
| Version | Date | Author | Changes |
|---------|------|--------|---------|
| 1.0 | 2024-08-12 | System Audit | Initial PRD creation |

---

**PRD Approval:**
- [ ] Product Owner: _______________  Date: _______
- [ ] Tech Lead: _______________  Date: _______
- [ ] Project Manager: _______________  Date: _______

