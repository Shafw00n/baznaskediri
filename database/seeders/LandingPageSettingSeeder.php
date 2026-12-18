<?php

namespace Database\Seeders;

use App\Models\LandingPageSetting;
use Illuminate\Database\Seeder;

class LandingPageSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // ─── HERO (Beranda) ───────────────────────────────────────────────────
            ['key' => 'hero_tagline',        'group' => 'hero', 'label' => 'Tagline Kecil',        'type' => 'text',     'sort_order' => 1,  'value' => 'Gerakan Cinta Zakat · BAZNAS Kota Kediri'],
            ['key' => 'hero_headline',       'group' => 'hero', 'label' => 'Judul Utama (Headline)', 'type' => 'text',   'sort_order' => 2,  'value' => 'Bersama Wujudkan Kediri Sejahtera'],
            ['key' => 'hero_subheadline',    'group' => 'hero', 'label' => 'Sub-judul',             'type' => 'textarea', 'sort_order' => 3,  'value' => 'BAZNAS Kota Kediri mengelola zakat, infaq, dan sedekah secara profesional, transparan, dan akuntabel. Bersama kita wujudkan kesejahteraan umat dan pengentasan kemiskinan di Kota Kediri.'],
            ['key' => 'hero_cta_muzaki',     'group' => 'hero', 'label' => 'Teks CTA Muzaki',       'type' => 'text',     'sort_order' => 4,  'value' => 'Tunaikan Zakat Anda'],
            ['key' => 'hero_cta_mustahik',   'group' => 'hero', 'label' => 'Teks CTA Mustahik',     'type' => 'text',     'sort_order' => 5,  'value' => 'Ajukan Bantuan'],
            ['key' => 'hero_photo_1',        'group' => 'hero', 'label' => 'Foto Slideshow 1 (1920×1080)', 'type' => 'image', 'sort_order' => 6, 'value' => 'img/login1.webp'],
            ['key' => 'hero_photo_2',        'group' => 'hero', 'label' => 'Foto Slideshow 2 (1920×1080)', 'type' => 'image', 'sort_order' => 7, 'value' => 'img/login2.webp'],
            ['key' => 'hero_photo_3',        'group' => 'hero', 'label' => 'Foto Slideshow 3 (1920×1080)', 'type' => 'image', 'sort_order' => 8, 'value' => 'img/login3.webp'],
            ['key' => 'hero_photo_4',        'group' => 'hero', 'label' => 'Foto Slideshow 4 (1920×1080)', 'type' => 'image', 'sort_order' => 9, 'value' => 'img/login4.webp'],

            // ─── STATISTIK ────────────────────────────────────────────────────────
            ['key' => 'stats_show',          'group' => 'statistik', 'label' => 'Tampilkan Statistik Publik', 'type' => 'boolean', 'sort_order' => 1, 'value' => '1'],
            ['key' => 'stats_label_dana',    'group' => 'statistik', 'label' => 'Label: Total Dana',   'type' => 'text', 'sort_order' => 2, 'value' => 'Total Dana ZIS Terkumpul'],
            ['key' => 'stats_label_muzaki',  'group' => 'statistik', 'label' => 'Label: Muzaki Aktif', 'type' => 'text', 'sort_order' => 3, 'value' => 'Muzaki Aktif'],
            ['key' => 'stats_label_mustahik','group' => 'statistik', 'label' => 'Label: Mustahik',      'type' => 'text', 'sort_order' => 4, 'value' => 'Mustahik Terbantu'],
            ['key' => 'stats_label_program', 'group' => 'statistik', 'label' => 'Label: Program',       'type' => 'text', 'sort_order' => 5, 'value' => 'Program Aktif'],

            // ─── TENTANG ──────────────────────────────────────────────────────────
            ['key' => 'about_title',         'group' => 'tentang', 'label' => 'Judul Tentang',       'type' => 'text',     'sort_order' => 1, 'value' => 'Tentang BAZNAS Kota Kediri'],
            ['key' => 'about_description',   'group' => 'tentang', 'label' => 'Deskripsi Lembaga',   'type' => 'textarea', 'sort_order' => 2, 'value' => 'Badan Amil Zakat Nasional (BAZNAS) Kota Kediri adalah lembaga resmi yang berwenang mengelola zakat di Kota Kediri berdasarkan Undang-Undang No. 23 Tahun 2011 tentang Pengelolaan Zakat. BAZNAS Kota Kediri berkomitmen menjadi lembaga zakat yang amanah, transparan, dan profesional dalam melayani muzaki dan mustahik.'],
            ['key' => 'about_visi',          'group' => 'tentang', 'label' => 'Visi',                'type' => 'textarea', 'sort_order' => 3, 'value' => 'Menjadi lembaga zakat terpercaya dan profesional dalam mewujudkan masyarakat Kota Kediri yang sejahtera dan berkeadilan.'],
            ['key' => 'about_misi',          'group' => 'tentang', 'label' => 'Misi (pisahkan baris)', 'type' => 'textarea', 'sort_order' => 4, 'value' => "Mengumpulkan zakat secara optimal dari muzaki di Kota Kediri\nMenyalurkan zakat secara tepat sasaran kepada mustahik yang berhak\nMengelola zakat secara amanah, transparan, dan akuntabel\nMeningkatkan kesadaran masyarakat tentang kewajiban zakat"],

            // ─── MUZAKI PAGE ──────────────────────────────────────────────────────
            ['key' => 'muzaki_hero_title',   'group' => 'muzaki', 'label' => 'Judul Halaman Muzaki', 'type' => 'text',     'sort_order' => 1, 'value' => 'Tunaikan Zakat Anda Bersama BAZNAS'],
            ['key' => 'muzaki_hero_sub',     'group' => 'muzaki', 'label' => 'Sub-judul Halaman Muzaki', 'type' => 'textarea', 'sort_order' => 2, 'value' => 'Bayar zakat, infaq, dan sedekah Anda dengan mudah melalui BAZNAS Kota Kediri. Dana Anda akan dikelola secara profesional dan disalurkan kepada yang berhak menerimanya.'],
            ['key' => 'muzaki_nishab_info',  'group' => 'muzaki', 'label' => 'Info Nishab Zakat',    'type' => 'textarea', 'sort_order' => 3, 'value' => 'Nishab zakat maal setara dengan 85 gram emas. Jika harga emas saat ini ±Rp 1.000.000/gram, maka nishab = Rp 85.000.000. Kadar zakat maal adalah 2,5% dari total harta.'],
            ['key' => 'muzaki_rekening',     'group' => 'muzaki', 'label' => 'Nomor Rekening Zakat', 'type' => 'text',     'sort_order' => 4, 'value' => 'Bank Jatim: 0062200855 a.n. BAZNAS Kota Kediri'],
            ['key' => 'muzaki_rekening2',    'group' => 'muzaki', 'label' => 'Rekening 2 (opsional)', 'type' => 'text',    'sort_order' => 5, 'value' => 'Bank Jatim Syariah: 6112010017 a.n. BAZNAS Kota Kediri'],
            ['key' => 'muzaki_qris_info',    'group' => 'muzaki', 'label' => 'Info QRIS / Scan',     'type' => 'text',     'sort_order' => 6, 'value' => 'Tersedia pembayaran via QRIS di kantor BAZNAS Kota Kediri'],
            ['key' => 'muzaki_photo',        'group' => 'muzaki', 'label' => 'Foto Halaman Muzaki',  'type' => 'image',    'sort_order' => 7, 'value' => 'https://picsum.photos/seed/baznas-muzaki/800/600'],

            // ─── MUSTAHIK PAGE ────────────────────────────────────────────────────
            ['key' => 'mustahik_hero_title', 'group' => 'mustahik', 'label' => 'Judul Halaman Mustahik', 'type' => 'text',  'sort_order' => 1, 'value' => 'Ajukan Permohonan Bantuan ZIS'],
            ['key' => 'mustahik_hero_sub',   'group' => 'mustahik', 'label' => 'Sub-judul Halaman Mustahik', 'type' => 'textarea', 'sort_order' => 2, 'value' => 'BAZNAS Kota Kediri siap membantu warga Kota Kediri yang membutuhkan (selain musafir / Ibnu Sabil) melalui berbagai program bantuan. Ajukan secara online melalui Portal Mustahik, atau hubungi WhatsApp resmi kami khusus untuk Ibnu Sabil yang sedang berada di Kota Kediri.'],
            ['key' => 'mustahik_syarat',     'group' => 'mustahik', 'label' => 'Syarat Pengajuan (per baris)', 'type' => 'textarea', 'sort_order' => 3, 'value' => "Warga berdomisili di Kota Kediri (KTP/SKTM Kota Kediri)\nTermasuk asnaf penerima zakat selain Ibnu Sabil (Ibnu Sabil / musafir di Kota Kediri dilayani langsung via WhatsApp resmi BAZNAS)\nMemiliki SKTM dari Kelurahan setempat dan lampiran data Desil terbaru\nMaksimal 1 pengajuan bantuan dalam 1 tahun terakhir (kecuali program berkelanjutan Biaya Hidup Bulanan Fakir)"],
            ['key' => 'mustahik_dokumen',    'group' => 'mustahik', 'label' => 'Dokumen Dibutuhkan (per baris)', 'type' => 'textarea', 'sort_order' => 4, 'value' => "Surat Permohonan bantuan kepada BAZNAS Kota Kediri\nSKTM dari Kantor Kelurahan setempat\nFotokopi / foto KTP dan Kartu Keluarga (KK)\nLampiran Desil terbaru (wajib)\nFoto bukti kondisi rumah / tempat usaha / kebutuhan (wajib, maks. 5 foto)\nRAB Rutilahu (khusus program Rutilahu)\nDokumen pendukung lainnya (opsional)"],
            ['key' => 'mustahik_photo',      'group' => 'mustahik', 'label' => 'Foto Halaman Mustahik', 'type' => 'image', 'sort_order' => 5, 'value' => 'https://picsum.photos/seed/baznas-mustahik/800/600'],

            // ─── KONTAK & FOOTER ─────────────────────────────────────────────────
            ['key' => 'contact_address',     'group' => 'kontak', 'label' => 'Alamat Kantor',         'type' => 'textarea', 'sort_order' => 1, 'value' => 'Jl. Lingkar Selatan No. 1, Kota Kediri, Jawa Timur 64115'],
            ['key' => 'contact_phone',       'group' => 'kontak', 'label' => 'Nomor Telepon',          'type' => 'text',     'sort_order' => 2, 'value' => '(0354) 123456'],
            ['key' => 'contact_whatsapp',    'group' => 'kontak', 'label' => 'Nomor WhatsApp',         'type' => 'text',     'sort_order' => 3, 'value' => '6281234567890'],
            ['key' => 'contact_email',       'group' => 'kontak', 'label' => 'Alamat Email',           'type' => 'text',     'sort_order' => 4, 'value' => 'info@baznas.kediri.go.id'],
            ['key' => 'contact_instagram',   'group' => 'kontak', 'label' => 'Instagram (username)',   'type' => 'text',     'sort_order' => 5, 'value' => 'baznas_kotakediri'],
            ['key' => 'contact_jam_buka',    'group' => 'kontak', 'label' => 'Jam Operasional',        'type' => 'text',     'sort_order' => 6, 'value' => 'Senin – Jumat: 08.00 – 16.00 WIB'],
            ['key' => 'footer_tagline',      'group' => 'kontak', 'label' => 'Tagline Footer',         'type' => 'text',     'sort_order' => 7, 'value' => 'Aman Syar\'i, Aman Regulasi, Aman NKRI.'],
        ];

        foreach ($settings as $setting) {
            LandingPageSetting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
