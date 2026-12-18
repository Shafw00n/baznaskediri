<?php

namespace App\Services;

use App\Enums\KategoriMustahikEnum;
use App\Enums\StatusMustahikEnum;
use App\Models\Mustahik;
use App\Support\PiiCrypto;
use App\Support\WilayahKediri;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;
use ZipArchive;

class MustahikImportService
{
    public const MAX_ROWS = 5000;

    public const SESSION_KEY = 'mustahik_migrate_import';

    private const HEADER_ALIASES = [
        'no' => 'no',
        'nomor' => 'no',
        'tgl registrasi' => 'tgl_registrasi',
        'tanggal registrasi' => 'tgl_registrasi',
        'tgl daftar' => 'tgl_registrasi',
        'tanggal daftar' => 'tgl_registrasi',
        'nrm' => 'nrm',
        'no registrasi mustahik' => 'nrm',
        'no registrasi' => 'nrm',
        'nama' => 'nama',
        'nama lengkap' => 'nama',
        'nama mustahik' => 'nama',
        'nik' => 'nik',
        'no ktp' => 'nik',
        'jenis kelamin' => 'jenis_kelamin',
        'jk' => 'jenis_kelamin',
        'kelamin' => 'jenis_kelamin',
        'tempat lahir' => 'tempat_lahir',
        'tmp lahir' => 'tempat_lahir',
        'tgl lahir' => 'tanggal_lahir',
        'tanggal lahir' => 'tanggal_lahir',
        'alamat' => 'alamat',
        'alamat lengkap' => 'alamat',
        'alamat rumah' => 'alamat',
        'rt' => 'rt',
        'rw' => 'rw',
        'kelurahan' => 'kelurahan',
        'desa' => 'kelurahan',
        'kel' => 'kelurahan',
        'kecamatan' => 'kecamatan',
        'kec' => 'kecamatan',
        'kode pos' => 'kode_pos',
        'kodepos' => 'kode_pos',
        'no hp' => 'no_hp',
        'hp' => 'no_hp',
        'handphone' => 'no_hp',
        'no handphone' => 'no_hp',
        'whatsapp' => 'no_hp',
        'no wa' => 'no_hp',
        'telepon' => 'telepon',
        'no telepon' => 'telepon',
        'telp' => 'telepon',
        'no telp' => 'telepon',
        'email' => 'email',
        'kontak' => 'kontak',
        'kategori' => 'kategori',
        'kategori asnaf' => 'kategori',
        'asnaf' => 'kategori',
        'desil' => 'desil',
        'status' => 'status',
        'pekerjaan' => 'pekerjaan',
        'bidang usaha' => 'pekerjaan',
        'jenis usaha' => 'pekerjaan',
        'jenis lembaga' => 'pekerjaan',
        'bidang' => 'pekerjaan',
        'penanggung jawab' => 'penanggung_jawab',
        'ketua' => 'penanggung_jawab',
        'pimpinan' => 'penanggung_jawab',
        'pj' => 'penanggung_jawab',
        'ahli waris' => 'penanggung_jawab',
        'kepala keluarga' => 'penanggung_jawab',
        'jml anggota' => 'jml_anggota',
        'jumlah anggota' => 'jml_anggota',
        'anggota' => 'jml_anggota',
        'keterangan' => 'keterangan',
        'catatan' => 'keterangan',
    ];

    /**
     * Pemetaan asnaf SIMBA lain ke kategori internal simbaznas-kediri ("lainnya").
     */
    private const EXTRA_ASNAF_ALIASES = [
        'amil' => 'lainnya',
        'amilin' => 'lainnya',
        'mualaf' => 'lainnya',
        'muallaf' => 'lainnya',
        'riqab' => 'lainnya',
        'gharim' => 'lainnya',
        'gharimin' => 'lainnya',
        'fisabilillah' => 'lainnya',
        'sabilillah' => 'lainnya',
        'ibnu sabil' => 'lainnya',
        'ibnu_sabil' => 'lainnya',
    ];

    /**
     * Padanan typo umum nama kelurahan Kota Kediri dari export SIMBA -> nama resmi.
     */
    private const KELURAHAN_TYPO_MAP = [
        'POJK' => 'KEL. POJOK',
        'BWANG' => 'KEL. BAWANG',
        'NRONGGO' => 'KEL. NGRONGGO',
        'BAMJARMLATI' => 'KEL. BANJARMLATI',
        'BANAJR MLATI' => 'KEL. BANJARMLATI',
        'BANJAR MLATI' => 'KEL. BANJARMLATI',
        'BANDQAR KIDUL' => 'KEL. BANDAR KIDUL',
        'BANDWR KIDUL' => 'KEL. BANDAR KIDUL',
        'BANDARKIDUL' => 'KEL. BANDAR KIDUL',
        'BANDARLOR' => 'KEL. BANDAR LOR',
        'MNISRENGGO' => 'KEL. MANISRENGGO',
        'RINGINANOM' => 'KEL. RINGIN ANOM',
        'KAMPUNGDALEM' => 'KEL. KAMPUNG DALEM',
        'SETONOGEDONG' => 'KEL. SETONO GEDONG',
        'SETONOPANDE' => 'KEL. SETONO PANDE',
        'SEMAMP[IR' => 'KEL. SEMAMPIR',
        'MANINSRENGGO' => 'KEL. MANISRENGGO',
        'KECBANDARKIDUL' => 'KEL. BANDAR KIDUL',
    ];

    /**
     * Penanda wilayah luar Kota Kediri agar nama desa homonim (mis. Desa Pojok Wates,
     * Bangsal Mojokerto, Ringinanom Nganjuk, Dsn. Ngampel Ringinrejo) tidak salah diklaim sebagai Kota Kediri.
     */
    private const OUTSIDE_KOTA_KEDIRI_REGEX = '/\b(?:KAB\.?|KABUPATEN|DESA|DS\.?|DSN\.?|NGANJUK|MOJOKERTO|MALANG|TULUNGAGUNG|BLITAR|MADIUN|LAMONGAN|SIDOARJO|SURABAYA|JAKARTA|TANGERANG|BOGOR|BANDUNG|BEKASI|DEMAK|SEMARANG|TEGAL|SUBANG|SUMEDANG|WONOSOBO|KUNINGAN|PURWAKARTA|PRABUMULIH|LAMPUNG|TARAKAN|BOJONGSOANG|BOROBUDUR|SENTOLO|MRANGGEN|GAMPENGREJO|RINGINREJO|SEMEN|NGASEM|WATES|BANYAKAN|GROGOL|TAROKAN|MOJO|PUNCU|GURAH|PARE|PLEMAHAN|NGADILUWIH|PRAMBON|BAGOR|REJOSO|PATIANROWO|TANJUNGANOM|MARON|DANDER|KEPUNG|KANDAT|KUNJANG|PAPAR|PLOSOKLATEN|KAYEN\s+KIDUL|PURWOASRI|KANDANGAN|KALIPARE|PAITON|PROBOLINGGO|PONCOKUSUMO|KALISAT|JEMBER|NGAWI|KARANGJATI|INDRAMAYU|SERANG|PEMALANG|BEJI|PASURUAN|KUANTAN|KLATEN|LUMAJANG|PANJANG|SAMPANG|PRAMBON|NGORO)\b/iu';

    private const OUTSIDE_REGION_ONLY_REGEX = '/\b(?:KAB\.?|KABUPATEN|NGANJUK|MOJOKERTO|MALANG|TULUNGAGUNG|BLITAR|MADIUN|LAMONGAN|SIDOARJO|SURABAYA|JAKARTA|TANGERANG|BOGOR|BANDUNG|BEKASI|DEMAK|SEMARANG|TEGAL|SUBANG|SUMEDANG|WONOSOBO|KUNINGAN|PURWAKARTA|PRABUMULIH|LAMPUNG|TARAKAN|BOJONGSOANG|BOROBUDUR|SENTOLO|MRANGGEN|GAMPENGREJO|RINGINREJO|SEMEN|NGASEM|WATES|BANYAKAN|GROGOL|TAROKAN|MOJO|PUNCU|GURAH|PARE|PLEMAHAN|NGADILUWIH|PRAMBON|BAGOR|REJOSO|PATIANROWO|TANJUNGANOM|MARON|DANDER|KEPUNG|KANDAT|KUNJANG|PAPAR|PLOSOKLATEN|KAYEN\s+KIDUL|PURWOASRI|KANDANGAN|KALIPARE|PAITON|PROBOLINGGO|PONCOKUSUMO|KALISAT|JEMBER|NGAWI|KARANGJATI|INDRAMAYU|SERANG|PEMALANG|BEJI|PASURUAN|KUANTAN|KLATEN|LUMAJANG|PANJANG|SAMPANG|NGORO)\b/iu';

    public function __construct(
        private CsvImportService $csvImportService
    ) {}

    /**
     * Parse file Excel (.xlsx) atau CSV mustahik, validasi seluruh baris, lalu stage ke disk private.
     *
     * @return array{rows: Collection<int, array<string, mixed>>, summary: array<string, int>, file_name: string}
     */
    public function parseAndStage(
        UploadedFile $file,
        string $sessionKey = self::SESSION_KEY,
        ?string $defaultKategori = null,
    ): array {
        $parsed = $this->parse($file, allowEmptyKategori: false, defaultKategori: $defaultKategori);
        $rows = $parsed['rows'];
        $summary = $parsed['summary'];

        $this->cleanupPreviousPreview($sessionKey);

        $previewPath = 'temp_mustahik_import/'.Str::uuid()->toString().'.json';
        $encoded = json_encode($rows->all(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        if (! Storage::disk('private')->put($previewPath, $encoded)) {
            throw new InvalidArgumentException('Gagal menyiapkan data pratinjau di server.');
        }

        session([
            $sessionKey => [
                'preview_path' => $previewPath,
                'file_name' => $file->getClientOriginalName(),
            ],
        ]);

        return [
            'rows' => $rows,
            'summary' => $summary,
            'file_name' => $file->getClientOriginalName(),
        ];
    }

    /**
     * Parse file Excel (.xlsx) atau CSV menjadi koleksi baris tervalidasi.
     *
     * @return array{rows: Collection<int, array<string, mixed>>, summary: array<string, int>}
     */
    public function parse(
        UploadedFile $file,
        bool $allowEmptyKategori = false,
        ?string $defaultKategori = null,
    ): array {
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if ($ext === '') {
            $ext = strtolower(pathinfo((string) $file->getClientOriginalName(), PATHINFO_EXTENSION));
        }

        if (in_array($ext, ['csv', 'txt'], true)) {
            [$headerMap, $dataRows, $blankRows] = $this->readCsvRows($file);
        } else {
            [$headers, $dataRows, $blankRows] = $this->readXlsxSheet($file);
            $headerMap = $this->mapHeaders($headers);
        }

        $isKelompokFormat = $this->isKelompokFormat($headerMap);
        $this->assertRequiredHeaders($headerMap, $allowEmptyKategori || $defaultKategori !== null || $isKelompokFormat);

        if (count($dataRows) > self::MAX_ROWS) {
            throw new InvalidArgumentException('Jumlah baris melebihi batas '.number_format(self::MAX_ROWS, 0, ',', '.').' baris per file.');
        }

        if ($dataRows === []) {
            throw new InvalidArgumentException('Tidak ada baris data di dalam file yang diunggah.');
        }

        // Preload hash NIK & NRM yang sudah ada di DB agar pemeriksaan tetap O(1) per baris.
        [$existingNikHashes, $existingNrmHashes] = $this->preloadExistingHashes($dataRows, $headerMap);

        $seenNik = [];
        $seenNrm = [];
        $rows = collect();
        $validRows = 0;
        $errorRows = 0;
        $warningRows = 0;

        foreach ($dataRows as $rowNumber => $cells) {
            $row = $this->buildRow(
                (int) $rowNumber,
                $cells,
                $headerMap,
                $existingNikHashes,
                $existingNrmHashes,
                $seenNik,
                $seenNrm,
                $allowEmptyKategori,
                $defaultKategori,
                $isKelompokFormat,
            );
            $rows->push($row);

            if ($row['errors'] !== []) {
                $errorRows++;
            } else {
                $validRows++;
            }

            if ($row['warnings'] !== []) {
                $warningRows++;
            }
        }

        return [
            'rows' => $rows,
            'summary' => [
                'total_rows' => $rows->count(),
                'valid_rows' => $validRows,
                'error_rows' => $errorRows,
                'warning_rows' => $warningRows,
                'blank_rows' => $blankRows,
            ],
        ];
    }

    /**
     * Ekstrak nomor baris terpilih dari JSON (`selected_json`) atau array `selected[]`.
     *
     * @return array<int, int>
     */
    public function extractSelectedRowNumbers(mixed $selectedInput, ?string $selectedJson): array
    {
        if (is_string($selectedJson) && trim($selectedJson) !== '') {
            $decoded = json_decode($selectedJson, true);
            if (is_array($decoded)) {
                return array_values(array_unique(array_map('intval', array_filter($decoded, 'is_numeric'))));
            }
        }

        if (is_array($selectedInput)) {
            return array_values(array_unique(array_map('intval', array_filter($selectedInput, 'is_numeric'))));
        }

        return [];
    }

    /**
     * Simpan baris valid terpilih dari staging disk ke tabel mustahiks.
     *
     * @param  array<int, int|string>  $selectedRowNumbers
     * @return array{imported: int, skipped: int}|null
     */
    public function commitStaged(array $selectedRowNumbers, string $sessionKey = self::SESSION_KEY): ?array
    {
        $meta = session($sessionKey);
        if (! is_array($meta) || empty($meta['preview_path'])) {
            return null;
        }

        $previewPath = (string) $meta['preview_path'];
        if (! Storage::disk('private')->exists($previewPath)) {
            session()->forget($sessionKey);

            return null;
        }

        $decoded = json_decode((string) Storage::disk('private')->get($previewPath), true);
        if (! is_array($decoded) || $decoded === []) {
            $this->cleanupPreviousPreview($sessionKey);

            return null;
        }

        $rows = collect($decoded);
        $selected = array_map('strval', $selectedRowNumbers);
        $picked = $rows->filter(
            fn (array $row) => in_array((string) $row['row_number'], $selected, true)
                && ($row['errors'] ?? []) === []
        )->values();

        if ($picked->isEmpty()) {
            throw new InvalidArgumentException('Tidak ada baris valid yang dipilih untuk diimpor.');
        }

        $result = DB::transaction(function () use ($picked) {
            $imported = 0;
            $skipped = 0;

            foreach ($picked as $row) {
                $nik = $row['nik'] ?? null;
                $nrm = $row['nrm'] ?? null;

                $duplikat = ($nik !== null && $nik !== '' && Mustahik::withTrashed()->whereNik($nik)->exists())
                    || ($nrm !== null && $nrm !== '' && Mustahik::withTrashed()->whereNrm($nrm)->exists());

                if ($duplikat) {
                    $skipped++;

                    continue;
                }

                $mustahik = new Mustahik([
                    'nrm' => $nrm !== '' ? $nrm : null,
                    'nama' => $row['nama'],
                    'nik' => $nik !== '' ? $nik : null,
                    'jenis_kelamin' => $row['jenis_kelamin'] ?? null,
                    'tempat_lahir' => $row['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $row['tanggal_lahir'] ?? null,
                    'alamat' => $row['alamat'] ?? null,
                    'rt' => $row['rt'] ?? null,
                    'rw' => $row['rw'] ?? null,
                    'kelurahan' => $row['kelurahan'] ?? null,
                    'kecamatan' => $row['kecamatan'] ?? null,
                    'kode_pos' => $row['kode_pos'] ?? null,
                    'no_hp' => $row['no_hp'] ?? null,
                    'email' => $row['email'] ?? null,
                    'kontak' => $row['kontak'] ?? null,
                    'kategori' => $row['kategori'],
                    'desil' => $row['desil'] ?? null,
                    'status' => $row['status'] ?? StatusMustahikEnum::AKTIF->value,
                    'pekerjaan' => $row['pekerjaan'] ?? null,
                    'penanggung_jawab' => $row['penanggung_jawab'] ?? null,
                    'keterangan' => $row['keterangan'] ?? null,
                ]);

                if (! empty($row['tgl_registrasi'])) {
                    $registeredAt = Carbon::parse((string) $row['tgl_registrasi'])->startOfDay();
                    $mustahik->created_at = $registeredAt;
                    $mustahik->updated_at = $registeredAt;
                }

                $mustahik->save();

                $imported++;
            }

            return ['imported' => $imported, 'skipped' => $skipped];
        });

        $this->cleanupPreviousPreview($sessionKey);

        return $result;
    }

    public function cleanupPreviousPreview(string $sessionKey = self::SESSION_KEY): void
    {
        $prev = session($sessionKey);
        if (is_array($prev) && ! empty($prev['preview_path'])) {
            Storage::disk('private')->delete((string) $prev['preview_path']);
        }
        session()->forget($sessionKey);
    }

    /**
     * @return array{0: array<string, int>, 1: array<int, array<int, string>>, 2: int}
     */
    private function readCsvRows(UploadedFile $file): array
    {
        $parsed = $this->csvImportService->parse($file);
        if ($parsed->isEmpty()) {
            throw new InvalidArgumentException('File CSV kosong atau format header tidak sesuai.');
        }

        $firstRow = (array) $parsed->first();
        $headers = array_values(array_keys($firstRow));
        $headerMap = $this->mapHeaders($headers);

        $dataRows = [];
        $blankRows = 0;
        foreach ($parsed as $idx => $assoc) {
            $cells = array_values((array) $assoc);
            if ($this->isBlank($cells)) {
                $blankRows++;

                continue;
            }
            $dataRows[$idx + 2] = $cells;
        }

        return [$headerMap, $dataRows, $blankRows];
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, string>>, 2: int}
     */
    private function readXlsxSheet(UploadedFile $file): array
    {
        $zip = new ZipArchive;
        if ($zip->open((string) $file->getRealPath()) !== true) {
            throw new InvalidArgumentException('File bukan Excel (.xlsx) yang valid.');
        }

        try {
            $sheetXml = $this->firstWorksheetXml($zip);
            if ($sheetXml === null) {
                throw new InvalidArgumentException('Sheet data tidak ditemukan di dalam file Excel.');
            }

            $sharedStrings = $this->readSharedStrings($zip);
        } finally {
            $zip->close();
        }

        $dom = $this->loadXml($sheetXml);
        if ($dom === null) {
            throw new InvalidArgumentException('Isi sheet Excel tidak bisa dibaca.');
        }

        $all = [];
        foreach ($dom->getElementsByTagName('row') as $rowEl) {
            $rowNumber = (int) $rowEl->getAttribute('r');
            $cells = [];
            foreach ($rowEl->getElementsByTagName('c') as $cellEl) {
                if (! $cellEl instanceof DOMElement) {
                    continue;
                }
                $cells[$this->columnIndex($cellEl->getAttribute('r'))] = $this->cellValue($cellEl, $sharedStrings);
            }
            $all[$rowNumber] = $cells;
        }

        if ($all === []) {
            throw new InvalidArgumentException('File Excel kosong.');
        }

        ksort($all);

        $headerKey = array_key_first($all);
        $headers = $headerKey !== null ? $all[$headerKey] : null;
        if ($headers === null) {
            throw new InvalidArgumentException('Header tabel tidak ditemukan di baris pertama.');
        }
        unset($all[$headerKey]);

        $blankRows = 0;
        $dataRows = [];
        foreach ($all as $rowNumber => $cells) {
            if ($this->isBlank($cells)) {
                $blankRows++;

                continue;
            }
            $dataRows[$rowNumber] = $cells;
        }

        return [$headers, $dataRows, $blankRows];
    }

    private function firstWorksheetXml(ZipArchive $zip): ?string
    {
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        if (is_string($sheet)) {
            return $sheet;
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && preg_match('#^xl/worksheets/sheet\d*\.xml$#', $name)) {
                return $zip->getFromIndex($i) ?: null;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if (! is_string($xml) || $xml === '') {
            return [];
        }

        $dom = $this->loadXml($xml);
        if ($dom === null) {
            return [];
        }

        $strings = [];
        foreach ($dom->getElementsByTagName('si') as $si) {
            $text = '';
            foreach ($si->getElementsByTagName('t') as $t) {
                $text .= $t->textContent;
            }
            $strings[] = $text;
        }

        return $strings;
    }

    private function loadXml(string $xml): ?DOMDocument
    {
        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument;
        $ok = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $ok ? $dom : null;
    }

    private function columnIndex(string $ref): int
    {
        $letters = strtoupper((string) preg_replace('/[^A-Za-z]/', '', $ref));
        $index = 0;
        foreach (str_split($letters) as $char) {
            $index = $index * 26 + (ord($char) - 64);
        }

        return $index - 1;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    private function cellValue(DOMElement $cell, array $sharedStrings): string
    {
        $type = $cell->getAttribute('t');

        if ($type === 'inlineStr') {
            $text = '';
            foreach ($cell->getElementsByTagName('t') as $t) {
                $text .= $t->textContent;
            }

            return trim($text);
        }

        $value = '';
        foreach ($cell->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'v') {
                $value = $child->textContent;

                break;
            }
        }

        if ($type === 's') {
            return trim($sharedStrings[(int) $value] ?? '');
        }

        return trim($value);
    }

    /**
     * @param  array<int, string>  $cells
     */
    private function isBlank(array $cells): bool
    {
        foreach ($cells as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $headers
     * @return array<string, int>
     */
    private function mapHeaders(array $headers): array
    {
        $map = [];
        foreach ($headers as $index => $label) {
            $key = $this->normalizeHeader((string) $label);
            if ($key !== '' && isset(self::HEADER_ALIASES[$key])) {
                $canonical = self::HEADER_ALIASES[$key];
                if (! isset($map[$canonical])) {
                    $map[$canonical] = (int) $index;
                }
            }
        }

        return $map;
    }

    private function normalizeHeader(string $header): string
    {
        $header = html_entity_decode($header, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $header = trim($header);
        $header = str_replace(['_', '.'], ' ', $header);
        $header = (string) preg_replace('/\s+/', ' ', $header);

        return mb_strtolower($header);
    }

    private function isKelompokFormat(array $headerMap): bool
    {
        return isset($headerMap['jml_anggota']);
    }

    /**
     * @param  array<string, int>  $headerMap
     */
    private function assertRequiredHeaders(array $headerMap, bool $allowMissingKategori = false): void
    {
        $required = $allowMissingKategori ? ['nama'] : ['nama', 'kategori'];
        $missing = [];
        foreach ($required as $col) {
            if (! isset($headerMap[$col])) {
                $missing[] = $col;
            }
        }

        if ($missing !== []) {
            throw new InvalidArgumentException(
                'Kolom wajib tidak ditemukan: '.implode(', ', $missing).'. Unduh & gunakan template resmi Excel Mustahik atau export SIMBA yang memiliki kolom Nama.'
            );
        }
    }

    /**
     * Preload seluruh nik_hash dan nrm_hash yang ada di file dalam query ber-chunk.
     *
     * @param  array<int, array<int, string>>  $dataRows
     * @param  array<string, int>  $headerMap
     * @return array{0: array<string, true>, 1: array<string, true>}
     */
    private function preloadExistingHashes(array $dataRows, array $headerMap): array
    {
        $nikHashes = [];
        $nrmHashes = [];
        $nikCol = $headerMap['nik'] ?? null;
        $nrmCol = $headerMap['nrm'] ?? null;

        foreach ($dataRows as $cells) {
            if ($nikCol !== null) {
                $nik = (string) preg_replace('/\s+/', '', trim((string) ($cells[$nikCol] ?? '')));
                if ($nik !== '' && preg_match('/^\d{16}$/', $nik)) {
                    $h = PiiCrypto::hashId($nik);
                    if ($h !== null) {
                        $nikHashes[$h] = $h;
                    }
                    $predictedNrmHash = PiiCrypto::hashId(Mustahik::NRM_PREFIX.$nik);
                    if ($predictedNrmHash !== null) {
                        $nrmHashes[$predictedNrmHash] = $predictedNrmHash;
                    }
                }
            }

            if ($nrmCol !== null) {
                $nrm = (string) preg_replace('/\s+/', '', trim((string) ($cells[$nrmCol] ?? '')));
                if ($nrm !== '' && ! str_contains(strtoupper($nrm), 'E+')) {
                    $h = PiiCrypto::hashId($nrm);
                    if ($h !== null) {
                        $nrmHashes[$h] = $h;
                    }
                }
            }
        }

        $existingNik = [];
        foreach (array_chunk(array_values($nikHashes), 500) as $chunk) {
            Mustahik::withTrashed()
                ->whereIn('nik_hash', $chunk)
                ->pluck('nik_hash')
                ->each(function ($hash) use (&$existingNik): void {
                    if (is_string($hash) && $hash !== '') {
                        $existingNik[$hash] = true;
                    }
                });
        }

        $existingNrm = [];
        foreach (array_chunk(array_values($nrmHashes), 500) as $chunk) {
            Mustahik::withTrashed()
                ->whereIn('nrm_hash', $chunk)
                ->pluck('nrm_hash')
                ->each(function ($hash) use (&$existingNrm): void {
                    if (is_string($hash) && $hash !== '') {
                        $existingNrm[$hash] = true;
                    }
                });
        }

        return [$existingNik, $existingNrm];
    }

    /**
     * @param  array<int, string>  $cells
     * @param  array<string, int>  $headerMap
     * @param  array<string, true>  $existingNikHashes
     * @param  array<string, true>  $existingNrmHashes
     * @param  array<string, int>  $seenNik
     * @param  array<string, int>  $seenNrm
     * @return array<string, mixed>
     */
    private function buildRow(
        int $rowNumber,
        array $cells,
        array $headerMap,
        array $existingNikHashes,
        array $existingNrmHashes,
        array &$seenNik,
        array &$seenNrm,
        bool $allowEmptyKategori = false,
        ?string $defaultKategori = null,
        bool $isKelompokFormat = false,
    ): array {
        $get = function (string $field) use ($cells, $headerMap): string {
            $index = $headerMap[$field] ?? null;
            if ($index === null) {
                return '';
            }

            $decoded = html_entity_decode((string) ($cells[$index] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');

            return trim((string) preg_replace('/\s+/', ' ', $decoded));
        };

        $errors = [];
        $warnings = [];

        $nama = $get('nama');
        $tglRegRaw = $get('tgl_registrasi');
        $nrmRaw = (string) preg_replace('/\s+/', '', $get('nrm'));
        $nikRaw = (string) preg_replace('/\s+/', '', $get('nik'));
        $jkRaw = $get('jenis_kelamin');
        $tempatLahir = $get('tempat_lahir');
        $tglLahirRaw = $get('tanggal_lahir');
        $alamatRaw = $get('alamat');
        $rt = $get('rt');
        $rw = $get('rw');
        $kelurahanRaw = $get('kelurahan');
        $kecamatanRaw = $get('kecamatan');
        $kodePosRaw = (string) preg_replace('/\s+/', '', $get('kode_pos'));
        $noHpRaw = $get('no_hp');
        $teleponRaw = $get('telepon');
        $email = $get('email');
        $kontak = $get('kontak');
        $kategoriRaw = $get('kategori');
        $desilRaw = $get('desil');
        $statusRaw = $get('status');
        $pekerjaan = $get('pekerjaan');
        $penanggungJawab = $get('penanggung_jawab');
        $jmlAnggotaRaw = $get('jml_anggota');
        $keterangan = $get('keterangan');

        if ($isKelompokFormat) {
            if ($pekerjaan !== '' && ! str_starts_with(mb_strtolower($pekerjaan), 'lembaga')) {
                $pekerjaan = mb_substr('Lembaga - '.$pekerjaan, 0, 100);
            }
            if ($jmlAnggotaRaw !== '') {
                $anggotaNote = 'Jml Anggota: '.$jmlAnggotaRaw;
                if ($keterangan === '') {
                    $keterangan = 'Lembaga ('.$anggotaNote.')';
                } elseif (! str_contains(mb_strtolower($keterangan), 'anggota')) {
                    $keterangan .= ' | '.$anggotaNote;
                }
            }
        }

        // Pecah otomatis alamat gabungan SIMBA bila kolom RT/RW/Kelurahan/Kecamatan belum terisi terpisah.
        $alamat = $alamatRaw;
        if ($alamatRaw !== '' && $rt === '' && $rw === '' && $kelurahanRaw === '' && $kecamatanRaw === '') {
            $split = $this->splitConcatenatedAlamat($alamatRaw);
            $alamat = $split['alamat'];
            $rt = $split['rt'] ?? '';
            $rw = $split['rw'] ?? '';
            $kelurahanRaw = $split['kelurahan'] ?? '';
            $kecamatanRaw = $split['kecamatan'] ?? '';
            if ($kodePosRaw === '' && ! empty($split['kode_pos'])) {
                $kodePosRaw = $split['kode_pos'];
            }
        }

        // Nama
        if ($nama === '') {
            $errors[] = 'Nama wajib diisi.';
        } elseif (mb_strlen($nama) > 255) {
            $errors[] = 'Nama maksimal 255 karakter.';
        }

        // NRM (opsional — jika kosong dan NIK terisi 16 digit, otomatis = 35713001 + NIK)
        $nrm = null;
        if ($nrmRaw !== '') {
            if (preg_match('/E\+\d+/i', $nrmRaw)) {
                $errors[] = 'Format NRM rusak akibat notasi ilmiah Excel ("'.$nrmRaw.'"). Gunakan kolom NRM bertipe Text pada template.';
            } elseif (mb_strlen($nrmRaw) > 50) {
                $errors[] = 'NRM maksimal 50 karakter.';
            } else {
                $nrm = $nrmRaw;
                $nrmHash = PiiCrypto::hashId($nrm);
                if ($nrmHash !== null && isset($existingNrmHashes[$nrmHash])) {
                    $errors[] = 'NRM sudah terdaftar di database.';
                } elseif (isset($seenNrm[$nrm])) {
                    $errors[] = 'NRM ganda di file (baris '.$seenNrm[$nrm].').';
                } else {
                    $seenNrm[$nrm] = $rowNumber;
                }
            }
        }

        // NIK (opsional tapi jika diisi harus 16 digit & unik)
        $nik = null;
        if ($nikRaw !== '') {
            if (preg_match('/E\+\d+/i', $nikRaw)) {
                $errors[] = 'Format NIK rusak akibat notasi ilmiah Excel ("'.$nikRaw.'"). Gunakan kolom NIK bertipe Text pada template.';
            } elseif (! preg_match('/^\d{16}$/', $nikRaw)) {
                $errors[] = 'NIK harus tepat 16 digit angka: "'.$nikRaw.'".';
            } else {
                $nik = $nikRaw;
                $nikHash = PiiCrypto::hashId($nik);
                if ($nikHash !== null && isset($existingNikHashes[$nikHash])) {
                    $errors[] = 'NIK sudah terdaftar di database.';
                } elseif (isset($seenNik[$nik])) {
                    $errors[] = 'NIK ganda di file (baris '.$seenNik[$nik].').';
                } else {
                    $seenNik[$nik] = $rowNumber;
                }
            }
        }

        $predictedNrm = $nrm ?? ($nik !== null ? Mustahik::generateNrmFromNik($nik) : null);
        if ($nrm === null && $predictedNrm !== null && $errors === []) {
            $predictedHash = PiiCrypto::hashId($predictedNrm);
            if ($predictedHash !== null && isset($existingNrmHashes[$predictedHash])) {
                $errors[] = 'NRM otomatis ('.$predictedNrm.') sudah terdaftar di database.';
            } elseif (isset($seenNrm[$predictedNrm])) {
                $errors[] = 'NRM otomatis bentrok dengan baris '.$seenNrm[$predictedNrm].'.';
            } else {
                $seenNrm[$predictedNrm] = $rowNumber;
            }
        }

        // Jenis Kelamin
        $jenisKelamin = $this->normalizeJenisKelamin($jkRaw);
        if ($jkRaw !== '' && $jenisKelamin === null) {
            $errors[] = 'Jenis kelamin tidak dikenali ("'.$jkRaw.'"). Gunakan LAKI-LAKI atau PEREMPUAN.';
        }

        // Tanggal Registrasi (opsional)
        $tglRegistrasi = null;
        if ($tglRegRaw !== '') {
            $tglRegistrasi = $this->parsePastDate($tglRegRaw);
            if ($tglRegistrasi === null) {
                $errors[] = 'Tanggal registrasi tidak valid ("'.$tglRegRaw.'"). Gunakan format dd/mm/yyyy atau yyyy-mm-dd.';
            }
        }

        // Tanggal Lahir
        $tanggalLahir = null;
        if ($tglLahirRaw !== '') {
            $tanggalLahir = $this->parsePastDate($tglLahirRaw);
            if ($tanggalLahir === null) {
                $errors[] = 'Tanggal lahir tidak valid ("'.$tglLahirRaw.'"). Gunakan format dd/mm/yyyy atau yyyy-mm-dd.';
            }
        }

        // Wilayah Kota Kediri (normalisasi + isi otomatis kecamatan & kode pos jika kelurahan dikenal)
        $kelurahan = $kelurahanRaw !== '' ? $kelurahanRaw : null;
        $kecamatan = $kecamatanRaw !== '' ? $kecamatanRaw : null;
        $kodePos = $kodePosRaw !== '' ? $kodePosRaw : null;

        $isOutsideKecamatan = $kecamatan !== null && ! $this->isKotaKediriKecamatan($kecamatan);
        $hasKabupatenHint = preg_match('/\b(?:KAB\.?|KABUPATEN)\s+KEDIRI\b/iu', $alamatRaw) === 1;
        $isOutsideVillagePrefix = $kelurahan !== null
            && preg_match('/^\s*(?:DS\.?|DESA)\b/iu', $kelurahan) === 1
            && ($hasKabupatenHint
                || ! ($kecamatan !== null
                    && ! $isOutsideKecamatan
                    && WilayahKediri::getKecamatanByKelurahan($this->normalizeSimbaKelurahanTypo($kelurahan)) === WilayahKediri::normalizeKecamatan($kecamatan)));

        if ($kelurahan !== null && ! $isOutsideVillagePrefix && ! $isOutsideKecamatan) {
            $kelCandidate = $this->normalizeSimbaKelurahanTypo($kelurahan);
            $matchedKec = WilayahKediri::getKecamatanByKelurahan($kelCandidate);
            if ($matchedKec !== null) {
                $kelurahan = WilayahKediri::normalizeKelurahan($kelCandidate);
                $kecamatan = $kecamatan !== null && $this->isKotaKediriKecamatan($kecamatan) ? $kecamatan : $matchedKec;
                $kodePos = $kodePos !== null ? $kodePos : WilayahKediri::getKodePosByKelurahan($kelurahan);
            }
        }

        if ($kecamatan !== null) {
            $normKec = WilayahKediri::normalizeKecamatan($kecamatan);
            if (array_key_exists($normKec, WilayahKediri::DATA)) {
                $kecamatan = $normKec;
            }
        }

        if ($rt !== '' && mb_strlen($rt) > 10) {
            $errors[] = 'RT maksimal 10 karakter.';
        }
        if ($rw !== '' && mb_strlen($rw) > 10) {
            $errors[] = 'RW maksimal 10 karakter.';
        }
        if ($kelurahan !== null && mb_strlen($kelurahan) > 50) {
            $errors[] = 'Kelurahan maksimal 50 karakter.';
        }
        if ($kecamatan !== null && mb_strlen($kecamatan) > 50) {
            $errors[] = 'Kecamatan maksimal 50 karakter.';
        }
        if ($kodePos !== null && mb_strlen($kodePos) > 10) {
            $errors[] = 'Kode pos maksimal 10 karakter.';
        }

        // No HP (prioritaskan kolom Handphone/No HP, fallback Telepon; abaikan nilai kosong/'0')
        $noHp = $this->normalizePhone($noHpRaw) ?? $this->normalizePhone($teleponRaw);
        if ($noHp !== null && mb_strlen($noHp) > 20) {
            $errors[] = 'No. HP maksimal 20 karakter.';
        }

        // Email
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid: "'.$email.'".';
        }

        // Kategori Asnaf (wajib untuk impor; opsional saat hanya konversi file SIMBA ke template)
        $kategoriLower = mb_strtolower($kategoriRaw);
        $kategori = null;
        if ($kategoriRaw === '') {
            if ($defaultKategori !== null && KategoriMustahikEnum::tryFrom($defaultKategori) !== null) {
                $kategori = $defaultKategori;
            } elseif ($isKelompokFormat) {
                $kategori = KategoriMustahikEnum::LAINNYA->value;
                $warnings[] = 'Mustahik kelompok/lembaga dipetakan ke kategori "lainnya".';
            } elseif (! $allowEmptyKategori) {
                $errors[] = 'Kategori asnaf wajib diisi (fakir / miskin / lainnya) atau pilih Kategori Default.';
            }
        } elseif (KategoriMustahikEnum::tryFrom($kategoriLower) !== null) {
            $kategori = $kategoriLower;
        } elseif (isset(self::EXTRA_ASNAF_ALIASES[$kategoriLower])) {
            $kategori = self::EXTRA_ASNAF_ALIASES[$kategoriLower];
            $warnings[] = 'Kategori "'.$kategoriRaw.'" dipetakan otomatis ke "lainnya".';
        } else {
            $errors[] = 'Kategori tidak valid ("'.$kategoriRaw.'"). Gunakan fakir, miskin, atau lainnya.';
        }

        // Desil (1..10)
        $desil = null;
        if ($desilRaw !== '') {
            if (! ctype_digit($desilRaw) || (int) $desilRaw < 1 || (int) $desilRaw > 10) {
                $errors[] = 'Desil harus bilangan bulat 1 sampai 10.';
            } else {
                $desil = (int) $desilRaw;
            }
        }

        // Status
        $statusLower = mb_strtolower($statusRaw);
        if ($statusRaw === '') {
            $status = StatusMustahikEnum::AKTIF->value;
        } elseif (StatusMustahikEnum::tryFrom($statusLower) !== null) {
            $status = $statusLower;
        } elseif (in_array($statusLower, ['tidak aktif', 'non-aktif', 'non aktif'], true)) {
            $status = StatusMustahikEnum::NONAKTIF->value;
        } else {
            $errors[] = 'Status tidak valid ("'.$statusRaw.'"). Gunakan aktif atau nonaktif.';
            $status = null;
        }

        // Panjang field teks tambahan
        if (mb_strlen($tempatLahir) > 100) {
            $errors[] = 'Tempat lahir maksimal 100 karakter.';
        }
        if (mb_strlen($pekerjaan) > 100) {
            $errors[] = 'Pekerjaan maksimal 100 karakter.';
        }
        if (mb_strlen($penanggungJawab) > 255) {
            $errors[] = 'Penanggung jawab maksimal 255 karakter.';
        }
        if (mb_strlen($kontak) > 255) {
            $errors[] = 'Kontak maksimal 255 karakter.';
        }
        if (mb_strlen($alamat) > 1000) {
            $errors[] = 'Alamat maksimal 1000 karakter.';
        }
        if (mb_strlen($keterangan) > 1000) {
            $errors[] = 'Keterangan maksimal 1000 karakter.';
        }

        return [
            'row_number' => $rowNumber,
            'tgl_registrasi' => $tglRegistrasi,
            'nrm' => $nrm,
            'predicted_nrm' => $predictedNrm,
            'nama' => $nama,
            'nik' => $nik,
            'jenis_kelamin' => $jenisKelamin,
            'tempat_lahir' => $tempatLahir !== '' ? $tempatLahir : null,
            'tanggal_lahir' => $tanggalLahir,
            'alamat' => $alamat !== '' ? $alamat : null,
            'rt' => $rt !== '' ? $rt : null,
            'rw' => $rw !== '' ? $rw : null,
            'kelurahan' => $kelurahan,
            'kecamatan' => $kecamatan,
            'kode_pos' => $kodePos,
            'no_hp' => $noHp,
            'email' => $email !== '' ? $email : null,
            'kontak' => $kontak !== '' ? $kontak : null,
            'kategori' => $kategori,
            'desil' => $desil,
            'status' => $status,
            'pekerjaan' => $pekerjaan !== '' ? $pekerjaan : null,
            'penanggung_jawab' => $penanggungJawab !== '' ? $penanggungJawab : null,
            'keterangan' => $keterangan !== '' ? $keterangan : null,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    private function normalizeJenisKelamin(string $raw): ?string
    {
        $val = mb_strtoupper(trim($raw));
        if ($val === '') {
            return null;
        }

        if (in_array($val, ['L', 'LK', 'LAKI', 'LAKI-LAKI', 'LAKI LAKI', 'PRIA'], true)) {
            return 'LAKI-LAKI';
        }

        if (in_array($val, ['P', 'PR', 'PEREMPUAN', 'WANITA'], true)) {
            return 'PEREMPUAN';
        }

        return null;
    }

    /**
     * Pecah alamat gabungan dari export SIMBA, misalnya:
     * "BOTOLENGKET RT. 01 RW. 05 KEL. BUJEL KEC. MOJOROTO KOTA KEDIRI"
     * atau "JL. SUNAN DRAJAT NO. 15 RT. 02 RW. 04 KEL. REJOMULYO KEC. KOTA KEDIRI".
     *
     * @return array{alamat: string, rt: ?string, rw: ?string, kelurahan: ?string, kecamatan: ?string, kode_pos: ?string}
     */
    public function splitConcatenatedAlamat(string $raw): array
    {
        $text = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/', ' ', $text));
        if ($text === '') {
            return ['alamat' => '', 'rt' => null, 'rw' => null, 'kelurahan' => null, 'kecamatan' => null, 'kode_pos' => null];
        }

        // Normalisasi variasi typo struktur SIMBA sebelum pemecahan.
        $text = (string) preg_replace('/\bDSN\.?\s*\/\s*DS\.?\s*/iu', 'DS. ', $text);
        $text = (string) preg_replace('/\bKEL\.?\s*\/\s*DESA\s*/iu', 'DESA ', $text);
        $text = (string) preg_replace('/\bKEC\s*BANDAR\s*KIDUL(?=\s|\.)/iu', 'KEL. BANDAR KIDUL', $text);
        $text = (string) preg_replace('/\bKEL\s*\.\s*/iu', 'KEL. ', $text);
        $text = (string) preg_replace('/\b(KEL|DS)\.\s*(?:KEL|DS)\.\s*/iu', '$1. ', $text);
        $text = (string) preg_replace('/\bKEL\.?\s*\.\s*/iu', 'KEL. ', $text);
        $text = (string) preg_replace(
            '/(\b(?:KEL|KELURAHAN|DS|DESA)(?:\.\s*|\s+)(?:(?!\b(?:RT|RW|KEL|KELURAHAN|DS|DESA|KEC|KECAMATAN)\b)[^\r\n])+?)\s+\b(?:KEL|KE|KRC)\.?\s+(M(?:O?JO+RO+TO?|JROTO)|PESANTREN|KOT[AE])\b(?!\s+\bKEC(?:AMATAN)?\b)/iu',
            '$1 KEC. $2',
            $text
        );
        $text = (string) preg_replace('/\b(KE|KRC)\.\s*(?=[A-Z])/iu', 'KEC. ', $text);
        $text = (string) preg_replace('/\bKEC(?:AMATAN)?\.?\s*(M(?:JO|OJOOR|OJOROR|OJ)RO?T?O?)\b/iu', 'KEC. MOJOROTO', $text);
        $text = (string) preg_replace('/\bKEC(?:AMATAN)?\.?\s*KOTE(?=\s|$)/iu', 'KEC. KOTA', $text);
        $text = (string) preg_replace('/\bKOTA\s+KDR\b/iu', 'KOTA KEDIRI', $text);
        $text = (string) preg_replace('/\b(KOTS|KOTQA|KOTE)\s+KEDIRI\b/iu', 'KOTA KEDIRI', $text);
        $text = (string) preg_replace('/\bKOTA\s+KEDIR\b$/iu', 'KOTA KEDIRI', $text);
        // Bersihkan placeholder kosong "RT. RW." atau "RT/RW" tanpa nomor agar tidak ikut ke kolom kecamatan/alamat.
        $kodePosFromPlaceholder = null;
        if (preg_match('/\bRT\.?\s*\/\s*RW\.?\s+(\d{5})\b/i', $text, $pm5)) {
            $kodePosFromPlaceholder = $pm5[1];
            $text = trim((string) preg_replace('/\s*\bRT\.?\s*\/\s*RW\.?\s+(?=\d{5}\b)/i', ' ', $text));
        }
        $text = trim((string) preg_replace('/\s*\bRT\.?\s*(?:\/\s*RW\.?\s*)?(?:RW\.?)?(?=(?:\s+(?:KAB|KOTA|DESA|DS|KEL|KEC)\b|$))(?!\s*[\/:\-]?\s*\d)/iu', '', $text));
        $text = trim((string) preg_replace('/\s+/', ' ', $text));

        $earliestPos = null;
        $recordPos = static function (int $pos) use (&$earliestPos): void {
            if ($earliestPos === null || $pos < $earliestPos) {
                $earliestPos = $pos;
            }
        };

        $rt = null;
        $rw = null;

        if (preg_match('/\bRT\.?\s*\/\s*(?:RW|TW|RE|R2W)\.?\s*[\/:\s]?\s*(\d{1,3})\s*[\/\-]\s*(\d{1,3})\b/i', $text, $m, PREG_OFFSET_CAPTURE)) {
            $rt = $m[1][0];
            $rw = $m[2][0];
            $recordPos($m[0][1]);
        } elseif (preg_match('/\bRT\.?\s*(\d{1,3})\s*[\/\-]\s*(?:(?:RW|TW|RE|R2W)\.?\s*)?(\d{1,3})\b/i', $text, $m, PREG_OFFSET_CAPTURE)) {
            $rt = $m[1][0];
            $rw = $m[2][0];
            $recordPos($m[0][1]);
        } else {
            if (preg_match('/\bRT\.?\s*(\d{1,3})\b/i', $text, $m, PREG_OFFSET_CAPTURE)) {
                $rt = $m[1][0];
                $recordPos($m[0][1]);
            }
            if (preg_match('/(?:(?<=\d)|\b)(?:RW|TW|RE|R2W)\.?\s*(\d{1,3})\b/i', $text, $m, PREG_OFFSET_CAPTURE)) {
                $rw = $m[1][0];
                $recordPos($m[0][1]);
            }
            if ($rt === null && $rw === null && preg_match('/\b(0\d{2})\s*[\/\-]\s*(0\d{2})\b/', $text, $m, PREG_OFFSET_CAPTURE)) {
                $rt = $m[1][0];
                $rw = $m[2][0];
                $recordPos($m[0][1]);
            }
        }

        if ($rt !== null && (int) $rt === 0) {
            $rt = null;
        }
        if ($rw !== null && (int) $rw === 0) {
            $rw = null;
        }

        $kecamatan = null;
        if (preg_match_all('/(?:^|\s|\.)(?:KEC\.|KEC(?=\s|\.)|KECAMATAN\b\.?)\s*([^\r\n]+?)(?=(?:\s+\b(?:RT\.?\s*\d+|DESA|DS\.|KEL\.|KELURAHAN)\b|$))/iu', $text, $allKec, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
            $recordPos($allKec[0][0][1]);
            $pickedKec = end($allKec);
            $rawKecBody = trim((string) preg_replace('/^[\s\.]*(?:KEC(?:AMATAN)?\.?\s*)/iu', '', trim($pickedKec[0][0])));
            $kecText = 'KEC. '.$rawKecBody;
            if (preg_match('/^KEC\.\s+KOTA(?:(?:\s|\.)+KOTA)?(?:\s|\.)+KEDIRI(?:\s+\d{5})?$/iu', $kecText)) {
                $kecamatan = 'KEC. KOTA';
            } else {
                $kecNoKediri = trim((string) preg_replace('/(?:\s|\.)+(?:(?:KOTA|KAB\.?|KABUPATEN)(?:\s|\.)+)+KEDIRI(?:\s+\d{5})?$/iu', '', $kecText));
                $kecNoKediri = trim((string) preg_replace('/[\s\.\-]+$/', '', $kecNoKediri));
                $kecamatan = $kecNoKediri !== '' ? $kecNoKediri : $kecText;
            }
        }

        $kelurahan = null;
        if (preg_match_all('/(?<!BALAI\s)(?<!KANTOR\s)(?:^|\s|\.)(KEL\.|KEL(?=\s|\.)|KELURAHAN\b\.?|DS\.|DS(?=\s|\.)|DESA\b\.?)\s*([^\r\n]+?)(?=(?:\s|\.)+\b(?:RT\b|RW\b|KEC\b|KECAMATAN\b|KEL\.|KELURAHAN\b|DS\.|DESA\b)|$)/iu', $text, $allKel, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
            $pickedKel = end($allKel);
            $recordPos($pickedKel[0][1]);
            $prefix = mb_strtoupper(rtrim(trim($pickedKel[1][0]), '.'));
            $prefixNormalized = match ($prefix) {
                'DESA' => 'DESA',
                'DS' => 'DS.',
                'KELURAHAN' => 'KELURAHAN',
                default => 'KEL.',
            };
            $body = ltrim(trim($pickedKel[2][0]), '. ');
            // Bersihkan bila ada sisipan RT/RW di belakang kelurahan (misal "TOSAREN RT.011 RW.004").
            $body = trim((string) preg_replace('/\s*\bRT\.?\s*\d{1,3}.*$/iu', '', $body));
            $bodyNoKediri = trim((string) preg_replace('/(?:\s|\.)+(?:(?:KOTA|KAB\.?|KABUPATEN)(?:\s|\.)+)+KEDIRI(?:\s+\d{5})?$/iu', '', $body));
            $cleanBody = trim((string) preg_replace('/[\s\.\-]+$/', '', $bodyNoKediri !== '' ? $bodyNoKediri : $body));
            if ($cleanBody !== '') {
                $kelurahan = $prefixNormalized.' '.$cleanBody;
            }
        }

        $kodePos = $kodePosFromPlaceholder;
        if (preg_match('/\b(\d{5})\s*$/', $text, $pm)) {
            $kodePos = $pm[1];
            if ($kecamatan !== null) {
                $kecamatan = trim((string) preg_replace('/\s+\d{5}\s*$/', '', $kecamatan));
            } elseif ($kelurahan !== null) {
                $kelurahan = trim((string) preg_replace('/\s+\d{5}\s*$/', '', $kelurahan));
            }
        }

        // Tangani "KEL. SUKORAME MOJOROTO" / "DS. KETAMI PESANTREN" / "DS. BANARAN KEC. PESANTREN".
        $hasKabupatenKediri = preg_match('/\b(?:KAB\.?|KABUPATEN)\s+KEDIRI\b/iu', $text) === 1;
        if ($kelurahan !== null && $kecamatan === null && preg_match('/^(.+?)\s+(MOJOROTO|PESANTREN|KOTA)$/iu', $kelurahan, $km)) {
            $candKel = $this->normalizeSimbaKelurahanTypo(trim($km[1]));
            $targetKec = 'KEC. '.mb_strtoupper($km[2]);
            if (WilayahKediri::getKecamatanByKelurahan($candKel) === $targetKec && ! $hasKabupatenKediri) {
                $kelurahan = $candKel;
                $kecamatan = $targetKec;
            }
        }

        $isOutsideKec = $kecamatan !== null && ! $this->isKotaKediriKecamatan($kecamatan);
        $isOutsideVillage = $kelurahan !== null
            && preg_match('/^\s*(?:DS\.?|DESA)\b/iu', $kelurahan) === 1
            && ($hasKabupatenKediri
                || ! ($kecamatan !== null
                    && ! $isOutsideKec
                    && WilayahKediri::getKecamatanByKelurahan($this->normalizeSimbaKelurahanTypo($kelurahan)) === WilayahKediri::normalizeKecamatan($kecamatan)));

        if ($kelurahan !== null && ! $isOutsideVillage && ! $isOutsideKec) {
            $kelCandidate = $this->normalizeSimbaKelurahanTypo($kelurahan);
            if (WilayahKediri::getKecamatanByKelurahan($kelCandidate) !== null) {
                $kelurahan = WilayahKediri::normalizeKelurahan($kelCandidate);
                $kecamatan = WilayahKediri::getKecamatanByKelurahan($kelurahan);
                $kodePos = WilayahKediri::getKodePosByKelurahan($kelurahan) ?? $kodePos;
            }
        }

        // Jika belum ketemu kelurahan dengan awalan KEL., ekstrak kelurahan Kota Kediri di akhir kalimat
        // (selama bukan alamat luar Kota Kediri / desa Kabupaten).
        $allowTailInference = $kelurahan === null
            && ! $isOutsideKec
            && ! preg_match(self::OUTSIDE_REGION_ONLY_REGEX, $text)
            && (! preg_match(self::OUTSIDE_KOTA_KEDIRI_REGEX, $text)
                || preg_match('/\b(?:MOJOROTO|PESANTREN|KOTA)\s+KOTA\s+KEDIRI\b/iu', $text));
        if ($allowTailInference) {
            $inferred = $this->inferKediriKelurahanFromTail($text, $earliestPos, $kecamatan);
            if ($inferred !== null) {
                $kelurahan = $inferred['kelurahan'];
                $kecamatan = $inferred['kecamatan'];
                $kodePos = $inferred['kode_pos'] ?? $kodePos;
                if ($inferred['cut_pos'] !== null) {
                    $recordPos($inferred['cut_pos']);
                }
            }
        }

        if ($kelurahan !== null && mb_strlen($kelurahan) > 50) {
            $kelurahan = mb_substr($kelurahan, 0, 50);
        }
        if ($kecamatan !== null && mb_strlen($kecamatan) > 50) {
            $kecamatan = mb_substr($kecamatan, 0, 50);
        }

        $alamat = $earliestPos === null
            ? $text
            : trim(rtrim(substr($text, 0, $earliestPos), " ,-/"));

        return [
            'alamat' => $alamat,
            'rt' => $rt,
            'rw' => $rw,
            'kelurahan' => $kelurahan,
            'kecamatan' => $kecamatan,
            'kode_pos' => $kodePos,
        ];
    }

    private function normalizeSimbaKelurahanTypo(string $kelurahan): string
    {
        $stripped = trim((string) preg_replace('/^(?:KELURAHAN|KEL\.?|DESA|DS\.?)\s*/iu', '', trim($kelurahan)));
        $upper = mb_strtoupper((string) preg_replace('/\s+/', ' ', $stripped));

        return self::KELURAHAN_TYPO_MAP[$upper] ?? ($upper !== '' ? 'KEL. '.$upper : $kelurahan);
    }

    private function isKotaKediriKecamatan(string $kecamatan): bool
    {
        $norm = WilayahKediri::normalizeKecamatan($kecamatan);

        return array_key_exists($norm, WilayahKediri::DATA);
    }

    /**
     * Ekstrak kelurahan Kota Kediri dari alamat SIMBA yang tidak menulis awalan "KEL.",
     * misal "JL. RAYA PAGUT 115 B RT 18/7 BLABAK PESANTREN" atau "LINGKUNGAN BENCE PAKUNDEN KOTA KEDIRI".
     *
     * @return array{kelurahan: string, kecamatan: string, kode_pos: ?string, cut_pos: ?int}|null
     */
    private function inferKediriKelurahanFromTail(string $text, ?int $existingCutPos, ?string $parsedKecamatan): ?array
    {
        $names = array_merge(
            array_keys(self::KELURAHAN_TYPO_MAP),
            array_map(
                static fn (string $k) => trim((string) preg_replace('/^KEL\.\s*/iu', '', $k)),
                array_keys(array_merge(...array_values(WilayahKediri::DATA)))
            )
        );
        usort($names, static fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));
        $patternNames = implode('|', array_map(static fn (string $n) => preg_quote($n, '/'), array_unique($names)));

        // Bentuk 1: diakhiri "<KELURAHAN> [<KECAMATAN>] [KOTA KEDIRI]" (misal "MRICAN MOJOROTO", "BLABAK PESANTREN", "PAKUNDEN KOTA KEDIRI", "BANDAR LOR-MOJOROTO", "JL. RAUNG - BANDAR KIDUL - KOTA KEDIRI").
        if (preg_match('/(?:^|\s|[,\-\/])('.$patternNames.')(?:(?:\s+|[-,]\s*)(?:KEC\.?\s*)?(MOJOROTO|PESANTREN|KOTA))?(?:(?:\s*[-,]\s*|\s+)(?:KOTA\s+)?KEDIRI)?$/iu', $text, $m, PREG_OFFSET_CAPTURE)) {
            $rawName = mb_strtoupper((string) preg_replace('/\s+/', ' ', trim($m[1][0])));
            $candidate = $this->normalizeSimbaKelurahanTypo($rawName);
            $matchedKec = WilayahKediri::getKecamatanByKelurahan($candidate);
            if ($matchedKec !== null) {
                $canonicalKel = WilayahKediri::normalizeKelurahan($candidate);
                $matchStart = (int) $m[1][1];
                // Jangan memotong nama jalan bila kalimatnya cuma satu kata kelurahan (misal "PAKUNDEN") atau diawali "JL."/"GG.".
                $before = trim(rtrim(substr($text, 0, $matchStart), ' -,/'));
                $isStreetPrefix = preg_match('/(?:^|\s)(?:JL\.?|JLN\.?|JALAN|GG\.?|GANG)$/iu', $before) === 1;
                if (! $isStreetPrefix) {
                    $cutPos = null;
                    if ($before !== '' && ($existingCutPos === null || $matchStart < $existingCutPos)) {
                        $cutPos = $matchStart;
                    }

                    return [
                        'kelurahan' => $canonicalKel,
                        'kecamatan' => $matchedKec,
                        'kode_pos' => WilayahKediri::getKodePosByKelurahan($canonicalKel),
                        'cut_pos' => $cutPos,
                    ];
                }
            }
        }

        // Bentuk 2: "<KELURAHAN> RT ..." di awal/tengah (misal "SUKORAME 019/006 MOJOROTO KEDIRI", "BANDAR KIDUL RT. 07 RW. 01 ...").
        if ($existingCutPos !== null) {
            $head = trim(substr($text, 0, $existingCutPos));
            if ($head !== '' && preg_match('/^('.$patternNames.')$/iu', $head, $m)) {
                $candidate = $this->normalizeSimbaKelurahanTypo(trim($m[1]));
                $matchedKec = WilayahKediri::getKecamatanByKelurahan($candidate);
                if ($matchedKec !== null) {
                    $canonicalKel = WilayahKediri::normalizeKelurahan($candidate);

                    return [
                        'kelurahan' => $canonicalKel,
                        'kecamatan' => $matchedKec,
                        'kode_pos' => WilayahKediri::getKodePosByKelurahan($canonicalKel),
                        'cut_pos' => null,
                    ];
                }
            }
        }

        // Jika terdapat kecamatan Kota Kediri eksplisit namun nama kelurahan tidak terdeteksi di tail, jangan paksa.
        if ($parsedKecamatan !== null) {
            return null;
        }

        return null;
    }

    private function normalizePhone(string $raw): ?string
    {
        $cleaned = trim(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($cleaned === '' || in_array($cleaned, ['-', '0', '00', '000', '0000'], true)) {
            return null;
        }

        $compact = (string) preg_replace('/[\s\-\(\)\.]+/', '', $cleaned);
        if ($compact === '' || preg_match('/^0+$/', $compact)) {
            return null;
        }

        if (str_starts_with($compact, '+628')) {
            $compact = '0'.substr($compact, 3);
        } elseif (str_starts_with($compact, '628') && strlen($compact) >= 10) {
            $compact = '0'.substr($compact, 2);
        } elseif (str_starts_with($compact, '+62')) {
            $compact = '0'.substr($compact, 3);
        }

        // Abaikan nomor urut pendek SIMBA (misal "1".."226") agar tidak masuk sebagai No. HP.
        $digitsOnly = (string) preg_replace('/\D+/', '', $compact);
        if (strlen($digitsOnly) < 8) {
            return null;
        }

        return $digitsOnly;
    }

    private function parsePastDate(string $raw): ?string
    {
        $value = trim($raw);
        if ($value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $serial = (int) floor((float) $value);
            if ($serial < 1 || $serial > 80000) {
                return null;
            }

            try {
                $date = Carbon::create(1899, 12, 30)->addDays($serial);
            } catch (Throwable) {
                return null;
            }

            return $date->isFuture() ? null : $date->format('Y-m-d');
        }

        if (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $value, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
            if ($year >= 1900 && $year <= (int) date('Y') && checkdate($month, $day, $year)) {
                $formatted = sprintf('%04d-%02d-%02d', $year, $month, $day);

                return $formatted > date('Y-m-d') ? null : $formatted;
            }

            return null;
        }

        if (preg_match('/^(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})$/', $value, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
            if ($year >= 1900 && $year <= (int) date('Y') && checkdate($month, $day, $year)) {
                $formatted = sprintf('%04d-%02d-%02d', $year, $month, $day);

                return $formatted > date('Y-m-d') ? null : $formatted;
            }

            return null;
        }

        return null;
    }
}
