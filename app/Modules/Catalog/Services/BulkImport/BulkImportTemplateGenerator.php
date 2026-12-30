<?php

namespace App\Modules\Catalog\Services\BulkImport;

use App\Modules\Catalog\Models\Category;
use RuntimeException;
use ZipArchive;

class BulkImportTemplateGenerator
{
    /**
     * Build headers and sample rows for the downloadable merchant template.
     *
     * @return array{headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    public function buildData(?Category $category = null, string $locale = 'en'): array
    {
        $isAr = $locale === 'ar';

        $headers = $isAr
            ? [
                'اسم المنتج (عربي) *',
                'Product Name (EN)',
                'الباركود / GTIN',
                'العلامة التجارية',
                'الموديل',
                'التصنيف *',
                'الوصف',
                'السعر *',
                'الكمية *',
                'كود المنتج (SKU)',
                'الحالة',
                'رابط الصورة',
            ]
            : [
                'Product Name (EN) *',
                'Product Name (AR)',
                'Barcode / GTIN',
                'Brand',
                'Manufacturer Model',
                'Category *',
                'Description',
                'Price *',
                'Stock Quantity *',
                'Merchant SKU',
                'Condition',
                'Image URL',
            ];

        $categoryLabel = $category
            ? ($isAr ? $category->name_ar : $category->name_en)
            : ($isAr ? 'الهواتف الذكية' : 'Smartphones');

        $specHeaders = [];
        $specSamples = [];

        if ($category) {
            foreach ($category->effectiveAttributes()->take(6) as $attr) {
                $specHeaders[] = 'spec:'.$attr->code;
                $specSamples[] = $attr->unit ? 'example '.$attr->unit : 'example';
            }
        } else {
            $headers[] = $isAr ? 'المواصفات' : 'Specifications';
        }

        $headers = array_merge($headers, $specHeaders);

        $sample1 = $isAr
            ? [
                'سامسونج جالاكسي S24 ألترا',
                'Samsung Galaxy S24 Ultra',
                '8806095309613',
                'Samsung',
                'SM-S928B',
                $categoryLabel,
                'هاتف ذكي بشاشة 6.8 بوصة',
                '54999',
                '10',
                'MY-S24U-256',
                'new',
                '',
            ]
            : [
                'Samsung Galaxy S24 Ultra',
                'سامسونج جالاكسي S24 ألترا',
                '8806095309613',
                'Samsung',
                'SM-S928B',
                $categoryLabel,
                'Smartphone 6.8 inch display',
                '54999',
                '10',
                'MY-S24U-256',
                'new',
                '',
            ];

        if ($category) {
            $sample1 = array_merge($sample1, $specSamples);
        } else {
            $sample1[] = 'storage:256GB; ram:12GB';
        }

        return [
            'headers' => $headers,
            'rows' => [$sample1],
        ];
    }

    /**
     * Generate a UTF-8 BOM CSV template string.
     */
    public function generateCsv(?Category $category = null, string $locale = 'en'): string
    {
        $data = $this->buildData($category, $locale);
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $data['headers']);
        foreach ($data['rows'] as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $content = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $content;
    }

    /**
     * Generate a valid minimal .xlsx workbook using ZipArchive + inline strings (zero dependencies).
     */
    public function generateXlsxPath(?Category $category = null, string $locale = 'en'): string
    {
        $data = $this->buildData($category, $locale);
        $allRows = array_merge([$data['headers']], $data['rows']);

        $tmpPath = tempnam(sys_get_temp_dir(), 'shaabyati_tpl_');
        if ($tmpPath === false) {
            throw new RuntimeException('Unable to create temporary template file.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tmpPath, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            throw new RuntimeException('Unable to create Excel template archive.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Products" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>');

        // Style 0 = unlocked editable cells (default for entire sheet)
        // Style 1 = locked cells with subtle gray fill (used for header row & Category column)
        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF334155"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyProtection="1"><protection locked="0"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyProtection="1"><protection locked="1"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';
        $zip->addFromString('xl/styles.xml', $stylesXml);

        // Lock header row (row 1) and Category column (column index 5 -> F)
        $lockedColumnIndices = [5];

        $sheetViewAttr = $locale === 'ar' ? ' rightToLeft="1"' : '';

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"'.$sheetViewAttr.'/></sheetViews>'
            .'<cols>'
            .'<col min="6" max="6" width="22" style="1" customWidth="1"/>'
            .'</cols>'
            .'<sheetData>';

        foreach ($allRows as $rIdx => $row) {
            $excelRow = $rIdx + 1;
            $sheetXml .= '<row r="'.$excelRow.'">';
            foreach ($row as $cIdx => $cellValue) {
                $col = $this->indexToColumnLetters($cIdx);
                $escaped = htmlspecialchars($cellValue, ENT_XML1 | ENT_COMPAT, 'UTF-8');
                $styleAttr = ($rIdx === 0 || in_array($cIdx, $lockedColumnIndices, true)) ? ' s="1"' : ' s="0"';
                $sheetXml .= '<c r="'.$col.$excelRow.'"'.$styleAttr.' t="inlineStr"><is><t>'.$escaped.'</t></is></c>';
            }
            $sheetXml .= '</row>';
        }

        // Pre-fill locked Category column for rows 3..101 so merchants only add products for this store's category
        if ($category) {
            $categoryValue = htmlspecialchars($locale === 'ar' ? $category->name_ar : $category->name_en, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $startRow = count($allRows) + 1;
            for ($excelRow = $startRow; $excelRow <= 101; $excelRow++) {
                $sheetXml .= '<row r="'.$excelRow.'"><c r="F'.$excelRow.'" s="1" t="inlineStr"><is><t>'.$categoryValue.'</t></is></c></row>';
            }
        }

        $sheetXml .= '</sheetData>'
            .'<sheetProtection sheet="1" objects="1" scenarios="1" selectLockedCells="0" selectUnlockedCells="0" formatColumns="0" formatRows="0"/>'
            .'</worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        return $tmpPath;
    }

    private function indexToColumnLetters(int $index): string
    {
        $letters = '';
        $n = $index + 1;
        while ($n > 0) {
            $mod = ($n - 1) % 26;
            $letters = chr(65 + $mod).$letters;
            $n = intdiv($n - 1, 26);
        }

        return $letters;
    }
}
