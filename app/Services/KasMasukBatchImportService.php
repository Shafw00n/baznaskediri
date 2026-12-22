<?php

namespace App\Services;

use App\Enums\DonationStatusEnum;
use App\Enums\JenisMuzakiEnum;
use App\Models\Donasi;
use App\Models\DonasiBatch;
use App\Models\Muzaki;
use App\Models\User;
use App\Support\PiiCrypto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class KasMasukBatchImportService
{
    public function __construct(
        private KasMasukImportService $importService,
        private AuditService $auditService
    ) {}

    /**
     * Parse file Excel kas masuk, beri anotasi data muzaki & duplikat, lalu simpan sementara ke disk private.
     *
     * @return array{rows: Collection<int, array<string, mixed>>, summary: array<string, int|float>, file_name: string, duplicate_batch: ?DonasiBatch}
     */
    public function parseAndStage(UploadedFile $file, User $actor, string $sessionKey, ?Muzaki $upzMuzaki = null): array
    {
        $parsed = $this->importService->parse($file);
        $rows = $parsed['rows'];
        $summary = $parsed['summary'];

        if ($summary['total_transactions'] === 0) {
            throw new InvalidArgumentException('Tidak ada transaksi valid di file ini. Periksa kembali isian template.');
        }

        $storedPath = Storage::disk('private')->putFile('batch_kas_masuk', $file);
        if (! $storedPath) {
            throw new InvalidArgumentException('Gagal menyimpan file di server.');
        }

        $fileHash = (string) hash_file('sha256', (string) $file->getRealPath());
        $duplicateBatch = DonasiBatch::where('file_hash', $fileHash)
            ->where('uploaded_by', $actor->id)
            ->first();

        $rows = $this->annotateRows($rows, $upzMuzaki);

        $this->cleanupPreviousPreview($sessionKey);

        $previewPath = 'temp_kas_masuk/'.Str::uuid()->toString().'.json';
        $encoded = json_encode($rows->all(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (! Storage::disk('private')->put($previewPath, $encoded)) {
            throw new InvalidArgumentException('Gagal menyiapkan data pratinjau di server.');
        }

        session([
            $sessionKey => [
                'preview_path' => $previewPath,
                'file' => [
                    'path' => $storedPath,
                    'name' => $file->getClientOriginalName(),
                    'hash' => $fileHash,
                ],
            ],
        ]);

        return [
            'rows' => $rows,
            'summary' => $summary,
            'file_name' => $file->getClientOriginalName(),
            'duplicate_batch' => $duplicateBatch,
        ];
    }

    /**
     * Ekstrak nomor baris terpilih baik dari input JSON tunggal (`selected_json`, aman dari max_input_vars)
     * maupun array `selected[]`.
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
     * Simpan baris terpilih ke database dengan bulk insert dan alokasi NPWZ O(N).
     *
     * @param  array<int, int|string>  $selectedRowNumbers
     * @param  array{upz_muzaki?: ?Muzaki, status?: DonationStatusEnum, metode?: ?string, catatan_suffix?: string}  $options
     * @return array{batch: DonasiBatch, new_muzaki_count: int}|null
     */
    public function commitStaged(string $sessionKey, array $selectedRowNumbers, User $actor, array $options = []): ?array
    {
        $meta = session($sessionKey);
        if (! is_array($meta) || empty($meta['preview_path']) || empty($meta['file']) || ! is_array($meta['file'])) {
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
                && ($row['items'] ?? []) !== []
        )->values();

        if ($picked->isEmpty()) {
            throw new InvalidArgumentException('Tidak ada baris valid yang dipilih.');
        }

        $upzMuzaki = $options['upz_muzaki'] ?? null;
        $status = $options['status'] ?? DonationStatusEnum::PENDING;
        $metode = $options['metode'] ?? null;
        $batchCatatan = isset($options['catatan']) && trim((string) $options['catatan']) !== ''
            ? trim((string) $options['catatan'])
            : null;
        $catatanSuffix = $options['catatan_suffix'] ?? ($upzMuzaki
            ? 'Input massal UPZ: '.$upzMuzaki->nama
            : 'Import penghimpunan Admin');

        $result = DB::transaction(function () use ($picked, $meta, $actor, $upzMuzaki, $status, $metode, $batchCatatan, $catatanSuffix) {
            $fileMeta = $meta['file'];
            $transactions = (int) $picked->sum(fn (array $row) => count($row['items']));
            $totalAmount = (float) $picked->sum('total');
            $now = now();

            $batch = DonasiBatch::create([
                'uploaded_by' => $actor->id,
                'muzaki_upz_id' => $upzMuzaki?->id,
                'file_name' => (string) $fileMeta['name'],
                'file_path' => (string) $fileMeta['path'],
                'file_hash' => (string) $fileMeta['hash'],
                'total_rows' => $picked->count(),
                'total_transactions' => $transactions,
                'total_amount' => $totalAmount,
                'status' => $status === DonationStatusEnum::APPROVED
                    ? DonasiBatch::STATUS_APPROVED
                    : DonasiBatch::STATUS_PENDING,
                'catatan' => $batchCatatan,
            ]);

            $lookup = $this->preloadMuzakiLookup($picked, $upzMuzaki);
            $nextNpwzSeq = null;
            $newMuzakiCount = 0;
            $cache = [];
            $insertPayloads = [];

            foreach ($picked as $row) {
                $penyumbang = $this->resolveMuzaki($row, $cache, $lookup, $upzMuzaki, $nextNpwzSeq, $newMuzakiCount);
                $catatan = collect([$row['keterangan'] ?? '', $catatanSuffix])
                    ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                    ->implode("\n") ?: null;

                foreach ($row['items'] as $item) {
                    $insertPayloads[] = [
                        'muzaki_id' => $penyumbang->id,
                        'created_by' => $actor->id,
                        'batch_id' => $batch->id,
                        'jumlah' => $item['jumlah'],
                        'jenis_dana' => $item['jenis'],
                        'tanggal' => $row['tanggal'],
                        'periode' => ($row['periode'] ?? '') !== '' ? $row['periode'] : null,
                        'metode' => $metode,
                        'status' => $status->value,
                        'verified_by' => $status === DonationStatusEnum::APPROVED ? $actor->id : null,
                        'verified_at' => $status === DonationStatusEnum::APPROVED ? $now : null,
                        'catatan' => $catatan,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($insertPayloads, 500) as $chunk) {
                Donasi::insert($chunk);
            }

            $this->auditService->log('kas_masuk_batch_imported', $batch, [
                'file_name' => $batch->file_name,
                'total_rows' => $batch->total_rows,
                'total_transactions' => $batch->total_transactions,
                'total_amount' => (float) $batch->total_amount,
                'status' => $status->value,
                'new_muzaki_count' => $newMuzakiCount,
            ]);

            return [
                'batch' => $batch,
                'new_muzaki_count' => $newMuzakiCount,
            ];
        });

        $this->cleanupPreviousPreview($sessionKey);

        return $result;
    }

    /**
     * Tandai baris: NPWZ/anggota dikenal atau baru, dan kemungkinan duplikat transaksi.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    private function annotateRows(Collection $rows, ?Muzaki $upzMuzaki): Collection
    {
        $lookup = $this->preloadMuzakiLookup($rows, $upzMuzaki);

        $matchedIds = $lookup['by_npwz']->values()
            ->merge($lookup['by_nik_hash']->values())
            ->merge($lookup['by_name']->values())
            ->pluck('id')
            ->unique()
            ->values()
            ->all();

        $tanggalList = $rows->pluck('tanggal')->filter()->unique()->values()->all();
        $existingKeys = [];

        if ($matchedIds !== [] && $tanggalList !== []) {
            foreach (array_chunk($matchedIds, 500) as $idChunk) {
                Donasi::whereIn('muzaki_id', $idChunk)
                    ->whereIn('tanggal', $tanggalList)
                    ->get(['muzaki_id', 'tanggal', 'jenis_dana', 'jumlah'])
                    ->each(function (Donasi $donasi) use (&$existingKeys): void {
                        $key = $donasi->muzaki_id.'|'
                            .$donasi->tanggal->format('Y-m-d').'|'
                            .$donasi->jenis_dana->value.'|'
                            .number_format((float) $donasi->jumlah, 2, '.', '');
                        $existingKeys[$key] = true;
                    });
            }
        }

        return $rows->map(function (array $row) use ($lookup, $existingKeys) {
            $muzaki = null;
            if (($row['npwz'] ?? '') !== '') {
                $muzaki = $lookup['by_npwz']->get('k:'.$row['npwz']);
            } elseif (($row['nik'] ?? '') !== '') {
                $nikHash = PiiCrypto::hashId((string) $row['nik']);
                $muzaki = $nikHash !== null ? $lookup['by_nik_hash']->get('k:'.$nikHash) : null;
            } else {
                $muzaki = $lookup['by_name']->get('k:'.mb_strtolower(trim((string) ($row['nama'] ?? ''))));
            }

            $row['npwz_known'] = $muzaki !== null;
            $row['muzaki_nama'] = $muzaki?->nama;
            $row['muzaki_npwz'] = $muzaki?->npwz;

            $row['items'] = array_map(function (array $item) use ($muzaki, $row, $existingKeys) {
                $key = $muzaki === null ? null : $muzaki->id.'|'
                    .$row['tanggal'].'|'
                    .$item['jenis'].'|'
                    .number_format($item['jumlah'], 2, '.', '');
                $item['duplikat'] = $key !== null && isset($existingKeys[$key]);

                return $item;
            }, $row['items']);

            return $row;
        });
    }

    /**
     * Preload seluruh muzaki yang berpotensi cocok dalam beberapa query ber-chunk (hindari N+1).
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{by_npwz: Collection, by_nik_hash: Collection, by_name: Collection}
     */
    private function preloadMuzakiLookup(Collection $rows, ?Muzaki $upzMuzaki): array
    {
        $byNpwz = collect();
        $npwzList = $rows->pluck('npwz')->filter(fn ($v) => (string) $v !== '')->unique()->values()->all();
        foreach (array_chunk($npwzList, 500) as $chunk) {
            Muzaki::whereNpwzIn($chunk)->get()->each(function (Muzaki $m) use ($byNpwz): void {
                if ((string) $m->npwz !== '') {
                    $byNpwz->put('k:'.$m->npwz, $m);
                }
            });
        }

        $byNikHash = collect();
        $nikHashes = $rows->pluck('nik')
            ->filter(fn ($v) => (string) $v !== '')
            ->map(fn ($v) => PiiCrypto::hashId((string) $v))
            ->filter()
            ->unique()
            ->values()
            ->all();
        foreach (array_chunk($nikHashes, 500) as $chunk) {
            Muzaki::whereIn('nik_hash', $chunk)->get()->each(function (Muzaki $m) use ($byNikHash): void {
                if ((string) $m->nik_hash !== '') {
                    $byNikHash->put('k:'.$m->nik_hash, $m);
                }
            });
        }

        $byName = collect();
        $namesWithoutId = $rows->filter(fn (array $r) => ($r['npwz'] ?? '') === '' && ($r['nik'] ?? '') === '')
            ->pluck('nama')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $lembagaName = $upzMuzaki ? ($upzMuzaki->lembaga_instansi ?: $upzMuzaki->nama) : null;
        foreach (array_chunk($namesWithoutId, 500) as $chunk) {
            $matched = Muzaki::query()
                ->when($lembagaName !== null, fn ($q) => $q->where('lembaga_instansi', $lembagaName))
                ->whereIn('nama', $chunk)
                ->orderBy('id')
                ->get();

            foreach ($matched as $m) {
                $key = 'k:'.mb_strtolower($m->nama);
                if (! $byName->has($key)) {
                    $byName->put($key, $m);
                }
            }
        }

        return [
            'by_npwz' => $byNpwz,
            'by_nik_hash' => $byNikHash,
            'by_name' => $byName,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, Muzaki>  $cache
     * @param  array{by_npwz: Collection, by_nik_hash: Collection, by_name: Collection}  $lookup
     */
    private function resolveMuzaki(
        array $row,
        array &$cache,
        array $lookup,
        ?Muzaki $upzMuzaki,
        ?int &$nextNpwzSeq,
        int &$newMuzakiCount
    ): Muzaki {
        $npwz = trim((string) ($row['npwz'] ?? ''));
        $nik = trim((string) ($row['nik'] ?? ''));
        $noHp = trim((string) ($row['no_hp'] ?? ''));
        $nama = Str::limit(trim((string) ($row['nama'] ?? 'Muzaki')), 255, '');
        $lembagaName = $upzMuzaki ? ($upzMuzaki->lembaga_instansi ?: $upzMuzaki->nama) : null;

        $cacheKey = $npwz !== ''
            ? 'npwz:'.$npwz
            : ($nik !== '' ? 'nik:'.$nik : 'name:'.mb_strtolower($nama));

        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $muzaki = null;
        if ($npwz !== '') {
            $muzaki = $lookup['by_npwz']->get('k:'.$npwz) ?? Muzaki::whereNpwz($npwz)->first();
        }
        if (! $muzaki && $nik !== '') {
            $nikHash = PiiCrypto::hashId($nik);
            $muzaki = ($nikHash !== null ? $lookup['by_nik_hash']->get('k:'.$nikHash) : null)
                ?? Muzaki::whereNik($nik)->first();
        }
        if (! $muzaki && $npwz === '' && $nama !== '') {
            $muzaki = $lookup['by_name']->get('k:'.mb_strtolower($nama));
        }

        if (! $muzaki) {
            if ($npwz === '' && $nextNpwzSeq === null) {
                $nextNpwzSeq = Muzaki::nextNpwzSequence();
            }

            $allocatedNpwz = $npwz !== '' ? $npwz : Muzaki::allocateNpwz($nextNpwzSeq);

            $muzaki = Muzaki::create([
                'npwz' => $allocatedNpwz,
                'nama' => $nama,
                'nik' => $nik !== '' ? $nik : null,
                'no_hp' => $noHp !== '' ? $noHp : null,
                'jenis' => JenisMuzakiEnum::INDIVIDU,
                'lembaga_instansi' => $lembagaName,
                'is_active' => true,
            ]);
            $newMuzakiCount++;
        }

        return $cache[$cacheKey] = $muzaki;
    }

    private function cleanupPreviousPreview(string $sessionKey): void
    {
        $previous = session($sessionKey);
        if (is_array($previous) && ! empty($previous['preview_path'])) {
            Storage::disk('private')->delete((string) $previous['preview_path']);
        }
        session()->forget($sessionKey);
    }
}
