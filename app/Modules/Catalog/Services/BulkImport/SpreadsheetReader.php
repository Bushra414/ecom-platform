<?php

namespace App\Modules\Catalog\Services\BulkImport;

use Generator;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class SpreadsheetReader
{
    public const MAX_FILE_SIZE_BYTES = 10 * 1024 * 1024; // 10 MB

    public const MAX_ROWS = 1000;

    /**
     * Header aliases mapping English/Arabic merchant column headers to canonical keys.
     *
     * @var array<string, string>
     */
    private const HEADER_MAP = [
        'product name' => 'name_en',
        'product name (en)' => 'name_en',
        'name' => 'name_en',
        'name_en' => 'name_en',
        'اسم المنتج' => 'name_ar',
        'إسم المنتج' => 'name_ar',
        'اسم المنتج (عربي)' => 'name_ar',
        'إسم المنتج (عربي)' => 'name_ar',
        'اسم المنتج (عربى)' => 'name_ar',
        'name_ar' => 'name_ar',
        'product name (ar)' => 'name_ar',
        'barcode' => 'gtin',
        'gtin' => 'gtin',
        'barcode / gtin' => 'gtin',
        'barcode/gtin' => 'gtin',
        'ean' => 'gtin',
        'upc' => 'gtin',
        'الباركود' => 'gtin',
        'الباركود / gtin' => 'gtin',
        'الباركود/gtin' => 'gtin',
        'باركود' => 'gtin',
        'رقم الباركود' => 'gtin',
        'brand' => 'brand',
        'العلامة التجارية' => 'brand',
        'العلامه التجاريه' => 'brand',
        'الماركة' => 'brand',
        'الماركه' => 'brand',
        'model' => 'model',
        'manufacturer model' => 'model',
        'الموديل' => 'model',
        'رقم الموديل' => 'model',
        'category' => 'category',
        'التصنيف' => 'category',
        'الفئة' => 'category',
        'الفئه' => 'category',
        'description' => 'description',
        'description_en' => 'description_en',
        'description_ar' => 'description_ar',
        'الوصف' => 'description_ar',
        'وصف المنتج' => 'description_ar',
        'price' => 'price',
        'السعر' => 'price',
        'سعر البيع' => 'price',
        'stock' => 'stock_quantity',
        'stock quantity' => 'stock_quantity',
        'quantity' => 'stock_quantity',
        'qty' => 'stock_quantity',
        'الكمية' => 'stock_quantity',
        'الكميه' => 'stock_quantity',
        'المخزون' => 'stock_quantity',
        'الكمية المتوفرة' => 'stock_quantity',
        'sku' => 'seller_sku',
        'merchant sku' => 'seller_sku',
        'seller_sku' => 'seller_sku',
        'كود المنتج' => 'seller_sku',
        'كود المنتج (sku)' => 'seller_sku',
        'كود التاجر' => 'seller_sku',
        'image url' => 'image_url',
        'image_url' => 'image_url',
        'image' => 'image_url',
        'رابط الصورة' => 'image_url',
        'رابط الصوره' => 'image_url',
        'condition' => 'condition',
        'الحالة' => 'condition',
        'الحاله' => 'condition',
        'specifications' => 'specifications',
        'specs' => 'specifications',
        'المواصفات' => 'specifications',
    ];

    /**
     * Stream mapped rows from a .csv or .xlsx file without loading everything into memory.
     * Treats all spreadsheet input as untrusted data (never evaluates formulas or macros).
     *
     * @return Generator<int, array{row_number: int, data: array<string, mixed>}>
     */
    public function readRows(string $filePath, string $format): Generator
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw new RuntimeException('Uploaded file could not be read.');
        }

        if (filesize($filePath) === 0) {
            throw new RuntimeException('The uploaded file is empty.');
        }

        $format = strtolower($format);
        $rawRows = $format === 'xlsx'
            ? $this->readXlsxRows($filePath)
            : $this->readCsvRows($filePath);

        $headers = null;
        $dataRowCount = 0;

        foreach ($rawRows as $index => $cells) {
            $nonEmpty = array_filter($cells, fn ($v): bool => trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            if ($headers === null) {
                $headers = $this->normalizeHeaders($cells);

                continue;
            }

            $mapped = $this->mapRowToHeaders($headers, $cells);

            // Ignore pre-filled template rows where only Category is populated
            $meaningful = array_filter(
                $mapped,
                fn (mixed $v, string $k): bool => $k !== 'category' && $k !== 'specifications' && trim((string) $v) !== '',
                ARRAY_FILTER_USE_BOTH
            );
            if (empty($meaningful) && empty($mapped['specifications'])) {
                continue;
            }

            $dataRowCount++;
            if ($dataRowCount > self::MAX_ROWS) {
                throw new RuntimeException('File exceeds the maximum limit of '.self::MAX_ROWS.' rows.');
            }

            yield [
                'row_number' => $index + 1,
                'data' => $mapped,
            ];
        }

        if ($headers === null || $dataRowCount === 0) {
            throw new RuntimeException('The uploaded file contains no product rows.');
        }
    }

    /**
     * Verify actual file content matches the expected extension.
     */
    public function verifyFileContent(string $filePath, string $extension): bool
    {
        $ext = strtolower($extension);
        $handle = @fopen($filePath, 'rb');
        if (! $handle) {
            return false;
        }
        $magic = fread($handle, 4) ?: '';
        fclose($handle);

        if ($ext === 'xlsx') {
            if ($magic !== "PK\x03\x04") {
                return false;
            }
            $zip = new ZipArchive;
            if ($zip->open($filePath) !== true) {
                return false;
            }
            $hasSheet = $zip->locateName('xl/worksheets/sheet1.xml') !== false
                || $zip->locateName('xl/workbook.xml') !== false;
            $hasMacro = $zip->locateName('xl/vbaProject.bin') !== false;
            $zip->close();

            return $hasSheet && ! $hasMacro;
        }

        if ($ext === 'csv') {
            // Reject ZIP/EXE/PDF binary signatures masquerading as CSV
            if (str_starts_with($magic, "PK\x03\x04") || str_starts_with($magic, '%PDF') || str_starts_with($magic, "\x7FELF") || str_starts_with($magic, 'MZ')) {
                return false;
            }

            return true;
        }

        return false;
    }

    /**
     * Neutralize spreadsheet formula injection when exporting CSV cells.
     */
    public static function sanitizeForCsvExport(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * @return Generator<int, array<int, string>>
     */
    private function readCsvRows(string $filePath): Generator
    {
        $handle = fopen($filePath, 'rb');
        if (! $handle) {
            throw new RuntimeException('Unable to open CSV file.');
        }

        try {
            // Strip UTF-8 BOM if present
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            $rowIndex = 0;
            while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                $yieldRow = array_map(fn ($cell): string => trim((string) ($cell ?? '')), $row);
                yield $rowIndex => $yieldRow;
                $rowIndex++;
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * Read first worksheet of an .xlsx file using ZipArchive + SimpleXML.
     * Only reads stored cell values (<v> or inlineStr <t>); never evaluates formulas (<f>).
     *
     * @return Generator<int, array<int, string>>
     */
    private function readXlsxRows(string $filePath): Generator
    {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Unable to open Excel (.xlsx) file.');
        }

        try {
            $sharedStrings = $this->parseSharedStrings($zip);
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');

            if ($sheetXml === false) {
                throw new RuntimeException('Excel file does not contain a readable first worksheet.');
            }

            // Guard against XXE entity expansion
            $xml = @simplexml_load_string($sheetXml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            if ($xml === false) {
                throw new RuntimeException('Invalid XML inside Excel worksheet.');
            }

            $sheetData = $xml->sheetData;
            if (! $sheetData) {
                $ns = $xml->getDocNamespaces(true);
                foreach ($ns as $uri) {
                    $candidate = $xml->children($uri)->sheetData ?? null;
                    if ($candidate) {
                        $sheetData = $candidate;
                        break;
                    }
                }
            }

            // Fallback: strip default namespace if Excel XML omits prefix on nested nodes
            if (! $sheetData || count($sheetData->row) === 0) {
                $stripped = preg_replace('/\s+xmlns="[^"]*"/i', '', $sheetXml) ?? $sheetXml;
                $xml = @simplexml_load_string($stripped, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
                $sheetData = $xml ? $xml->sheetData : null;
            }

            if (! $sheetData) {
                return;
            }

            $rowIndex = 0;
            foreach ($sheetData->row as $row) {
                $cells = [];
                foreach ($row->c as $cell) {
                    $ref = (string) $cell['r'];
                    $colIndex = $this->columnLettersToIndex($ref);
                    $type = (string) $cell['t'];
                    $value = '';

                    if ($type === 's') {
                        $strIdx = (int) ($cell->v ?? -1);
                        $value = $sharedStrings[$strIdx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = (string) ($cell->is->t ?? '');
                    } elseif ($type === 'b') {
                        $value = ((string) ($cell->v ?? '0')) === '1' ? 'true' : 'false';
                    } else {
                        // Never read <f> formula nodes; only read literal cached value <v>
                        $value = (string) ($cell->v ?? '');
                    }

                    $cells[$colIndex] = trim($value);
                }

                if (! empty($cells)) {
                    $maxCol = max(array_keys($cells));
                    $dense = [];
                    for ($i = 0; $i <= $maxCol; $i++) {
                        $dense[$i] = $cells[$i] ?? '';
                    }
                    yield $rowIndex => $dense;
                }
                $rowIndex++;
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array<int, string>
     */
    private function parseSharedStrings(ZipArchive $zip): array
    {
        $stringsXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($stringsXml === false) {
            return [];
        }

        $stripped = preg_replace('/\s+xmlns="[^"]*"/i', '', $stringsXml) ?? $stringsXml;
        $xml = @simplexml_load_string($stripped, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        if ($xml === false) {
            return [];
        }

        $result = [];
        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $result[] = (string) $si->t;
            } elseif (isset($si->r)) {
                $text = '';
                foreach ($si->r as $run) {
                    $text .= (string) ($run->t ?? '');
                }
                $result[] = $text;
            } else {
                $result[] = '';
            }
        }

        return $result;
    }

    private function columnLettersToIndex(string $cellRef): int
    {
        $letters = preg_replace('/[^A-Z]/i', '', $cellRef) ?? 'A';
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);

        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    /**
     * @param  array<int, string>  $rawHeaders
     * @return array<int, string>
     */
    private function normalizeHeaders(array $rawHeaders): array
    {
        $normalized = [];
        foreach ($rawHeaders as $idx => $header) {
            $clean = mb_strtolower(trim($header), 'UTF-8');
            $clean = preg_replace('/\s*\*\s*$/u', '', $clean) ?? $clean;

            if (isset(self::HEADER_MAP[$clean])) {
                $normalized[$idx] = self::HEADER_MAP[$clean];
            } elseif (str_starts_with($clean, 'spec:')) {
                $normalized[$idx] = 'spec:'.trim(substr($clean, 5));
            } else {
                $normalized[$idx] = 'extra:'.$clean;
            }
        }

        return $normalized;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, string>  $cells
     * @return array<string, mixed>
     */
    private function mapRowToHeaders(array $headers, array $cells): array
    {
        $row = [
            'specifications' => [],
        ];

        foreach ($headers as $idx => $key) {
            $value = trim((string) ($cells[$idx] ?? ''));
            if ($key === '' || $value === '') {
                continue;
            }

            if (str_starts_with($key, 'spec:')) {
                $specKey = substr($key, 5);
                if ($specKey !== '') {
                    $row['specifications'][$specKey] = $value;
                }
            } elseif ($key === 'specifications') {
                // Parse inline key:value pairs separated by ; or |
                $pairs = preg_split('/[;|]+/u', $value) ?: [];
                foreach ($pairs as $pair) {
                    if (str_contains($pair, ':')) {
                        [$k, $v] = explode(':', $pair, 2);
                        $k = trim($k);
                        $v = trim($v);
                        if ($k !== '' && $v !== '') {
                            $row['specifications'][$k] = $v;
                        }
                    }
                }
            } elseif ($key === 'description') {
                $row['description_en'] = $value;
            } elseif (str_starts_with($key, 'extra:')) {
                $extraKey = substr($key, 6);
                if ($extraKey !== '') {
                    $row['specifications'][$extraKey] = $value;
                }
            } else {
                $row[$key] = $value;
            }
        }

        return $row;
    }
}
