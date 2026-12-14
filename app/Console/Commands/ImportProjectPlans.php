<?php

namespace App\Console\Commands;

use App\Models\ProjectPlan;
use Illuminate\Console\Command;
use ZipArchive;

class ImportProjectPlans extends Command
{
    protected $signature = 'project-plans:import
                            {--file= : Path xlsx (default database/data/planning_digital_transformation.xlsx)}
                            {--fresh : Hapus rencana yang sudah ada lalu impor ulang}';

    protected $description = 'Impor Planning Digital Transformation USH dari Excel ke project_plans';

    public function handle(): int
    {
        $path = (string) ($this->option('file') ?: database_path('data/planning_digital_transformation.xlsx'));
        if (! is_file($path)) {
            $this->error('File tidak ditemukan: '.$path);

            return self::FAILURE;
        }

        [$rows, $spans] = $this->readSheet($path);
        $items = $this->parseItems($rows, $spans);

        if ($items === []) {
            $this->error('Tidak ada item yang terbaca dari Excel.');

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            ProjectPlan::query()->delete();
        }

        $created = 0;
        $updated = 0;
        foreach ($items as $item) {
            $existing = ProjectPlan::query()
                ->where('name', $item['name'])
                ->where('category', $item['category'])
                ->first();

            if ($existing) {
                $existing->update($item);
                $updated++;
            } else {
                ProjectPlan::create($item);
                $created++;
            }
        }

        $this->info("Selesai. Baru: {$created}, diperbarui: {$updated}, total baris: ".count($items).'.');

        return self::SUCCESS;
    }

    /**
     * @return list<list<string|null>>
     */
    private function readSheet(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Gagal membuka xlsx.');
        }

        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if (is_string($sharedXml) && $sharedXml !== '') {
            $xml = simplexml_load_string($sharedXml);
            if ($xml) {
                foreach ($xml->si as $si) {
                    $text = '';
                    if (isset($si->t)) {
                        $text = (string) $si->t;
                    }
                    foreach ($si->r as $run) {
                        $text .= (string) $run->t;
                    }
                    $shared[] = $text;
                }
            }
        }

        $stylesXml = $zip->getFromName('xl/styles.xml');
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if (! is_string($sheetXml) || $sheetXml === '') {
            throw new \RuntimeException('Sheet pertama tidak ditemukan.');
        }

        $coloredStyles = $this->coloredStyleIndexes(is_string($stylesXml) ? $stylesXml : '');
        $sheet = simplexml_load_string($sheetXml);
        $rows = [];
        $spans = [];
        foreach ($sheet->sheetData->row as $row) {
            $index = (int) $row['r'];
            $cells = [];
            $weekCols = [];
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                $col = $this->columnIndex($ref);
                $type = (string) $cell['t'];
                $value = isset($cell->v) ? (string) $cell->v : null;
                if ($type === 's' && $value !== null && $value !== '') {
                    $value = $shared[(int) $value] ?? $value;
                }
                if ($type === 'inlineStr' && isset($cell->is->t)) {
                    $value = (string) $cell->is->t;
                }
                $cells[$col] = $value;
                $style = isset($cell['s']) ? (int) $cell['s'] : null;
                if ($col >= 5 && $style !== null && isset($coloredStyles[$style])) {
                    $weekCols[] = $col;
                }
            }
            $rows[$index] = $cells;
            if ($weekCols !== []) {
                $spans[$index] = [min($weekCols), max($weekCols)];
            }
        }

        ksort($rows);

        return [$rows, $spans];
    }

    /**
     * @return array<int, true>
     */
    private function coloredStyleIndexes(string $stylesXml): array
    {
        if ($stylesXml === '') {
            return [];
        }

        $stylesXml = preg_replace('/xmlns[^=]*="[^"]*"/', '', $stylesXml) ?? $stylesXml;
        $xml = simplexml_load_string($stylesXml);
        if (! $xml) {
            return [];
        }

        $solidFills = [];
        $fillIndex = 0;
        foreach ($xml->fills->fill as $fill) {
            $pattern = strtolower((string) ($fill->patternFill['patternType'] ?? ''));
            $rgb = strtoupper((string) ($fill->patternFill->fgColor['rgb'] ?? ''));
            $solidFills[$fillIndex] = $pattern === 'solid' && $rgb !== '' && ! in_array($rgb, ['FFFFFFFF', 'FF000000'], true);
            $fillIndex++;
        }

        $colored = [];
        $styleIndex = 0;
        foreach ($xml->cellXfs->xf as $xf) {
            $fillId = (int) ($xf['fillId'] ?? 0);
            if ($solidFills[$fillId] ?? false) {
                $colored[$styleIndex] = true;
            }
            $styleIndex++;
        }

        return $colored;
    }

    /**
     * @param  array<int, array<int, string|null>>  $rows
     * @param  array<int, array{0: int, 1: int}>  $spans
     * @return list<array<string, mixed>>
     */
    private function parseItems(array $rows, array $spans): array
    {
        $category = null;
        $sub = null;
        $items = [];
        $order = 0;

        foreach ($rows as $rowNumber => $cells) {
            $a = $this->cell($cells, 0);
            $b = $this->cell($cells, 1);
            $c = $this->cell($cells, 2);
            $pic = $this->cell($cells, 3);
            $statusRaw = $this->cell($cells, 4);

            if ($a !== null && ! str_starts_with($a, '*')) {
                $category = $a;
                $sub = null;

                continue;
            }

            if ($b !== null && $c === null && ! $this->looksLikeNumber($b)) {
                $sub = $b;

                continue;
            }

            if ($c === null || $category === null) {
                continue;
            }

            $status = $this->mapStatus($statusRaw);
            $progress = match ($status) {
                'completed' => 100,
                'in_progress' => 50,
                default => 0,
            };

            $label = $sub ? $category.' / '.$sub : $category;
            $order++;
            $dates = isset($spans[$rowNumber])
                ? $this->weekRange($spans[$rowNumber][0], $spans[$rowNumber][1])
                : [null, null];

            $items[] = [
                'name' => mb_substr($c, 0, 255),
                'category' => mb_substr($label, 0, 180),
                'pic' => $pic ? mb_substr($pic, 0, 100) : null,
                'status' => $status,
                'start_date' => $dates[0],
                'end_date' => $dates[1],
                'progress' => $progress,
                'sort_order' => $order,
                'is_active' => true,
                'notes' => $b && $this->looksLikeNumber($b) ? 'No. '.$b : null,
            ];
        }

        return $items;
    }

    /**
     * @param  array<int, string|null>  $cells
     */
    private function cell(array $cells, int $index): ?string
    {
        $value = $cells[$index] ?? null;
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function weekRange(int $firstCol, int $lastCol): array
    {
        $origin = \Carbon\Carbon::parse('2026-06-01')->startOfDay();
        $start = $origin->copy()->addDays(($firstCol - 5) * 7);
        $end = $origin->copy()->addDays(($lastCol - 5) * 7 + 6);

        return [$start->toDateString(), $end->toDateString()];
    }

    private function looksLikeNumber(string $value): bool
    {
        return (bool) preg_match('/^\d+(\.\d+)?$/', $value);
    }

    private function mapStatus(?string $status): string
    {
        $key = strtolower(trim((string) $status));

        return match ($key) {
            'completed', 'selesai', 'done' => 'completed',
            'in progress', 'in_progress', 'diproses' => 'in_progress',
            'blocked' => 'blocked',
            default => 'not_started',
        };
    }

    private function columnIndex(string $ref): int
    {
        preg_match('/^[A-Z]+/', $ref, $match);
        $letters = $match[0] ?? 'A';
        $index = 0;
        foreach (str_split($letters) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return $index - 1;
    }
}
