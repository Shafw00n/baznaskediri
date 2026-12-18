<?php

namespace App\Services;

use App\Enums\AsnafEnum;
use App\Enums\DonationStatusEnum;
use App\Exceptions\InsufficientBalanceException;
use App\Models\Donasi;
use App\Models\Mustahik;
use App\Models\Penyaluran;
use App\Models\Program;
use App\Models\User;
use App\Support\PiiCrypto;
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

class KasKeluarImportService
{
    public const MAX_ROWS = 10000;

    public const SESSION_KEY = 'penyaluran_migrate_import';

    private const HEADER_ALIASES = [
        'no' => 'no',
        'nomor' => 'no',
        'tanggal' => 'tanggal',
        'tgl' => 'tanggal',
        'tgl transaksi' => 'tanggal',
        'tanggal transaksi' => 'tanggal',
        'tgl penyaluran' => 'tanggal',
        'tanggal penyaluran' => 'tanggal',
        'nrm' => 'nrm',
        'no registrasi mustahik' => 'nrm',
        'nomor registrasi mustahik' => 'nrm',
        'mustahik' => 'mustahik',
        'nama' => 'mustahik',
        'nama mustahik' => 'mustahik',
        'penerima' => 'mustahik',
        'program' => 'kategori_program',
        'kategori program' => 'kategori_program',
        'bidang' => 'kategori_program',
        'bidang program' => 'kategori_program',
        'kegiatan' => 'jenis_bantuan',
        'jenis bantuan' => 'jenis_bantuan',
        'uraian bantuan' => 'jenis_bantuan',
        'sub program' => 'jenis_bantuan',
        'asnaf' => 'asnaf',
        'kategori asnaf' => 'asnaf',
        'kategori' => 'asnaf',
        'sumber dana' => 'sumber_dana',
        'jenis dana' => 'sumber_dana',
        'dana' => 'sumber_dana',
        'jumlah' => 'jumlah',
        'nominal' => 'jumlah',
        'nilai' => 'jumlah',
        'rp' => 'jumlah',
        'keterangan' => 'keterangan',
        'catatan' => 'keterangan',
        'uraian' => 'keterangan',
    ];

    /**
     * Kolom export mentah SIMBA yang sengaja tidak disimpan ke tabel penyalurans.
     */
    private const IGNORED_SIMBA_HEADERS = [
        'via' => 'Via (COA kas/bank sudah terwakili Sumber Dana)',
        'penerima manfaat' => 'Penerima Manfaat (bernilai konstan 1)',
        'no transaksi' => 'No Transaksi (dibuat otomatis oleh sistem SIMBAZNAS)',
        'nomor transaksi' => 'Nomor Transaksi (dibuat otomatis oleh sistem SIMBAZNAS)',
    ];

    private const ASNAF_ALIASES = [
        'fakir' => AsnafEnum::FAKIR->value,
        'miskin' => AsnafEnum::MISKIN->value,
        'riqab' => AsnafEnum::RIQAB->value,
        'riqob' => AsnafEnum::RIQAB->value,
        'muallaf' => AsnafEnum::MUALLAF->value,
        'mualaf' => AsnafEnum::MUALLAF->value,
        'gharim' => AsnafEnum::GHARIM->value,
        'gharimin' => AsnafEnum::GHARIM->value,
        'ibnu sabil' => AsnafEnum::IBNU_SABIL->value,
        'ibnu_sabil' => AsnafEnum::IBNU_SABIL->value,
        'ibnusabil' => AsnafEnum::IBNU_SABIL->value,
        'fisabilillah' => AsnafEnum::FISABILILLAH->value,
        'sabilillah' => AsnafEnum::FISABILILLAH->value,
        'amil' => AsnafEnum::LAINNYA->value,
        'amilin' => AsnafEnum::LAINNYA->value,
        'lainnya' => AsnafEnum::LAINNYA->value,
    ];

    private const SUMBER_DANA_MAP = [
        'zakat' => 'zakat',
        'zakat maal' => 'zakat',
        'zakat fitrah' => 'zakat',
        'infaq' => 'infaq',
        'infak' => 'infaq',
        'ist' => 'ist',
        'istt' => 'istt',
        'infak terikat' => 'ist',
        'infak tidak terikat' => 'istt',
        'sedekah' => 'sedekah',
        'shadaqah' => 'sedekah',
        'lainnya' => 'lainnya',
        'dskl' => 'lainnya',
        'fidyah' => 'lainnya',
        'titipan' => 'lainnya',
    ];

    /**
     * Kolom nominal wide template upload SIMBA (`Contoh Migrasi Kas Keluar 2017 (sample).xlsx`).
     *
     * @var array<string, array{asnaf: string, sumber_dana: string, label: string}>
     */
    private const WIDE_BUCKET_HEADERS = [
        'fakir miskin' => ['asnaf' => 'miskin', 'sumber_dana' => 'zakat', 'label' => 'Penyaluran Fakir Miskin'],
        'riqab' => ['asnaf' => 'riqab', 'sumber_dana' => 'zakat', 'label' => 'Penyaluran Riqab'],
        'riqob' => ['asnaf' => 'riqab', 'sumber_dana' => 'zakat', 'label' => 'Penyaluran Riqab'],
        'gharimin' => ['asnaf' => 'gharim', 'sumber_dana' => 'zakat', 'label' => 'Penyaluran Gharimin'],
        'gharim' => ['asnaf' => 'gharim', 'sumber_dana' => 'zakat', 'label' => 'Penyaluran Gharimin'],
        'muallaf' => ['asnaf' => 'muallaf', 'sumber_dana' => 'zakat', 'label' => 'Penyaluran Muallaf'],
        'mualaf' => ['asnaf' => 'muallaf', 'sumber_dana' => 'zakat', 'label' => 'Penyaluran Muallaf'],
        'fisabilillah' => ['asnaf' => 'fisabilillah', 'sumber_dana' => 'zakat', 'label' => 'Penyaluran Fisabilillah'],
        'ibnu sabil' => ['asnaf' => 'ibnu_sabil', 'sumber_dana' => 'zakat', 'label' => 'Penyaluran Ibnu Sabil'],
        'ist' => ['asnaf' => 'lainnya', 'sumber_dana' => 'ist', 'label' => 'Penyaluran Infak Terikat (IST)'],
        'istt' => ['asnaf' => 'lainnya', 'sumber_dana' => 'istt', 'label' => 'Penyaluran Infak Tidak Terikat (ISTT)'],
    ];

    public function __construct(
        private CsvImportService $csvImportService,
        private AuditService $auditService,
    ) {}

    /**
     * Baca, normalisasi, dan simpan sementara file pratinjau Kas Keluar (.xlsx/.csv).
     *
     * @return array{rows: Collection<int, array<string, mixed>>, summary: array<string, mixed>, missing_nrms: array<int, array<string, mixed>>, file_name: string}
     */
    public function parseAndStage(UploadedFile $file, string $sessionKey = self::SESSION_KEY): array
    {
        $parsed = $this->parse($file, allowMissingMaster: false);

        $this->cleanupPreviousPreview($sessionKey);

        $previewPath = 'temp_kas_keluar/'.Str::uuid()->toString().'.json';
        $encoded = json_encode($parsed['rows']->all(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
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
            'rows' => $parsed['rows'],
            'summary' => $parsed['summary'],
            'missing_nrms' => $parsed['missing_nrms'],
            'file_name' => $file->getClientOriginalName(),
        ];
    }

    /**
     * Parse & validasi file Kas Keluar (.xlsx / .csv).
     *
     * @return array{rows: Collection<int, array<string, mixed>>, summary: array<string, mixed>, missing_nrms: array<int, array<string, mixed>>}
     */
    public function parse(UploadedFile $file, bool $allowMissingMaster = false): array
    {
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if ($ext === '') {
            $ext = strtolower(pathinfo((string) $file->getClientOriginalName(), PATHINFO_EXTENSION));
        }

        if (in_array($ext, ['csv', 'txt'], true)) {
            [$headers, $dataRows, $blankRows] = $this->readCsvRows($file);
        } else {
            [$headers, $dataRows, $blankRows] = $this->readXlsxSheet($file);
        }

        [$headerMap, $ignoredColumns, $wideColumns] = $this->mapHeaders($headers);
        $isWideFormat = ! isset($headerMap['jumlah']) && $wideColumns !== [];
        $this->assertRequiredHeaders($headerMap, $isWideFormat);

        if (count($dataRows) > self::MAX_ROWS) {
            throw new InvalidArgumentException('Jumlah baris melebihi batas '.number_format(self::MAX_ROWS, 0, ',', '.').' baris per file.');
        }

        if ($dataRows === []) {
            throw new InvalidArgumentException('Tidak ada baris data di dalam file yang diunggah.');
        }

        $mustahikByNrm = $this->preloadMustahiksByNrm($dataRows, $headerMap);
        $programMap = $this->preloadPrograms();

        $matchedIds = collect($mustahikByNrm)->pluck('id')->unique()->values()->all();
        $existingTxKeys = $this->preloadExistingPenyalurans($matchedIds);

        $rows = collect();
        $validRows = 0;
        $errorRows = 0;
        $warningRows = 0;
        $missingMasterRows = 0;
        $duplicateRows = 0;
        $totalAmount = 0.0;
        $validAmount = 0.0;
        $missingNrmSummary = [];

        $seqKey = 0;
        foreach ($dataRows as $rowNumber => $cells) {
            $expandedRows = $isWideFormat
                ? $this->buildWideRows((int) $rowNumber, $cells, $headerMap, $wideColumns, $mustahikByNrm, $programMap, $existingTxKeys, $allowMissingMaster, $seqKey)
                : [$this->buildRow((int) $rowNumber, $cells, $headerMap, $mustahikByNrm, $programMap, $existingTxKeys, $allowMissingMaster)];

            foreach ($expandedRows as $row) {
                $rows->push($row);

                $totalAmount += (float) ($row['jumlah'] ?? 0);

                if (! $row['mustahik_matched']) {
                    $missingMasterRows++;
                    $nrmKey = $row['nrm'] !== '' ? $row['nrm'] : '(NRM kosong)';
                    if (! isset($missingNrmSummary[$nrmKey])) {
                        $missingNrmSummary[$nrmKey] = [
                            'nrm' => $row['nrm'],
                            'mustahik' => $row['mustahik'],
                            'count' => 0,
                            'total' => 0.0,
                        ];
                    }
                    $missingNrmSummary[$nrmKey]['count']++;
                    $missingNrmSummary[$nrmKey]['total'] += (float) ($row['jumlah'] ?? 0);
                }

                if ($row['duplikat']) {
                    $duplicateRows++;
                }

                if ($row['errors'] !== []) {
                    $errorRows++;
                } else {
                    $validRows++;
                    $validAmount += (float) ($row['jumlah'] ?? 0);
                }

                if ($row['warnings'] !== []) {
                    $warningRows++;
                }
            }
        }

        uasort($missingNrmSummary, fn (array $a, array $b) => $b['count'] <=> $a['count']);

        return [
            'rows' => $rows,
            'missing_nrms' => array_values($missingNrmSummary),
            'summary' => [
                'total_rows' => $rows->count(),
                'valid_rows' => $validRows,
                'error_rows' => $errorRows,
                'warning_rows' => $warningRows,
                'blank_rows' => $blankRows,
                'missing_master_rows' => $missingMasterRows,
                'missing_master_unique' => count($missingNrmSummary),
                'duplicate_rows' => $duplicateRows,
                'total_amount' => round($totalAmount, 2),
                'valid_amount' => round($validAmount, 2),
                'ignored_columns' => $ignoredColumns,
            ],
        ];
    }

    /**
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
     * Simpan baris valid terpilih ke tabel penyalurans dalam 1 transaksi database.
     *
     * @param  array<int, int|string>  $selectedRowNumbers
     * @param  array{status?: DonationStatusEnum, skip_balance_check?: bool}  $options
     * @return array{imported: int, total_amount: float, status: string}|null
     */
    public function commitStaged(
        array $selectedRowNumbers,
        User $actor,
        array $options = [],
        string $sessionKey = self::SESSION_KEY
    ): ?array {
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

        $selected = array_map('strval', $selectedRowNumbers);
        $picked = collect($decoded)->filter(
            fn (array $row) => in_array((string) $row['row_number'], $selected, true)
                && ($row['errors'] ?? []) === []
                && ! empty($row['mustahik_id'])
        )->values();

        if ($picked->isEmpty()) {
            throw new InvalidArgumentException('Tidak ada baris valid yang dipilih untuk diimpor.');
        }

        $status = $options['status'] ?? DonationStatusEnum::PENDING;
        $skipBalanceCheck = (bool) ($options['skip_balance_check'] ?? false);
        $fileName = (string) ($meta['file_name'] ?? 'migrasi-kas-keluar.xlsx');

        $result = DB::transaction(function () use ($picked, $status, $skipBalanceCheck, $actor, $fileName) {
            $totalAmount = (float) $picked->sum('jumlah');

            if ($status === DonationStatusEnum::APPROVED && ! $skipBalanceCheck) {
                $totalApprovedIn = (float) Donasi::query()
                    ->where('status', DonationStatusEnum::APPROVED->value)
                    ->lockForUpdate()
                    ->sum('jumlah');
                $totalApprovedOut = (float) Penyaluran::query()
                    ->where('status', DonationStatusEnum::APPROVED->value)
                    ->lockForUpdate()
                    ->sum('jumlah');
                $available = $totalApprovedIn - $totalApprovedOut;

                if ($totalAmount > $available) {
                    throw new InsufficientBalanceException($available);
                }
            }

            // Revalidasi keberadaan mustahik_id di DB agar tetap konsisten saat commit.
            $mustahikIds = $picked->pluck('mustahik_id')->unique()->values()->all();
            $activeMap = [];
            foreach (array_chunk($mustahikIds, 500) as $chunk) {
                Mustahik::query()
                    ->whereIn('id', $chunk)
                    ->pluck('id')
                    ->each(function ($id) use (&$activeMap): void {
                        $activeMap[(int) $id] = true;
                    });
            }

            $now = now();
            $insertPayloads = [];
            foreach ($picked as $row) {
                $mustahikId = (int) $row['mustahik_id'];
                if (! isset($activeMap[$mustahikId])) {
                    throw new InvalidArgumentException('Mustahik untuk baris '.$row['row_number'].' sudah tidak tersedia di database.');
                }

                $insertPayloads[] = [
                    'mustahik_id' => $mustahikId,
                    'program_id' => $row['program_id'] ?? null,
                    'kategori_program' => $row['kategori_program'],
                    'jenis_bantuan' => $row['jenis_bantuan'],
                    'sumber_dana' => $row['sumber_dana'],
                    'asnaf' => $row['asnaf'],
                    'jumlah' => $row['jumlah'],
                    'tanggal' => $row['tanggal'],
                    'keterangan' => $row['keterangan'] ?: null,
                    'status' => $status->value,
                    'verified_by' => $status === DonationStatusEnum::APPROVED ? $actor->id : null,
                    'verified_at' => $status === DonationStatusEnum::APPROVED ? $now : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($insertPayloads, 500) as $chunk) {
                Penyaluran::insert($chunk);
            }

            $anchor = Penyaluran::query()->latest('id')->first();
            if ($anchor) {
                $this->auditService->log('kas_keluar_batch_imported', $anchor, [
                    'file_name' => $fileName,
                    'imported_count' => count($insertPayloads),
                    'total_amount' => round($totalAmount, 2),
                    'status' => $status->value,
                    'skip_balance_check' => $skipBalanceCheck,
                ]);
            }

            return [
                'imported' => count($insertPayloads),
                'total_amount' => round($totalAmount, 2),
                'status' => $status->value,
            ];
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
     * @return array{0: array<int, string>, 1: array<int, array<int, string>>, 2: int}
     */
    private function readCsvRows(UploadedFile $file): array
    {
        $parsed = $this->csvImportService->parse($file);
        if ($parsed->isEmpty()) {
            throw new InvalidArgumentException('File CSV kosong atau tidak memiliki data.');
        }

        $firstAssoc = (array) $parsed->first();
        $headers = array_values(array_map('strval', array_keys($firstAssoc)));
        $blankRows = 0;
        $dataRows = [];

        foreach ($parsed as $idx => $assoc) {
            $cells = array_values((array) $assoc);
            if ($this->isBlank($cells)) {
                $blankRows++;

                continue;
            }
            $dataRows[$idx + 2] = $cells;
        }

        return [$headers, $dataRows, $blankRows];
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
        if (! is_string($xml)) {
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
     * @return array{0: array<string, int>, 1: array<int, string>, 2: array<int, array{col: int, asnaf: string, sumber_dana: string, label: string}>}
     */
    private function mapHeaders(array $headers): array
    {
        $map = [];
        $ignored = [];
        $wide = [];

        foreach ($headers as $index => $label) {
            $key = $this->normalizeHeader((string) $label);
            if ($key === '') {
                continue;
            }

            if (isset(self::WIDE_BUCKET_HEADERS[$key])) {
                $wide[] = [
                    'col' => (int) $index,
                    'asnaf' => self::WIDE_BUCKET_HEADERS[$key]['asnaf'],
                    'sumber_dana' => self::WIDE_BUCKET_HEADERS[$key]['sumber_dana'],
                    'label' => self::WIDE_BUCKET_HEADERS[$key]['label'],
                ];
            } elseif (isset(self::HEADER_ALIASES[$key])) {
                $canonical = self::HEADER_ALIASES[$key];
                if (! isset($map[$canonical])) {
                    $map[$canonical] = (int) $index;
                }
            } elseif (isset(self::IGNORED_SIMBA_HEADERS[$key])) {
                $ignored[] = self::IGNORED_SIMBA_HEADERS[$key];
            }
        }

        return [$map, array_values(array_unique($ignored)), $wide];
    }

    private function normalizeHeader(string $header): string
    {
        $header = html_entity_decode($header, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $header = trim($header);
        $header = str_replace(['_', '.'], ' ', $header);
        $header = (string) preg_replace('/\s+/', ' ', $header);

        return mb_strtolower($header);
    }

    /**
     * @param  array<string, int>  $headerMap
     */
    private function assertRequiredHeaders(array $headerMap, bool $isWideFormat = false): void
    {
        $required = $isWideFormat
            ? ['tanggal', 'nrm']
            : ['tanggal', 'nrm', 'sumber_dana', 'jumlah'];
        $missing = [];
        foreach ($required as $col) {
            if (! isset($headerMap[$col])) {
                $missing[] = $col;
            }
        }

        if (! $isWideFormat && ! isset($headerMap['jenis_bantuan']) && ! isset($headerMap['kategori_program'])) {
            $missing[] = 'program / kegiatan';
        }

        if ($missing !== []) {
            throw new InvalidArgumentException(
                'Kolom wajib tidak ditemukan: '.implode(', ', $missing).'. Gunakan template resmi Kas Keluar atau export mentah Kas Keluar dari SIMBA.'
            );
        }
    }

    /**
     * Preload mustahik berdasarkan NRM via blind index nrm_hash (O(1) per baris).
     *
     * @param  array<int, array<int, string>>  $dataRows
     * @param  array<string, int>  $headerMap
     * @return array<string, array{id: int, nama: string, status: ?string}>
     */
    private function preloadMustahiksByNrm(array $dataRows, array $headerMap): array
    {
        $nrmCol = $headerMap['nrm'] ?? null;
        if ($nrmCol === null) {
            return [];
        }

        $hashes = [];
        foreach ($dataRows as $cells) {
            $nrm = (string) preg_replace('/\s+/', '', trim((string) ($cells[$nrmCol] ?? '')));
            if ($nrm === '' || preg_match('/E\+\d+/i', $nrm)) {
                continue;
            }
            $h = PiiCrypto::hashId($nrm);
            if ($h !== null) {
                $hashes[$h] = true;
            }
        }

        $byNrm = [];
        foreach (array_chunk(array_keys($hashes), 500) as $chunk) {
            Mustahik::query()
                ->whereIn('nrm_hash', $chunk)
                ->get(['id', 'nrm', 'nama', 'status'])
                ->each(function (Mustahik $m) use (&$byNrm): void {
                    $key = trim((string) $m->nrm);
                    if ($key !== '') {
                        $byNrm[$key] = [
                            'id' => (int) $m->id,
                            'nama' => (string) $m->nama,
                            'status' => $m->status?->value,
                        ];
                    }
                });
        }

        return $byNrm;
    }

    /**
     * @return array<string, int>
     */
    private function preloadPrograms(): array
    {
        $map = [];
        foreach (Program::query()->get(['id', 'nama', 'slug']) as $program) {
            $map[mb_strtolower(trim($program->nama))] = (int) $program->id;
            $map[mb_strtolower(trim($program->slug))] = (int) $program->id;
        }

        // Padanan nama kegiatan SIMBA -> Program master simbaznas-kediri
        if (isset($map['rutilahu'])) {
            $map['bantuan perbaikan rumah tidak layak huni'] = $map['rutilahu'];
        }

        return $map;
    }

    /**
     * @param  array<int, int>  $mustahikIds
     * @return array<string, true>
     */
    private function preloadExistingPenyalurans(array $mustahikIds): array
    {
        $keys = [];
        foreach (array_chunk($mustahikIds, 500) as $chunk) {
            Penyaluran::query()
                ->whereIn('mustahik_id', $chunk)
                ->get(['mustahik_id', 'tanggal', 'jumlah', 'jenis_bantuan'])
                ->each(function (Penyaluran $p) use (&$keys): void {
                    $keys[$this->txFingerprint(
                        (int) $p->mustahik_id,
                        $p->tanggal?->format('Y-m-d') ?? '',
                        (float) $p->jumlah,
                        (string) $p->jenis_bantuan
                    )] = true;
                });
        }

        return $keys;
    }

    /**
     * Pecah satu baris wide-column SIMBA (Contoh Migrasi Kas Keluar 2017 / hasil Export SIMBA)
     * menjadi transaksi per kolom asnaf / IST / ISTT yang nominalnya > 0.
     *
     * @param  array<int, string>  $cells
     * @param  array<string, int>  $headerMap
     * @param  array<int, array{col: int, asnaf: string, sumber_dana: string, label: string}>  $wideColumns
     * @param  array<string, array{id: int, nama: string, status: ?string}>  $mustahikByNrm
     * @param  array<string, int>  $programMap
     * @param  array<string, true>  $existingTxKeys
     * @return array<int, array<string, mixed>>
     */
    private function buildWideRows(
        int $excelRowNumber,
        array $cells,
        array $headerMap,
        array $wideColumns,
        array $mustahikByNrm,
        array $programMap,
        array $existingTxKeys,
        bool $allowMissingMaster,
        int &$seqKey
    ): array {
        $expanded = [];
        $ketIdx = $headerMap['keterangan'] ?? null;
        $ketVal = $ketIdx !== null ? trim((string) ($cells[$ketIdx] ?? '')) : '';

        foreach ($wideColumns as $bucket) {
            $rawNominal = trim((string) ($cells[$bucket['col']] ?? ''));
            $amount = $this->parseAmount($rawNominal);
            if ($amount === null || $amount <= 0) {
                continue;
            }

            $seqKey++;
            $synHeader = [
                'tanggal' => 0,
                'nrm' => 1,
                'mustahik' => 2,
                'kategori_program' => 3,
                'jenis_bantuan' => 4,
                'asnaf' => 5,
                'sumber_dana' => 6,
                'jumlah' => 7,
                'keterangan' => 8,
            ];
            $synCells = [
                0 => (string) ($cells[$headerMap['tanggal'] ?? -1] ?? ''),
                1 => (string) ($cells[$headerMap['nrm'] ?? -1] ?? ''),
                2 => (string) ($cells[$headerMap['mustahik'] ?? -1] ?? ''),
                3 => $bucket['sumber_dana'] === 'zakat' ? 'Penyaluran Zakat' : 'Penyaluran Infak/Sedekah',
                4 => $ketVal !== '' ? $ketVal : $bucket['label'],
                5 => $bucket['asnaf'],
                6 => $bucket['sumber_dana'],
                7 => (string) $amount,
                8 => $ketVal,
            ];

            $row = $this->buildRow(
                $excelRowNumber * 100 + $seqKey,
                $synCells,
                $synHeader,
                $mustahikByNrm,
                $programMap,
                $existingTxKeys,
                $allowMissingMaster
            );
            $row['source_row'] = $excelRowNumber;
            $expanded[] = $row;
        }

        return $expanded;
    }

    /**
     * @param  array<int, string>  $cells
     * @param  array<string, int>  $headerMap
     * @param  array<string, array{id: int, nama: string, status: ?string}>  $mustahikByNrm
     * @param  array<string, int>  $programMap
     * @param  array<string, true>  $existingTxKeys
     * @return array<string, mixed>
     */
    private function buildRow(
        int $rowNumber,
        array $cells,
        array $headerMap,
        array $mustahikByNrm,
        array $programMap,
        array $existingTxKeys,
        bool $allowMissingMaster
    ): array {
        $get = function (string $field) use ($cells, $headerMap): string {
            $index = $headerMap[$field] ?? null;
            if ($index === null) {
                return '';
            }

            $decoded = html_entity_decode((string) ($cells[$index] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $decoded = str_replace(["\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}"], ["'", "'", '"', '"'], $decoded);

            return trim((string) preg_replace('/\s+/', ' ', $decoded));
        };

        $errors = [];
        $warnings = [];

        $tanggalRaw = $get('tanggal');
        $nrmRaw = (string) preg_replace('/\s+/', '', $get('nrm'));
        $mustahikNama = $get('mustahik');
        $programRaw = $get('kategori_program');
        $kegiatanRaw = $get('jenis_bantuan');
        $asnafRaw = $get('asnaf');
        $sumberRaw = $get('sumber_dana');
        $jumlahRaw = $get('jumlah');
        $keterangan = $get('keterangan');

        // Tanggal
        $tanggal = $this->parseDate($tanggalRaw);
        if ($tanggal === null) {
            $errors[] = 'Tanggal tidak valid ("'.$tanggalRaw.'"). Gunakan format YYYY-MM-DD atau dd/mm/yyyy.';
        }

        // Program & Kegiatan (bersihkan awalan berulang dari SIMBA)
        $kategoriProgram = $this->cleanProgramName($programRaw);
        $jenisBantuan = $this->cleanKegiatanName($kegiatanRaw);

        if ($kategoriProgram === '' && $jenisBantuan !== '') {
            $kategoriProgram = $jenisBantuan;
        }
        if ($jenisBantuan === '' && $kategoriProgram !== '') {
            $jenisBantuan = $kategoriProgram;
        }

        if ($kategoriProgram === '' || $jenisBantuan === '') {
            $errors[] = 'Program / Kegiatan wajib diisi.';
        } else {
            if (mb_strlen($kategoriProgram) > 255) {
                $kategoriProgram = mb_substr($kategoriProgram, 0, 255);
            }
            if (mb_strlen($jenisBantuan) > 255) {
                $jenisBantuan = mb_substr($jenisBantuan, 0, 255);
            }
        }

        $programId = $programMap[mb_strtolower($jenisBantuan)]
            ?? $programMap[mb_strtolower($kategoriProgram)]
            ?? null;

        // NRM -> Lookup Mustahik
        $mustahikRecord = null;
        $mustahikMatched = false;
        if ($nrmRaw === '') {
            $errors[] = 'NRM wajib diisi.';
        } elseif (preg_match('/E\+\d+/i', $nrmRaw)) {
            $errors[] = 'Format NRM rusak akibat notasi ilmiah Excel ("'.$nrmRaw.'"). Gunakan kolom NRM bertipe Text.';
        } elseif (isset($mustahikByNrm[$nrmRaw])) {
            $mustahikRecord = $mustahikByNrm[$nrmRaw];
            $mustahikMatched = true;
            if (($mustahikRecord['status'] ?? 'aktif') !== 'aktif') {
                $warnings[] = 'Status mustahik di master saat ini "'.$mustahikRecord['status'].'".';
            }
            if ($mustahikNama !== '' && strcasecmp($mustahikNama, $mustahikRecord['nama']) !== 0) {
                $sim = 0.0;
                similar_text(mb_strtoupper($mustahikNama), mb_strtoupper($mustahikRecord['nama']), $sim);
                if ($sim < 75.0) {
                    $warnings[] = 'Nama file ("'.$mustahikNama.'") berbeda dengan master ("'.$mustahikRecord['nama'].'").';
                }
            }
        } else {
            $msg = 'Mustahik NRM "'.$nrmRaw.'"'.($mustahikNama !== '' ? ' ('.$mustahikNama.')' : '').' belum terdaftar di Master Mustahik.';
            if ($allowMissingMaster) {
                $warnings[] = $msg;
            } else {
                $errors[] = $msg;
            }
        }

        // Asnaf (normalisasi termasuk typo SIMBA "Riqob" -> "riqab")
        $asnafLower = mb_strtolower($asnafRaw);
        $asnaf = self::ASNAF_ALIASES[$asnafLower] ?? null;
        if ($asnafRaw === '') {
            $errors[] = 'Asnaf wajib diisi.';
        } elseif ($asnaf === null) {
            $errors[] = 'Asnaf tidak dikenali ("'.$asnafRaw.'"). Gunakan: fakir, miskin, riqab, muallaf, gharim, ibnu_sabil, fisabilillah, lainnya.';
        } elseif ($asnafLower === 'riqob') {
            $warnings[] = 'Asnaf "Riqob" dinormalisasi otomatis ke "riqab".';
        }

        // Sumber Dana
        $sumberLower = mb_strtolower($sumberRaw);
        $sumberDana = self::SUMBER_DANA_MAP[$sumberLower] ?? null;
        if ($sumberRaw === '') {
            $errors[] = 'Sumber Dana wajib diisi.';
        } elseif ($sumberDana === null) {
            $errors[] = 'Sumber Dana tidak valid ("'.$sumberRaw.'"). Gunakan: zakat, infaq, sedekah, lainnya.';
        }

        // Jumlah
        $jumlah = $this->parseAmount($jumlahRaw);
        if ($jumlah === null || $jumlah <= 0) {
            $errors[] = 'Nominal Jumlah harus lebih dari 0 ("'.$jumlahRaw.'").';
        }

        // Deteksi duplikat identik di database
        $duplikat = false;
        if ($mustahikRecord !== null && $tanggal !== null && $jumlah !== null && $jenisBantuan !== '') {
            $fp = $this->txFingerprint((int) $mustahikRecord['id'], $tanggal, $jumlah, $jenisBantuan);
            if (isset($existingTxKeys[$fp])) {
                $duplikat = true;
                $warnings[] = 'Transaksi identik (mustahik, tanggal, kegiatan, nominal) sudah tercatat di sistem.';
            }
        }

        return [
            'row_number' => $rowNumber,
            'tanggal' => $tanggal,
            'nrm' => $nrmRaw,
            'mustahik' => $mustahikNama !== '' ? $mustahikNama : ($mustahikRecord['nama'] ?? ''),
            'mustahik_id' => $mustahikRecord['id'] ?? null,
            'mustahik_master_nama' => $mustahikRecord['nama'] ?? null,
            'mustahik_matched' => $mustahikMatched,
            'program_id' => $programId,
            'kategori_program' => $kategoriProgram,
            'jenis_bantuan' => $jenisBantuan,
            'asnaf' => $asnaf ?? $asnafRaw,
            'sumber_dana' => $sumberDana ?? $sumberRaw,
            'jumlah' => $jumlah ?? 0.0,
            'keterangan' => $keterangan,
            'duplikat' => $duplikat,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    public function cleanProgramName(string $raw): string
    {
        $text = trim($raw);
        if ($text === '') {
            return '';
        }

        $text = (string) preg_replace('/^Penyaluran\s*\|\s*/iu', '', $text);

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    public function cleanKegiatanName(string $raw): string
    {
        $text = trim($raw);
        if ($text === '') {
            return '';
        }

        if (str_contains($text, '|')) {
            $parts = array_values(array_filter(array_map('trim', explode('|', $text)), fn ($p) => $p !== ''));
            if ($parts !== []) {
                $text = (string) end($parts);
            }
        }

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    private function parseAmount(string $raw): ?float
    {
        $cleaned = trim(str_ireplace(['Rp', 'IDR', ' '], '', $raw));
        if ($cleaned === '') {
            return null;
        }

        // Format Indonesia bertitik ribuan murni (mis. 200.000 atau 7.000.000)
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $cleaned)) {
            $cleaned = str_replace('.', '', $cleaned);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+,\d{1,2}$/', $cleaned)) {
            $cleaned = str_replace(['.', ','], ['', '.'], $cleaned);
        } elseif (preg_match('/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/', $cleaned)) {
            $cleaned = str_replace(',', '', $cleaned);
        } else {
            $cleaned = str_replace(',', '.', $cleaned);
        }

        if (! is_numeric($cleaned)) {
            return null;
        }

        return round((float) $cleaned, 2);
    }

    private function parseDate(string $raw): ?string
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
                return Carbon::create(1899, 12, 30)->addDays($serial)->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
        }

        if (preg_match('/^(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})$/', $value, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
            if ($year >= 1990 && $year <= ((int) date('Y') + 1) && checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }

            return null;
        }

        if (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $value, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
            if ($year >= 1990 && $year <= ((int) date('Y') + 1) && checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }

            return null;
        }

        return null;
    }

    private function txFingerprint(int $mustahikId, string $tanggal, float $jumlah, string $jenisBantuan): string
    {
        return $mustahikId.'|'.$tanggal.'|'.number_format($jumlah, 2, '.', '').'|'.mb_strtolower(trim($jenisBantuan));
    }
}
