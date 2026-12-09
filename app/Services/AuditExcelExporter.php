<?php

namespace App\Services;

use App\Models\AuditSidak;
use App\Models\Lokasi;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Collection;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class AuditExcelExporter
{
    private const XML_NAMESPACE = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /**
     * @param  Collection<int, AuditSidak>  $audits
     * @param  Collection<int, Lokasi>  $lokasiList
     */
    public function download(Collection $audits, Collection $lokasiList, int $tahun, string $jenis = 'mixer'): BinaryFileResponse
    {
        if (! class_exists(\PharData::class) || ! class_exists(DOMDocument::class)) {
            throw new RuntimeException('Ekspor Excel memerlukan ekstensi Phar dan DOM PHP.');
        }

        $auditConfig = config(match ($jenis) {
            'mixer' => 'audit',
            'dipping' => 'audit-dipping',
            'office' => 'audit-office',
            'field-support' => 'audit-field-support',
            'workshop' => 'audit-workshop',
            default => throw new RuntimeException('Jenis audit tidak dikenali.'),
        });
        $templateJenis = $jenis === 'workshop' ? 'field-support' : $jenis;
        $template = resource_path('excel/audit-'.$templateJenis.'-template.xlsx');
        if (! is_file($template)) {
            throw new RuntimeException('Template Excel audit tidak ditemukan.');
        }

        $temporaryFile = tempnam(storage_path('app/private'), 'audit-export-');
        if ($temporaryFile === false) {
            throw new RuntimeException('File sementara untuk ekspor Excel tidak dapat dibuat.');
        }

        $outputFile = $temporaryFile.'.zip';
        $rebuiltFile = $outputFile.'.new';
        rename($temporaryFile, $outputFile);

        try {
            if (! copy($template, $outputFile)) {
                throw new RuntimeException('Template Excel tidak dapat disiapkan.');
            }

            $archive = new \PharData($outputFile);
            $updates = [];
            $removedEntries = [];
            $sharedStrings = $this->readSharedStrings($archive);
            $auditsByPeriod = $this->groupAudits($audits, $lokasiList);

            if ($jenis === 'dipping') {
                $nilai = $this->parseSheet($this->readArchiveEntry($archive, 'xl/worksheets/sheet4.xml'));
                $this->fillDippingInputSheet($nilai, $sharedStrings, $auditsByPeriod, $tahun, $auditConfig);
                $updates['xl/worksheets/sheet4.xml'] = $nilai->saveXML();
            } elseif ($jenis === 'office') {
                $nilai = $this->parseSheet($this->readArchiveEntry($archive, 'xl/worksheets/sheet5.xml'));
                $this->fillOfficeInputSheet($nilai, $sharedStrings, $auditsByPeriod, $tahun, $auditConfig);
                $updates['xl/worksheets/sheet5.xml'] = $nilai->saveXML();

                $grafik = $this->parseSheet($this->readArchiveEntry($archive, 'xl/worksheets/sheet4.xml'));
                $this->fillGrafikSheet($grafik, $sharedStrings, $auditsByPeriod, $auditConfig, 'office');
                $updates['xl/worksheets/sheet4.xml'] = $grafik->saveXML();
            } elseif (in_array($jenis, ['field-support', 'workshop'], true)) {
                $nilai = $this->parseSheet($this->readArchiveEntry($archive, 'xl/worksheets/sheet5.xml'));
                $namaAreaAudit = $jenis === 'workshop' ? 'WORKSHOP' : 'FIELD SUPPORT';
                $this->fillFieldSupportInputSheet($nilai, $sharedStrings, $auditsByPeriod, $tahun, $auditConfig, $namaAreaAudit);
                $updates['xl/worksheets/sheet5.xml'] = $nilai->saveXML();

                $grafik = $this->parseSheet($this->readArchiveEntry($archive, 'xl/worksheets/sheet4.xml'));
                $this->fillFieldSupportGrafikSheet($grafik, $sharedStrings, $auditsByPeriod, $auditConfig, $namaAreaAudit);
                $updates['xl/worksheets/sheet4.xml'] = $grafik->saveXML();
            } else {
                $nilai = $this->parseSheet($this->readArchiveEntry($archive, 'xl/worksheets/sheet5.xml'));
                $this->fillNilaiSheet($nilai, $sharedStrings, $auditsByPeriod, $tahun, $auditConfig);
                $updates['xl/worksheets/sheet5.xml'] = $nilai->saveXML();

                $grafik = $this->parseSheet($this->readArchiveEntry($archive, 'xl/worksheets/sheet4.xml'));
                $this->fillGrafikSheet($grafik, $sharedStrings, $auditsByPeriod, $auditConfig);
                $updates['xl/worksheets/sheet4.xml'] = $grafik->saveXML();
            }

            $rankedLocations = $this->rankedLocationResults($audits, $auditConfig, $jenis);
            foreach ([
                'xl/worksheets/sheet1.xml',
                'xl/worksheets/sheet2.xml',
                'xl/worksheets/sheet3.xml',
            ] as $sheetIndex => $sheetPath) {
                $this->removeEvidencePhotos($archive, $sheetPath, $updates, $removedEntries);
                $sheet = $this->parseSheet($this->readArchiveEntry($archive, $sheetPath));
                $this->fillLocationSheet($sheet, $tahun, $rankedLocations, $jenis, $sheetIndex);
                $updates[$sheetPath] = $sheet->saveXML();
            }

            $updates['xl/workbook.xml'] = $this->workbookWithRecalculation($archive);
            $this->writeZipArchive($outputFile, $rebuiltFile, $archive, $updates, $removedEntries);
            unset($archive);
            unlink($outputFile);
            rename($rebuiltFile, $outputFile);

            $namaJenis = $jenis === 'field-support' ? 'Field-Support' : ucfirst($jenis);
            $filename = 'Hasil-Audit-'.$namaJenis.'-'.$tahun.'.xlsx';

            return response()->download($outputFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (Throwable $exception) {
            unset($archive);
            if (is_file($outputFile)) {
                unlink($outputFile);
            }
            if (is_file($rebuiltFile)) {
                unlink($rebuiltFile);
            }

            throw $exception;
        }
    }

    /**
     * @param  Collection<int, AuditSidak>  $audits
     * @param  Collection<int, Lokasi>  $lokasiList
     * @return array<int, array<int, array<string, AuditSidak>>>
     */
    private function groupAudits(Collection $audits, Collection $lokasiList): array
    {
        $locationCodes = [];
        foreach ($lokasiList as $lokasi) {
            $code = $this->locationCode($lokasi->nama);
            if ($code !== null) {
                $locationCodes[$lokasi->id] = $code;
            }
        }

        $auditsByPeriod = [];
        foreach ($audits as $audit) {
            $code = $locationCodes[$audit->lokasi_id] ?? null;
            if ($code === null) {
                continue;
            }

            $auditsByPeriod[$audit->bulan][$audit->minggu][$code] = $audit;
        }

        return $auditsByPeriod;
    }

    /**
     * @param  array<int, array<int, array<string, AuditSidak>>>  $auditsByPeriod
     * @param  array<int, string>  $sharedStrings
     */
    private function fillNilaiSheet(DOMDocument $document, array $sharedStrings, array $auditsByPeriod, int $tahun, array $auditConfig): void
    {
        $xpath = $this->xpath($document);
        $rows = $this->indexRows($xpath);
        $cells = $this->indexCells($rows);
        $columnsByPeriod = $this->periodColumns($cells, $sharedStrings);
        $dataColumns = collect($columnsByPeriod)->flatMap(fn (array $weeks) => collect($weeks)->flatten())->unique()->values()->all();
        $rowByPoint = $this->pointRows($cells, $sharedStrings);

        $groupRows = ['1' => 13, '2' => 22, '3' => 34, '4' => 43, '5' => 52, '6' => 60, '7' => 71];
        foreach ($rowByPoint as $row) {
            foreach ($dataColumns as $column) {
                $this->clearCell($this->cell($document, $rows, $cells, $row, $column));
            }
        }

        foreach (array_merge(array_values($groupRows), [72, 73, 74]) as $row) {
            foreach ($dataColumns as $column) {
                $this->clearCell($this->cell($document, $rows, $cells, $row, $column));
            }
        }

        $kelompok = $auditConfig['kelompok'];
        foreach ($auditsByPeriod as $bulan => $weeks) {
            foreach ($weeks as $minggu => $locations) {
                foreach ($locations as $kodeLokasi => $audit) {
                    $column = $columnsByPeriod[$bulan][$minggu][$kodeLokasi] ?? null;
                    if ($column === null) {
                        continue;
                    }

                    $nilai = (array) $audit->nilai;
                    $total = 0.0;
                    foreach ($kelompok as $bagian) {
                        $subtotal = 0;
                        foreach ($bagian['poin'] as $butir) {
                            $score = (int) ($nilai[$butir['kode']] ?? 0);
                            $subtotal += $score;
                            $pointRow = $rowByPoint[$butir['kode']] ?? null;
                            if ($pointRow !== null) {
                                $this->setNumericCell($this->cell($document, $rows, $cells, $pointRow, $column), $score);
                            }
                        }

                        $bobot = (float) $bagian['bobot'];
                        $kontribusi = $subtotal * $bobot;
                        $total += $kontribusi;
                        $summaryRow = $groupRows[$bagian['kode']];
                        $firstPointRow = min(array_map(fn (array $point): int => $rowByPoint[$point['kode']], $bagian['poin']));
                        $lastPointRow = max(array_map(fn (array $point): int => $rowByPoint[$point['kode']], $bagian['poin']));
                        $weightPercent = number_format($bobot * 100, 0, '.', '');
                        $formula = 'SUM('.$column.$firstPointRow.':'.$column.$lastPointRow.')*'.$weightPercent.'%';
                        $this->setFormulaCell($this->cell($document, $rows, $cells, $summaryRow, $column), $formula, $kontribusi);
                    }

                    $total = round($total, 2);
                    $this->setFormulaCell(
                        $this->cell($document, $rows, $cells, 72, $column),
                        '+'.$column.'13+'.$column.'22+'.$column.'34+'.$column.'43+'.$column.'52+'.$column.'60+'.$column.'71',
                        $total
                    );
                    $this->setNumericCell($this->cell($document, $rows, $cells, 73, $column), (float) $auditConfig['parameter_maksimum']);
                    $this->setFormulaCell(
                        $this->cell($document, $rows, $cells, 74, $column),
                        '+'.$column.'72/'.$column.'73',
                        round($total / (float) $auditConfig['parameter_maksimum'], 8)
                    );
                }
            }
        }

        $this->setStringCell($this->cell($document, $rows, $cells, 1, 'I'), 'HASIL AUDIT 5R FIELD SUPPORT (INTERNAL) - TAHUN '.$tahun);
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @param  array<int, array<int, array<string, AuditSidak>>>  $auditsByPeriod
     * @param  array<string, mixed>  $auditConfig
     */
    private function fillDippingInputSheet(DOMDocument $document, array $sharedStrings, array $auditsByPeriod, int $tahun, array $auditConfig): void
    {
        $xpath = $this->xpath($document);
        $rows = $this->indexRows($xpath);
        $cells = $this->indexCells($rows);
        $columnsByPeriod = $this->dippingPeriodColumns($cells, $sharedStrings);
        $dataColumns = collect($columnsByPeriod)->flatMap(fn (array $weeks) => collect($weeks)->flatten())->unique()->values()->all();
        $rowByPoint = $this->pointRows($cells, $sharedStrings, 'A');
        $groupRows = ['1' => 13, '2' => 22, '3' => 32, '4' => 42, '5' => 52, '6' => 61, '7' => 72];

        foreach ($rowByPoint as $row) {
            foreach ($dataColumns as $column) {
                $this->clearCell($this->cell($document, $rows, $cells, $row, $column));
            }
        }

        foreach (array_merge(array_values($groupRows), [73, 74, 75]) as $row) {
            foreach ($dataColumns as $column) {
                $this->clearCell($this->cell($document, $rows, $cells, $row, $column));
            }
        }

        foreach ($auditsByPeriod as $bulan => $weeks) {
            foreach ($weeks as $minggu => $locations) {
                foreach ($locations as $kodeLokasi => $audit) {
                    $column = $columnsByPeriod[$bulan][$minggu][$kodeLokasi] ?? null;
                    if ($column === null) {
                        continue;
                    }

                    $nilai = (array) $audit->nilai;
                    $total = 0.0;
                    foreach ($auditConfig['kelompok'] as $bagian) {
                        $subtotal = 0;
                        foreach ($bagian['poin'] as $butir) {
                            $score = (int) ($nilai[$butir['kode']] ?? 0);
                            $subtotal += $score;
                            $pointRow = $rowByPoint[$butir['kode']] ?? null;
                            if ($pointRow !== null) {
                                $this->setNumericCell($this->cell($document, $rows, $cells, $pointRow, $column), $score);
                            }
                        }

                        $bobot = (float) $bagian['bobot'];
                        $kontribusi = $subtotal * $bobot;
                        $total += $kontribusi;
                        $summaryRow = $groupRows[$bagian['kode']];
                        $pointRows = array_map(fn (array $point): int => $rowByPoint[$point['kode']], $bagian['poin']);
                        $formula = 'SUM('.$column.min($pointRows).':'.$column.max($pointRows).')*'.number_format($bobot * 100, 0, '.', '').'%';
                        $this->setFormulaCell($this->cell($document, $rows, $cells, $summaryRow, $column), $formula, $kontribusi);
                    }

                    $total = round($total, 2);
                    $formulaTotal = '+'.implode('+', array_map(fn (int $row): string => $column.$row, array_values($groupRows)));
                    $this->setFormulaCell($this->cell($document, $rows, $cells, 73, $column), $formulaTotal, $total);
                    $this->setNumericCell($this->cell($document, $rows, $cells, 74, $column), (float) $auditConfig['parameter_maksimum']);
                    $this->setFormulaCell(
                        $this->cell($document, $rows, $cells, 75, $column),
                        '+'.$column.'73/'.$column.'74',
                        round($total / (float) $auditConfig['parameter_maksimum'], 8)
                    );
                }
            }
        }

        $this->setStringCell($this->cell($document, $rows, $cells, 1, 'B'), 'HASIL AUDIT 5R DIPPING (INTERNAL) - TAHUN '.$tahun);
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @param  array<int, array<int, array<string, AuditSidak>>>  $auditsByPeriod
     * @param  array<string, mixed>  $auditConfig
     */
    private function fillOfficeInputSheet(DOMDocument $document, array $sharedStrings, array $auditsByPeriod, int $tahun, array $auditConfig): void
    {
        $xpath = $this->xpath($document);
        $rows = $this->indexRows($xpath);
        $cells = $this->indexCells($rows);
        $columnsByPeriod = $this->periodColumns($cells, $sharedStrings);
        $dataColumns = collect($columnsByPeriod)->flatMap(fn (array $weeks): array => collect($weeks)->flatten()->all())->unique()->values()->all();
        $rowByPoint = $this->pointRows($cells, $sharedStrings, 'A');
        $groupRows = ['1' => 13, '2' => 24, '3' => 35, '4' => 46, '5' => 56, '6' => 64, '7' => 75];

        foreach ($rowByPoint as $row) {
            foreach ($dataColumns as $column) {
                $this->clearCell($this->cell($document, $rows, $cells, $row, $column));
            }
        }

        foreach (array_merge(array_values($groupRows), [76, 77, 78]) as $row) {
            foreach ($dataColumns as $column) {
                $this->clearCell($this->cell($document, $rows, $cells, $row, $column));
            }
        }

        foreach ($auditsByPeriod as $bulan => $weeks) {
            foreach ($weeks as $minggu => $locations) {
                foreach ($locations as $kodeLokasi => $audit) {
                    $column = $columnsByPeriod[$bulan][$minggu][$kodeLokasi] ?? null;
                    if ($column === null) {
                        continue;
                    }

                    $nilai = (array) $audit->nilai;
                    $total = 0.0;
                    foreach ($auditConfig['kelompok'] as $bagian) {
                        $barisPoin = [];
                        $subtotal = 0;
                        foreach ($bagian['poin'] as $butir) {
                            $score = (int) ($nilai[$butir['kode']] ?? 0);
                            $subtotal += $score;
                            $pointRow = $rowByPoint[$butir['kode']] ?? null;
                            if ($pointRow !== null) {
                                $barisPoin[] = $pointRow;
                                $this->setNumericCell($this->cell($document, $rows, $cells, $pointRow, $column), $score);
                            }
                        }

                        $bobot = (float) $bagian['bobot'];
                        $kontribusi = $subtotal * $bobot;
                        $total += $kontribusi;
                        $formula = 'SUM('.$column.min($barisPoin).':'.$column.max($barisPoin).')*'.number_format($bobot * 100, 0, '.', '').'%';
                        $this->setFormulaCell($this->cell($document, $rows, $cells, $groupRows[$bagian['kode']], $column), $formula, $kontribusi);
                    }

                    $total = round($total, 2);
                    $formulaTotal = '+'.implode('+', array_map(fn (int $row): string => $column.$row, array_values($groupRows)));
                    $this->setFormulaCell($this->cell($document, $rows, $cells, 76, $column), $formulaTotal, $total);
                    $this->setNumericCell($this->cell($document, $rows, $cells, 77, $column), (float) $auditConfig['parameter_maksimum']);
                    $this->setFormulaCell(
                        $this->cell($document, $rows, $cells, 78, $column),
                        '+'.$column.'76/'.$column.'77',
                        round($total / (float) $auditConfig['parameter_maksimum'], 8)
                    );
                }
            }
        }

        $this->setStringCell($this->cell($document, $rows, $cells, 1, 'B'), 'HASIL AUDIT 5R OFFICE (INTERNAL) - TAHUN '.$tahun);
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @param  array<int, array<int, array<string, AuditSidak>>>  $auditsByPeriod
     * @param  array<string, mixed>  $auditConfig
     */
    private function fillFieldSupportInputSheet(DOMDocument $document, array $sharedStrings, array $auditsByPeriod, int $tahun, array $auditConfig, string $namaAreaAudit = 'FIELD SUPPORT'): void
    {
        $xpath = $this->xpath($document);
        $rows = $this->indexRows($xpath);
        $cells = $this->indexCells($rows);
        $columnsByPeriod = $this->periodColumns($cells, $sharedStrings);
        $dataColumns = collect($columnsByPeriod)->flatMap(fn (array $weeks): array => collect($weeks)->flatten()->all())->unique()->values()->all();
        $rowByPoint = $this->pointRows($cells, $sharedStrings, 'A');
        $groupRows = ['1' => 14, '2' => 27, '3' => 39, '4' => 50, '5' => 60, '6' => 73, '7' => 82];

        foreach ($auditConfig['kelompok'] as $bagian) {
            foreach ($bagian['poin'] as $butir) {
                if (isset($butir['baris_excel'])) {
                    $rowByPoint[$butir['kode']] = $butir['baris_excel'];
                }
            }
        }

        foreach ($rowByPoint as $row) {
            foreach ($dataColumns as $column) {
                $this->clearCell($this->cell($document, $rows, $cells, $row, $column));
            }
        }

        foreach (array_merge(array_values($groupRows), [83, 84, 85]) as $row) {
            foreach ($dataColumns as $column) {
                $this->clearCell($this->cell($document, $rows, $cells, $row, $column));
            }
        }

        foreach ($auditsByPeriod as $bulan => $weeks) {
            foreach ($weeks as $minggu => $locations) {
                foreach ($locations as $kodeLokasi => $audit) {
                    $column = $columnsByPeriod[$bulan][$minggu][$kodeLokasi] ?? null;
                    if ($column === null) {
                        continue;
                    }

                    $nilai = (array) $audit->nilai;
                    $total = 0.0;
                    foreach ($auditConfig['kelompok'] as $bagian) {
                        $barisPoin = [];
                        $subtotal = 0;
                        foreach ($bagian['poin'] as $butir) {
                            $score = (int) ($nilai[$butir['kode']] ?? 0);
                            $pointRow = $rowByPoint[$butir['kode']] ?? null;
                            if ($pointRow === null) {
                                continue;
                            }

                            $this->setNumericCell($this->cell($document, $rows, $cells, $pointRow, $column), $score);
                            if ($butir['masuk_rumus'] ?? true) {
                                $barisPoin[] = $pointRow;
                                $subtotal += $score;
                            }
                        }

                        $bobot = (float) $bagian['bobot'];
                        $kontribusi = $subtotal * $bobot;
                        $total += $kontribusi;
                        $formula = 'SUM('.$column.min($barisPoin).':'.$column.max($barisPoin).')*'.number_format($bobot * 100, 0, '.', '').'%';
                        $this->setFormulaCell($this->cell($document, $rows, $cells, $groupRows[$bagian['kode']], $column), $formula, $kontribusi);
                    }

                    $total = round($total, 2);
                    $formulaTotal = '+'.implode('+', array_map(fn (int $row): string => $column.$row, array_values($groupRows)));
                    $this->setFormulaCell($this->cell($document, $rows, $cells, 83, $column), $formulaTotal, $total);
                    $this->setNumericCell($this->cell($document, $rows, $cells, 84, $column), (float) $auditConfig['parameter_maksimum']);
                    $this->setFormulaCell(
                        $this->cell($document, $rows, $cells, 85, $column),
                        '+'.$column.'83/'.$column.'84',
                        round($total / (float) $auditConfig['parameter_maksimum'], 8)
                    );
                }
            }
        }

        $this->setStringCell($this->cell($document, $rows, $cells, 1, 'H'), 'HASIL AUDIT 5R '.$namaAreaAudit.' (INTERNAL) - TAHUN '.$tahun);
    }

    /**
     * @param  array<int, array<string, DOMElement>>  $cells
     * @param  array<int, string>  $sharedStrings
     * @return array<int, array<int, array<string, string>>>
     */
    private function dippingPeriodColumns(array $cells, array $sharedStrings): array
    {
        $monthStarts = [];
        foreach ($cells[4] ?? [] as $column => $cell) {
            $month = $this->monthNumber($this->cellValue($cell, $sharedStrings));
            if ($month !== null) {
                $monthStarts[] = ['column' => $this->columnNumber($column), 'month' => $month];
            }
        }
        usort($monthStarts, fn (array $left, array $right): int => $left['column'] <=> $right['column']);

        $periodColumns = [];
        foreach ([5, 14, 23, 33, 43, 53, 62] as $headerRow) {
            $weekStarts = [];
            foreach ($cells[$headerRow] ?? [] as $column => $cell) {
                if (preg_match('/minggu\s*([12])/i', $this->cellValue($cell, $sharedStrings), $matches) === 1) {
                    $columnNumber = $this->columnNumber($column);
                    $month = $this->monthForColumn($columnNumber, $monthStarts);
                    if ($month === null) {
                        continue;
                    }

                    $weekStarts[] = [
                        'column' => $columnNumber,
                        'bulan' => $month,
                    ];
                }
            }
            usort($weekStarts, fn (array $left, array $right): int => $left['column'] <=> $right['column']);

            $weekNumberByMonth = [];
            foreach ($weekStarts as $index => $weekStart) {
                $weekNumberByMonth[$weekStart['bulan']] = ($weekNumberByMonth[$weekStart['bulan']] ?? 0) + 1;
                $weekNumber = min($weekNumberByMonth[$weekStart['bulan']], 2);
                $nextStart = $weekStarts[$index + 1]['column'] ?? PHP_INT_MAX;
                foreach ($cells[$headerRow + 1] ?? [] as $column => $cell) {
                    $columnNumber = $this->columnNumber($column);
                    if ($columnNumber < $weekStart['column'] || $columnNumber >= $nextStart) {
                        continue;
                    }

                    $code = strtoupper(trim($this->cellValue($cell, $sharedStrings)));
                    if (in_array($code, ['LKP', 'KJG', 'DIV2'], true)) {
                        $periodColumns[$weekStart['bulan']][$weekNumber][$code] = $column;
                    }
                }
            }
        }

        return $periodColumns;
    }

    /**
     * @param  list<array{column: int, month: int}>  $monthStarts
     */
    private function monthForColumn(int $column, array $monthStarts): ?int
    {
        $month = null;
        foreach ($monthStarts as $monthStart) {
            if ($monthStart['column'] > $column) {
                break;
            }

            $month = $monthStart['month'];
        }

        return $month;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @param  array<int, array<int, array<string, AuditSidak>>>  $auditsByPeriod
     */
    private function fillGrafikSheet(DOMDocument $document, array $sharedStrings, array $auditsByPeriod, array $auditConfig, string $jenis = 'mixer'): void
    {
        $xpath = $this->xpath($document);
        $rows = $this->indexRows($xpath);
        $cells = $this->indexCells($rows);
        $periodRows = [];

        foreach ($cells as $rowNumber => $rowCells) {
            if (! isset($rowCells['A'])) {
                continue;
            }

            $label = strtoupper(trim($this->cellValue($rowCells['A'], $sharedStrings)));
            $parts = preg_split('/\s+/', $label) ?: [];
            $bulan = $this->monthNumber($parts[0] ?? '');
            if ($bulan === null) {
                continue;
            }

            $minggu = isset($parts[1]) && in_array($parts[1], ['1', '2'], true) ? (int) $parts[1] : null;
            $dataRow = $rowNumber + 3;
            if (! isset($rows[$dataRow])) {
                continue;
            }

            $locationColumns = $jenis === 'office' ? ['A', 'B', 'C'] : ['A', 'B', 'C', 'D'];
            foreach ($locationColumns as $column) {
                $this->clearCell($this->cell($document, $rows, $cells, $dataRow, $column));
            }

            $periodRows[] = ['row' => $dataRow, 'bulan' => $bulan, 'minggu' => $minggu];
        }

        foreach ($periodRows as $period) {
            $locationsByColumn = $jenis === 'office'
                ? ['A' => 'LKP', 'B' => 'KJG', 'C' => 'DIV2']
                : ['A' => 'LKP', 'B' => 'KJG', 'C' => 'DIV2', 'D' => 'BNN'];
            foreach ($locationsByColumn as $column => $kodeLokasi) {
                $valores = [];
                $weeks = $period['minggu'] === null ? [1, 2] : [$period['minggu']];
                foreach ($weeks as $week) {
                    $audit = $auditsByPeriod[$period['bulan']][$week][$kodeLokasi] ?? null;
                    if ($audit instanceof AuditSidak) {
                        $valores[] = $this->calculatedTotal($audit, $auditConfig) / (float) $auditConfig['parameter_maksimum'];
                    }
                }

                $cell = $this->cell($document, $rows, $cells, $period['row'], $column);
                if ($valores === []) {
                    $this->clearCell($cell);
                } else {
                    $this->setNumericCell($cell, array_sum($valores) / count($valores));
                }
            }
        }
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @param  array<int, array<int, array<string, AuditSidak>>>  $auditsByPeriod
     * @param  array<string, mixed>  $auditConfig
     */
    private function fillFieldSupportGrafikSheet(DOMDocument $document, array $sharedStrings, array $auditsByPeriod, array $auditConfig, string $namaAreaAudit = 'FIELD SUPPORT'): void
    {
        $xpath = $this->xpath($document);
        $rows = $this->indexRows($xpath);
        $cells = $this->indexCells($rows);

        if ($namaAreaAudit !== 'FIELD SUPPORT') {
            foreach ($cells as $rowCells) {
                foreach ($rowCells as $cell) {
                    $value = $this->cellValue($cell, $sharedStrings);
                    if (str_contains(strtoupper($value), 'FIELD SUPPORT')) {
                        $this->setStringCell($cell, str_ireplace('FIELD SUPPORT', $namaAreaAudit, $value));
                    }
                }
            }
        }

        foreach ($cells as $rowNumber => $rowCells) {
            if (! isset($rowCells['E'])) {
                continue;
            }

            $label = strtoupper(trim($this->cellValue($rowCells['E'], $sharedStrings)));
            $parts = preg_split('/\s+/', $label) ?: [];
            $bulan = $this->monthNumber($parts[0] ?? '');
            if ($bulan === null) {
                continue;
            }

            $minggu = isset($parts[1]) && in_array($parts[1], ['1', '2'], true) ? (int) $parts[1] : null;
            $dataRow = $rowNumber + 3;
            if (! isset($rows[$dataRow])) {
                continue;
            }

            foreach (['E' => 'LKP', 'F' => 'KJG', 'G' => 'DIV2'] as $column => $kodeLokasi) {
                $nilaiPeriode = [];
                $mingguAudit = $minggu === null ? [1, 2] : [$minggu];
                foreach ($mingguAudit as $mingguKe) {
                    $audit = $auditsByPeriod[$bulan][$mingguKe][$kodeLokasi] ?? null;
                    if ($audit instanceof AuditSidak) {
                        $nilaiPeriode[] = $this->calculatedTotal($audit, $auditConfig) / (float) $auditConfig['parameter_maksimum'];
                    }
                }

                $cell = $this->cell($document, $rows, $cells, $dataRow, $column);
                if ($nilaiPeriode === []) {
                    $this->clearCell($cell);
                } else {
                    $this->setNumericCell($cell, array_sum($nilaiPeriode) / count($nilaiPeriode));
                }
            }
        }
    }

    /** @param list<array{kode: string, nama: string, persentase: float}> $rankedLocations */
    private function fillLocationSheet(DOMDocument $document, int $tahun, array $rankedLocations, string $jenis, int $sheetIndex = 0): void
    {
        $xpath = $this->xpath($document);
        $rows = $this->indexRows($xpath);
        $cells = $this->indexCells($rows);
        $jenisTampilan = $jenis === 'workshop' ? 'field-support' : $jenis;

        $headerColumn = match (true) {
            $jenisTampilan === 'office' && $sheetIndex === 2 => 'H',
            $jenisTampilan === 'field-support' && $sheetIndex === 2 => 'G',
            $jenisTampilan === 'office' => 'I',
            default => 'H',
        };
        $this->setStringCell($this->cell($document, $rows, $cells, 4, $headerColumn), 'HASIL AUDIT INTERNAL SISTEM MUTU TAHUN '.$tahun);
        $this->setStringCell($this->cell($document, $rows, $cells, 5, 'A'), 'TAHUN '.$tahun);

        $officeRowOffset = $jenisTampilan === 'office' && $sheetIndex === 2 ? 2 : 0;
        $fieldSupportRowOffset = $jenisTampilan === 'field-support' && $sheetIndex === 2 ? 1 : 0;
        $rowNilai = ($jenisTampilan === 'dipping' ? 15 : ($jenisTampilan === 'office' ? 13 : 14)) + $officeRowOffset + $fieldSupportRowOffset;
        $rowNama = ($jenisTampilan === 'dipping' ? 17 : ($jenisTampilan === 'office' ? 15 : 16)) + $officeRowOffset + $fieldSupportRowOffset;
        $columns = $jenisTampilan === 'office' ? ['A', 'C', $sheetIndex === 2 ? 'E' : 'F'] : ['A', 'C', 'E'];
        foreach ($columns as $index => $column) {
            $lokasi = $rankedLocations[$index] ?? null;
            if ($lokasi === null) {
                $this->clearCell($this->cell($document, $rows, $cells, $rowNilai, $column));
                $this->clearCell($this->cell($document, $rows, $cells, $rowNama, $column));

                continue;
            }

            $this->setNumericCell($this->cell($document, $rows, $cells, $rowNilai, $column), $lokasi['persentase']);
            $this->setStringCell($this->cell($document, $rows, $cells, $rowNama, $column), $lokasi['nama']);
        }

        $sampleCells = match (true) {
            $jenisTampilan === 'dipping' => [['H', 16], ['K', 16], ['H', 31], ['K', 31], ['C', 31], ['C', 32]],
            $jenisTampilan === 'office' && $sheetIndex === 2 => [['H', 17], ['K', 17]],
            $jenisTampilan === 'office' && $sheetIndex === 1 => [['I', 15], ['L', 15], ['I', 30], ['L', 30]],
            $jenisTampilan === 'office' => [['I', 17], ['L', 17]],
            $jenisTampilan === 'field-support' && $sheetIndex === 2 => [['G', 17], ['J', 17]],
            $jenisTampilan === 'field-support' && $sheetIndex === 1 => [['H', 16], ['K', 16]],
            $jenisTampilan === 'field-support' => [['H', 16], ['K', 16], ['H', 31], ['K', 31]],
            default => [['H', 17], ['K', 17], ['H', 31], ['K', 31]],
        };
        foreach ($sampleCells as [$column, $row]) {
            $this->clearCell($this->cell($document, $rows, $cells, $row, $column));
        }

        if ($jenis === 'workshop') {
            $columnTitle = $sheetIndex === 2 ? 'G' : 'H';
            $lokasiTitle = ['LAKOP', 'KIJUNG', 'DIVISI 2'][$sheetIndex] ?? 'WORKSHOP';
            $this->setStringCell($this->cell($document, $rows, $cells, 5, $columnTitle), 'WORKSHOP '.$lokasiTitle);
        }
    }

    /** @param array<string, string> $updates */
    private function removeEvidencePhotos(\PharData $archive, string $sheetPath, array &$updates, array &$removedEntries): void
    {
        $sheetRelationshipsPath = dirname($sheetPath).'/_rels/'.basename($sheetPath).'.rels';
        $sheetRelationships = $this->parseSheet($this->readArchiveEntry($archive, $sheetRelationshipsPath));
        $sheetRelationshipXpath = new DOMXPath($sheetRelationships);
        $sheetRelationshipXpath->registerNamespace('p', 'http://schemas.openxmlformats.org/package/2006/relationships');

        foreach ($sheetRelationshipXpath->query('//p:Relationship') as $sheetRelationship) {
            if (! $sheetRelationship instanceof DOMElement || ! str_ends_with($sheetRelationship->getAttribute('Type'), '/drawing')) {
                continue;
            }

            $drawingPath = $this->relationshipTarget($sheetPath, $sheetRelationship->getAttribute('Target'));
            $drawingRelationshipsPath = dirname($drawingPath).'/_rels/'.basename($drawingPath).'.rels';
            $drawing = $this->parseSheet($this->readArchiveEntry($archive, $drawingPath));
            $drawingRelationships = $this->parseSheet($this->readArchiveEntry($archive, $drawingRelationshipsPath));
            $drawingXpath = new DOMXPath($drawing);
            $drawingXpath->registerNamespace('xdr', 'http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing');
            $drawingXpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
            $drawingXpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $relationshipXpath = new DOMXPath($drawingRelationships);
            $relationshipXpath->registerNamespace('p', 'http://schemas.openxmlformats.org/package/2006/relationships');

            $imageTargets = [];
            foreach ($relationshipXpath->query('//p:Relationship') as $relationship) {
                if ($relationship instanceof DOMElement) {
                    $imageTargets[$relationship->getAttribute('Id')] = $this->relationshipTarget($drawingPath, $relationship->getAttribute('Target'));
                }
            }

            $photoRelationships = [];
            $photoMediaPaths = [];
            foreach ($drawingXpath->query('/xdr:wsDr/xdr:twoCellAnchor | /xdr:wsDr/xdr:oneCellAnchor') as $anchor) {
                $picture = $drawingXpath->query('./xdr:pic', $anchor)->item(0);
                $embed = $picture instanceof DOMElement ? $drawingXpath->query('.//a:blip', $picture)->item(0) : null;
                if (! $embed instanceof DOMElement) {
                    continue;
                }

                $relationshipId = $embed->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'embed');
                $mediaPath = $imageTargets[$relationshipId] ?? '';
                if (! preg_match('/\.(?:jpe?g)$/i', $mediaPath)) {
                    continue;
                }

                $photoRelationships[$relationshipId] = true;
                $photoMediaPaths[$relationshipId] = $mediaPath;
                $anchor->parentNode?->removeChild($anchor);
            }

            if ($photoRelationships === []) {
                continue;
            }

            foreach ($relationshipXpath->query('//p:Relationship') as $relationship) {
                if ($relationship instanceof DOMElement && isset($photoRelationships[$relationship->getAttribute('Id')])) {
                    $removedEntries[$photoMediaPaths[$relationship->getAttribute('Id')]] = true;
                    $relationship->parentNode?->removeChild($relationship);
                }
            }

            $updates[$drawingPath] = $drawing->saveXML();
            $updates[$drawingRelationshipsPath] = $drawingRelationships->saveXML();
        }
    }

    private function relationshipTarget(string $sourcePart, string $target): string
    {
        $segments = str_starts_with($target, '/')
            ? []
            : explode('/', dirname($sourcePart));
        $path = str_starts_with($target, '/') ? ltrim($target, '/') : $target;

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($segments);

                continue;
            }

            $segments[] = $segment;
        }

        return implode('/', $segments);
    }

    /**
     * @param  Collection<int, AuditSidak>  $audits
     * @return list<array{kode: string, nama: string, persentase: float}>
     */
    private function rankedLocationResults(Collection $audits, array $auditConfig, string $jenis): array
    {
        $totals = [];
        foreach ($audits as $audit) {
            $code = $this->locationCode((string) $audit->lokasi->nama);
            if ($code === null) {
                continue;
            }

            $totals[$code] ??= ['total' => 0.0, 'jumlah' => 0];
            $totals[$code]['total'] += $this->calculatedTotal($audit, $auditConfig) / (float) $auditConfig['parameter_maksimum'];
            $totals[$code]['jumlah']++;
        }

        $namaLokasi = match ($jenis) {
            'dipping' => [
                'DIV2' => 'DIPPING 02 DIVISI 2',
                'KJG' => 'DIPPING 10 KIJUNG',
                'LKP' => 'DIPPING 01 LAKOP',
            ],
            'office' => [
                'DIV2' => 'OFFICE DIVISI 2',
                'KJG' => 'OFFICE KIJUNG',
                'LKP' => 'OFFICE LAKOP',
            ],
            'field-support' => [
                'DIV2' => 'FS DIVISI 2',
                'KJG' => 'FS KIJUNG',
                'LKP' => 'FS LAKOP',
            ],
            'workshop' => [
                'DIV2' => 'WORKSHOP DIVISI 2',
                'KJG' => 'WORKSHOP KIJUNG',
                'LKP' => 'WORKSHOP LAKOP',
            ],
            default => [
                'DIV2' => 'MIXER DIV 2',
                'KJG' => 'MIXER KIJUNG',
                'LKP' => 'MIXER LAKOP',
            ],
        };
        $results = [];
        foreach ($totals as $code => $nilai) {
            $results[] = [
                'kode' => $code,
                'nama' => $namaLokasi[$code],
                'persentase' => $nilai['total'] / $nilai['jumlah'],
            ];
        }

        usort($results, fn (array $left, array $right): int => ($right['persentase'] <=> $left['persentase']) ?: strcmp($left['nama'], $right['nama']));

        return $results;
    }

    private function calculatedTotal(AuditSidak $audit, array $auditConfig): float
    {
        $nilai = (array) $audit->nilai;
        $total = 0.0;
        foreach ($auditConfig['kelompok'] as $bagian) {
            $subtotal = 0;
            foreach ($bagian['poin'] as $poin) {
                if ($poin['masuk_rumus'] ?? true) {
                    $subtotal += (int) ($nilai[$poin['kode']] ?? 0);
                }
            }

            $total += $subtotal * (float) $bagian['bobot'];
        }

        return round($total, 2);
    }

    /** @return array<int, string> */
    private function readSharedStrings(\PharData $archive): array
    {
        $xml = $this->readArchiveEntry($archive, 'xl/sharedStrings.xml');
        $document = $this->parseSheet($xml);
        $xpath = $this->xpath($document);
        $strings = [];

        foreach ($xpath->query('//x:si') as $item) {
            $strings[] = $item->textContent;
        }

        return $strings;
    }

    private function readArchiveEntry(\PharData $archive, string $path): string
    {
        if (! isset($archive[$path])) {
            throw new RuntimeException('Bagian workbook tidak ditemukan: '.$path);
        }

        return $archive[$path]->getContent();
    }

    /**
     * @param  array<string, string>  $updates
     */
    private function writeZipArchive(string $sourceFile, string $destinationFile, \PharData $archive, array $updates, array $removedEntries = []): void
    {
        $source = file_get_contents($sourceFile);
        if ($source === false) {
            throw new RuntimeException('Template Excel tidak dapat dibaca.');
        }

        $endOffset = strrpos($source, "PK\x05\x06");
        if ($endOffset === false || strlen($source) < $endOffset + 22) {
            throw new RuntimeException('Struktur arsip Excel tidak valid.');
        }

        $end = unpack('vdisk/vcentralDisk/ventriesOnDisk/ventries/VcentralSize/VcentralOffset/vcommentLength', substr($source, $endOffset + 4, 18));
        if (! is_array($end) || $end['disk'] !== 0 || $end['centralDisk'] !== 0 || $end['entries'] !== $end['entriesOnDisk']) {
            throw new RuntimeException('Format arsip Excel multi-disk tidak didukung.');
        }

        $localRecords = '';
        $centralRecords = '';
        $localOffset = 0;
        $writtenEntries = 0;
        $cursor = $end['centralOffset'];

        for ($index = 0; $index < $end['entries']; $index++) {
            $metadata = unpack('Vsignature/vmadeBy/vneeded/vflags/vmethod/vtime/vdate/Vcrc/VcompressedSize/Vsize/vnameLength/vextraLength/vcommentLength/vdisk/vinternalAttributes/VexternalAttributes/VlocalOffset', substr($source, $cursor, 46));
            if (! is_array($metadata) || $metadata['signature'] !== 0x02014B50) {
                throw new RuntimeException('Indeks isi arsip Excel tidak valid.');
            }

            $nameOffset = $cursor + 46;
            $name = substr($source, $nameOffset, $metadata['nameLength']);
            if (isset($removedEntries[$name])) {
                $cursor += 46 + $metadata['nameLength'] + $metadata['extraLength'] + $metadata['commentLength'];

                continue;
            }

            $entry = $archive[$name];
            $isDirectory = str_ends_with($name, '/') || $entry->isDir();
            $content = $updates[$name] ?? ($isDirectory ? '' : $entry->getContent());
            if (! is_string($content)) {
                throw new RuntimeException('Bagian workbook tidak dapat dibaca: '.$name);
            }

            $method = $isDirectory ? 0 : 8;
            $compressedContent = $isDirectory ? '' : gzdeflate($content, 6);
            if ($compressedContent === false) {
                throw new RuntimeException('Bagian workbook tidak dapat dikompresi: '.$name);
            }

            $size = strlen($content);
            $compressedSize = strlen($compressedContent);
            $crc = (int) hexdec(hash('crc32b', $content));
            $flags = $metadata['flags'] & 0x0800;
            $nameLength = strlen($name);

            $localRecords .= pack(
                'VvvvvvVVVvv',
                0x04034B50,
                $metadata['needed'],
                $flags,
                $method,
                $metadata['time'],
                $metadata['date'],
                $crc,
                $compressedSize,
                $size,
                $nameLength,
                0
            ).$name.$compressedContent;

            $centralRecords .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                $metadata['madeBy'],
                $metadata['needed'],
                $flags,
                $method,
                $metadata['time'],
                $metadata['date'],
                $crc,
                $compressedSize,
                $size,
                $nameLength,
                0,
                0,
                0,
                $metadata['internalAttributes'],
                $metadata['externalAttributes'],
                $localOffset
            ).$name;

            $localOffset = strlen($localRecords);
            $writtenEntries++;
            $cursor += 46 + $metadata['nameLength'] + $metadata['extraLength'] + $metadata['commentLength'];
        }

        if (strlen($localRecords) > 0xFFFFFFFF || strlen($centralRecords) > 0xFFFFFFFF || $writtenEntries > 0xFFFF) {
            throw new RuntimeException('Ukuran template Excel melebihi batas format ZIP standar.');
        }

        $endRecord = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $writtenEntries,
            $writtenEntries,
            strlen($centralRecords),
            strlen($localRecords),
            0
        );

        if (file_put_contents($destinationFile, $localRecords.$centralRecords.$endRecord) === false) {
            throw new RuntimeException('File Excel hasil audit tidak dapat ditulis.');
        }
    }

    private function parseSheet(string $xml): DOMDocument
    {
        $document = new DOMDocument;
        $document->preserveWhiteSpace = false;
        $document->formatOutput = false;
        if (! $document->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('Bagian XML workbook tidak dapat dibaca.');
        }

        return $document;
    }

    private function xpath(DOMDocument $document): DOMXPath
    {
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('x', self::XML_NAMESPACE);

        return $xpath;
    }

    /** @return array<int, DOMElement> */
    private function indexRows(DOMXPath $xpath): array
    {
        $rows = [];
        foreach ($xpath->query('//x:sheetData/x:row') as $row) {
            if ($row instanceof DOMElement) {
                $rows[(int) $row->getAttribute('r')] = $row;
            }
        }

        return $rows;
    }

    /** @param array<int, DOMElement> $rows
     * @return array<int, array<string, DOMElement>>
     */
    private function indexCells(array $rows): array
    {
        $cells = [];
        foreach ($rows as $rowNumber => $row) {
            foreach ($row->getElementsByTagNameNS(self::XML_NAMESPACE, 'c') as $cell) {
                if (! $cell instanceof DOMElement) {
                    continue;
                }

                [$column] = $this->cellReference($cell->getAttribute('r'));
                $cells[$rowNumber][$column] = $cell;
            }
        }

        return $cells;
    }

    /**
     * @param  array<int, array<string, DOMElement>>  $cells
     * @param  array<int, string>  $sharedStrings
     * @return array<int, array<int, array<string, string>>>
     */
    private function periodColumns(array $cells, array $sharedStrings): array
    {
        $monthStarts = [];
        foreach ($cells[4] ?? [] as $column => $cell) {
            $month = $this->monthNumber($this->cellValue($cell, $sharedStrings));
            if ($month !== null) {
                $monthStarts[] = ['column' => $this->columnNumber($column), 'month' => $month];
            }
        }
        usort($monthStarts, fn (array $left, array $right): int => $left['column'] <=> $right['column']);

        $weekStarts = [];
        foreach ($cells[5] ?? [] as $column => $cell) {
            $value = strtolower(trim($this->cellValue($cell, $sharedStrings)));
            if (preg_match('/minggu\s*([12])/', $value, $matches) !== 1) {
                continue;
            }

            $columnNumber = $this->columnNumber($column);
            $month = null;
            foreach ($monthStarts as $monthStart) {
                if ($monthStart['column'] > $columnNumber) {
                    break;
                }
                $month = $monthStart['month'];
            }

            if ($month !== null) {
                $weekStarts[] = ['column' => $columnNumber, 'month' => $month, 'week' => (int) $matches[1]];
            }
        }
        usort($weekStarts, fn (array $left, array $right): int => $left['column'] <=> $right['column']);

        $periodColumns = [];
        foreach ($weekStarts as $index => $weekStart) {
            $nextStart = $weekStarts[$index + 1]['column'] ?? PHP_INT_MAX;
            foreach ($cells[6] ?? [] as $column => $cell) {
                $columnNumber = $this->columnNumber($column);
                if ($columnNumber < $weekStart['column'] || $columnNumber >= $nextStart) {
                    continue;
                }

                $locationCode = strtoupper(trim($this->cellValue($cell, $sharedStrings)));
                $locationCode = match ($locationCode) {
                    'C LKP', 'CENTRAL LAKOP' => 'LKP',
                    'DIV 2' => 'DIV2',
                    default => $locationCode,
                };
                if (in_array($locationCode, ['LKP', 'KJG', 'DIV2', 'BNN'], true)) {
                    $periodColumns[$weekStart['month']][$weekStart['week']][$locationCode] = $column;
                }
            }
        }

        return $periodColumns;
    }

    /** @param array<int, array<string, DOMElement>> $cells
     * @param  array<int, string>  $sharedStrings
     * @return array<string, int>
     */
    private function pointRows(array $cells, array $sharedStrings, string $codeColumn = 'B'): array
    {
        $rows = [];
        foreach ($cells as $rowNumber => $rowCells) {
            if (! isset($rowCells[$codeColumn])) {
                continue;
            }

            $code = trim($this->cellValue($rowCells[$codeColumn], $sharedStrings));
            if (preg_match('/^\d+\.\d+$/', $code) === 1) {
                $rows[$code] = $rowNumber;
            }
        }

        return $rows;
    }

    private function cellValue(DOMElement $cell, array $sharedStrings): string
    {
        $type = $cell->getAttribute('t');
        $value = $cell->getElementsByTagNameNS(self::XML_NAMESPACE, 'v')->item(0)?->textContent ?? '';
        if ($type === 's' && isset($sharedStrings[(int) $value])) {
            return $sharedStrings[(int) $value];
        }
        if ($type === 'inlineStr') {
            return $cell->getElementsByTagNameNS(self::XML_NAMESPACE, 't')->item(0)?->textContent ?? '';
        }

        return $value;
    }

    /** @param array<int, DOMElement> $rows
     * @param  array<int, array<string, DOMElement>>  $cells
     */
    private function cell(DOMDocument $document, array &$rows, array &$cells, int $rowNumber, string $column): DOMElement
    {
        if (isset($cells[$rowNumber][$column])) {
            return $cells[$rowNumber][$column];
        }

        if (! isset($rows[$rowNumber])) {
            $sheetData = $document->getElementsByTagNameNS(self::XML_NAMESPACE, 'sheetData')->item(0);
            if (! $sheetData instanceof DOMElement) {
                throw new RuntimeException('Data sheet workbook tidak ditemukan.');
            }

            $row = $document->createElementNS(self::XML_NAMESPACE, 'row');
            $row->setAttribute('r', (string) $rowNumber);
            $sheetData->appendChild($row);
            $rows[$rowNumber] = $row;
        }

        $cell = $document->createElementNS(self::XML_NAMESPACE, 'c');
        $cell->setAttribute('r', $column.$rowNumber);
        $rows[$rowNumber]->appendChild($cell);
        $cells[$rowNumber][$column] = $cell;

        return $cell;
    }

    private function clearCell(DOMElement $cell): void
    {
        $this->removeCellContent($cell);
        $cell->removeAttribute('t');
    }

    private function setNumericCell(DOMElement $cell, float|int $value): void
    {
        $this->removeCellContent($cell);
        $cell->removeAttribute('t');
        $valueElement = $cell->ownerDocument->createElementNS(self::XML_NAMESPACE, 'v');
        $valueElement->appendChild($cell->ownerDocument->createTextNode((string) $value));
        $cell->appendChild($valueElement);
    }

    private function setFormulaCell(DOMElement $cell, string $formula, float|int $value): void
    {
        $this->removeCellContent($cell);
        $cell->removeAttribute('t');
        $formulaElement = $cell->ownerDocument->createElementNS(self::XML_NAMESPACE, 'f');
        $formulaElement->appendChild($cell->ownerDocument->createTextNode($formula));
        $cell->appendChild($formulaElement);
        $valueElement = $cell->ownerDocument->createElementNS(self::XML_NAMESPACE, 'v');
        $valueElement->appendChild($cell->ownerDocument->createTextNode((string) $value));
        $cell->appendChild($valueElement);
    }

    private function setStringCell(DOMElement $cell, string $value): void
    {
        $this->removeCellContent($cell);
        $cell->setAttribute('t', 'inlineStr');
        $inline = $cell->ownerDocument->createElementNS(self::XML_NAMESPACE, 'is');
        $text = $cell->ownerDocument->createElementNS(self::XML_NAMESPACE, 't');
        $text->appendChild($cell->ownerDocument->createTextNode($value));
        $inline->appendChild($text);
        $cell->appendChild($inline);
    }

    private function removeCellContent(DOMElement $cell): void
    {
        foreach (['f', 'v', 'is'] as $elementName) {
            foreach (iterator_to_array($cell->getElementsByTagNameNS(self::XML_NAMESPACE, $elementName)) as $element) {
                $element->parentNode?->removeChild($element);
            }
        }
    }

    /** @return array{0: string, 1: int} */
    private function cellReference(string $reference): array
    {
        if (preg_match('/^([A-Z]+)(\d+)$/', $reference, $matches) !== 1) {
            return ['', 0];
        }

        return [$matches[1], (int) $matches[2]];
    }

    private function columnNumber(string $column): int
    {
        $number = 0;
        foreach (str_split($column) as $letter) {
            $number = $number * 26 + ord($letter) - 64;
        }

        return $number;
    }

    private function monthNumber(string $label): ?int
    {
        $months = [
            'JANUARI' => 1, 'FEBRUARI' => 2, 'MARET' => 3, 'APRIL' => 4,
            'MEI' => 5, 'JUNI' => 6, 'JULI' => 7, 'AGUSTUS' => 8,
            'SEPTEMBER' => 9, 'OKTOBER' => 10, 'NOVEMBER' => 11, 'DESEMBER' => 12,
        ];

        return $months[strtoupper(trim($label))] ?? null;
    }

    private function locationCode(string $name): ?string
    {
        $normalized = preg_replace('/[^a-z0-9]/', '', strtolower($name));

        return match ($normalized) {
            'lakop' => 'LKP',
            'kijung' => 'KJG',
            'divisi2', 'div2' => 'DIV2',
            default => null,
        };
    }

    private function workbookWithRecalculation(\PharData $archive): string
    {
        $document = $this->parseSheet($this->readArchiveEntry($archive, 'xl/workbook.xml'));
        $xpath = $this->xpath($document);
        $calc = $xpath->query('//x:calcPr')->item(0);
        if (! $calc instanceof DOMElement) {
            $calc = $document->createElementNS(self::XML_NAMESPACE, 'calcPr');
            $document->documentElement?->appendChild($calc);
        }

        $calc->setAttribute('calcMode', 'auto');
        $calc->setAttribute('fullCalcOnLoad', '1');
        $calc->setAttribute('forceFullCalc', '1');

        return $document->saveXML();
    }
}
