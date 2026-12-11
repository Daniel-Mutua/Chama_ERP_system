<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use SimpleXMLElement;

final class HistoricalLedgerWorkbookParser
{
    private const SPREADSHEET_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const PACKAGE_REL_NS = 'http://schemas.openxmlformats.org/package/2006/relationships';

    public function parse(string $filePath): array
    {
        if (!is_file($filePath)) {
            throw new RuntimeException('Workbook not found: ' . $filePath);
        }

        $sharedStrings = $this->readSharedStrings($filePath);
        $workbook = $this->loadXml($filePath, 'xl/workbook.xml');
        $workbookRels = $this->loadXml($filePath, 'xl/_rels/workbook.xml.rels');
        $sheetInfo = $this->resolveFirstSheet($workbook, $workbookRels);
        $rows = $this->readSheetRows($filePath, $sheetInfo['path'], $sharedStrings);

        if (count($rows) < 3) {
            throw new RuntimeException('Workbook does not contain the expected member block structure.');
        }

        $headerRow = $rows[1] ?? [];
        $blocks = [];

        for ($start = 0; $start < count($rows[0] ?? []); $start += 5) {
            $name = trim((string) ($headerRow[$start + 1] ?? ''));

            if ($name === '') {
                continue;
            }

            $columnHeaders = array_map(
                static fn (mixed $value): string => strtoupper(trim((string) $value)),
                array_slice($rows[2] ?? [], $start, 4)
            );

            if ($columnHeaders !== ['DATE', 'PAID IN', 'PAID OUT', 'INTEREST']) {
                continue;
            }

            $entries = [];

            foreach (array_slice($rows, 3) as $rowIndex => $row) {
                $segment = array_slice($row, $start, 4);
                $segment = array_pad($segment, 4, '');

                if ($this->isEmptySegment($segment)) {
                    continue;
                }

                $dateRaw = trim((string) $segment[0]);
                $date = $dateRaw !== '' ? $this->excelSerialDateToYmd($dateRaw) : null;
                $paidIn = $this->normalizeAmount($segment[1] ?? null);
                $paidOut = $this->normalizeAmount($segment[2] ?? null);
                $interest = $this->normalizeAmount($segment[3] ?? null);

                $entries[] = [
                    'row_index' => $rowIndex + 4,
                    'date_raw' => $dateRaw,
                    'date' => $date,
                    'paid_in' => $paidIn,
                    'paid_out' => $paidOut,
                    'interest' => $interest,
                ];
            }

            $blocks[] = [
                'name' => $name,
                'entries' => $entries,
            ];
        }

        return [
            'file' => $filePath,
            'sheet_name' => $sheetInfo['name'],
            'blocks' => $blocks,
            'sha256' => hash_file('sha256', $filePath),
        ];
    }

    private function readSharedStrings(string $filePath): array
    {
        if (!$this->entryExists($filePath, 'xl/sharedStrings.xml')) {
            return [];
        }

        $xml = $this->loadXml($filePath, 'xl/sharedStrings.xml');
        $xml->registerXPathNamespace('a', self::SPREADSHEET_NS);
        $shared = [];

        foreach ($xml->xpath('//a:si') ?: [] as $item) {
            $item->registerXPathNamespace('a', self::SPREADSHEET_NS);
            $parts = [];

            foreach ($item->xpath('.//a:t') ?: [] as $textNode) {
                $parts[] = (string) $textNode;
            }

            $shared[] = implode('', $parts);
        }

        return $shared;
    }

    private function resolveFirstSheet(SimpleXMLElement $workbook, SimpleXMLElement $rels): array
    {
        $workbook->registerXPathNamespace('a', self::SPREADSHEET_NS);
        $workbook->registerXPathNamespace('r', self::REL_NS);
        $rels->registerXPathNamespace('rel', self::PACKAGE_REL_NS);

        $sheet = ($workbook->xpath('//a:sheets/a:sheet') ?: [])[0] ?? null;

        if ($sheet === null) {
            throw new RuntimeException('No worksheets were found in the workbook.');
        }

        $relationshipId = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')->id;
        $relationship = null;

        foreach ($rels->xpath('//rel:Relationship') ?: [] as $candidate) {
            if ((string) $candidate['Id'] === $relationshipId) {
                $relationship = $candidate;
                break;
            }
        }

        if ($relationship === null) {
            throw new RuntimeException('Unable to resolve the worksheet relationship for the workbook.');
        }

        $target = (string) $relationship['Target'];
        $path = str_starts_with($target, 'xl/') ? $target : 'xl/' . ltrim($target, '/');

        return [
            'name' => (string) $sheet['name'],
            'path' => $path,
        ];
    }

    private function readSheetRows(string $filePath, string $sheetPath, array $sharedStrings): array
    {
        $xml = $this->loadXml($filePath, $sheetPath);
        $xml->registerXPathNamespace('a', self::SPREADSHEET_NS);
        $rows = [];

        foreach ($xml->xpath('//a:sheetData/a:row') ?: [] as $row) {
            $row->registerXPathNamespace('a', self::SPREADSHEET_NS);
            $values = [];

            foreach ($row->xpath('./a:c') ?: [] as $cell) {
                $reference = (string) $cell['r'];
                $column = preg_replace('/[^A-Z]/', '', $reference);
                $index = $column !== '' ? $this->columnToIndex($column) : count($values);

                while (count($values) < $index) {
                    $values[] = '';
                }

                $values[] = $this->resolveCellValue($cell, $sharedStrings);
            }

            $rows[] = $values;
        }

        return $rows;
    }

    private function resolveCellValue(SimpleXMLElement $cell, array $sharedStrings): string
    {
        $cell->registerXPathNamespace('a', self::SPREADSHEET_NS);
        $type = (string) $cell['t'];

        if ($type === 's') {
            $index = (int) ($cell->v ?? 0);

            return $sharedStrings[$index] ?? '';
        }

        if ($type === 'inlineStr') {
            $parts = [];

            foreach ($cell->xpath('.//a:t') ?: [] as $textNode) {
                $parts[] = (string) $textNode;
            }

            return implode('', $parts);
        }

        return isset($cell->v) ? trim((string) $cell->v) : '';
    }

    private function columnToIndex(string $column): int
    {
        $index = 0;

        foreach (str_split($column) as $character) {
            $index = ($index * 26) + (ord($character) - 64);
        }

        return $index - 1;
    }

    private function isEmptySegment(array $segment): bool
    {
        foreach ($segment as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function excelSerialDateToYmd(string $serial): string
    {
        $days = (float) $serial;
        $base = new \DateTimeImmutable('1899-12-30');

        return $base->modify('+' . (string) $days . ' days')->format('Y-m-d');
    }

    private function normalizeAmount(mixed $value): ?float
    {
        $text = trim((string) $value);

        if ($text === '') {
            return null;
        }

        return (float) $text;
    }

    private function loadXml(string $filePath, string $entry): SimpleXMLElement
    {
        $content = @file_get_contents('phar://' . $filePath . '/' . $entry);

        if ($content === false) {
            throw new RuntimeException('Unable to read workbook entry: ' . $entry);
        }

        $xml = simplexml_load_string($content);

        if (!$xml instanceof SimpleXMLElement) {
            throw new RuntimeException('Unable to parse workbook XML entry: ' . $entry);
        }

        return $xml;
    }

    private function entryExists(string $filePath, string $entry): bool
    {
        return @file_exists('phar://' . $filePath . '/' . $entry);
    }
}
