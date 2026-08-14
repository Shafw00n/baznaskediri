<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use SplFileObject;

class CsvImportService
{
    /**
     * Parse CSV file into assoc rows keyed by header. Auto-detect
     * comma/semicolon delimiter, strip BOM, skip empty lines.
     *
     * @return Collection<int, array<string, string>>
     */
    public function parse(UploadedFile $file): Collection
    {
        $path = $file->getRealPath();

        $content = file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        $firstLine = strtok($content, "\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $temp = tempnam(sys_get_temp_dir(), 'csv_');
        file_put_contents($temp, $content);

        $csv = new SplFileObject($temp, 'r');
        $csv->setFlags(SplFileObject::READ_CSV | SplFileObject::READ_AHEAD | SplFileObject::SKIP_EMPTY);
        $csv->setCsvControl($delimiter);

        $headers = null;
        $rows = collect();

        foreach ($csv as $index => $line) {
            if ($index === 0) {
                $headers = array_map(fn ($h) => trim((string) $h), $line);

                continue;
            }

            if (count($line) === 1 && trim((string) $line[0]) === '') {
                continue;
            }

            $row = [];
            foreach ($headers as $i => $header) {
                $row[$header] = trim((string) ($line[$i] ?? ''));
            }

            $rows->push($row);
        }

        unlink($temp);

        return $rows;
    }
}