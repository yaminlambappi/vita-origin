<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use ZipArchive;

class SpreadsheetExporter
{
    public static function sanitizeCell(mixed $value): string
    {
        $str = (string) ($value ?? '');

        return preg_match('/^[=+\-@]/', $str) ? "'" . $str : $str;
    }

    public static function downloadCsv(string $title, array $headers, array $rows): Response
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, array_map([self::class, 'sanitizeCell'], $headers));
        foreach ($rows as $row) {
            fputcsv($handle, array_map([self::class, 'sanitizeCell'], $row));
        }
        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . Str::slug($title) . '.csv"',
        ]);
    }

    public static function downloadXlsx(string $title, array $headers, array $rows, array $summary = []): Response
    {
        $tmpFile = sys_get_temp_dir() . '/vita_xlsx_' . Str::uuid() . '.xlsx';
        $zip = new ZipArchive;
        $zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $sheetName = Str::limit(preg_replace('/[\\\\\\/?*\\[\\]:]/', '', $title) ?: 'Report', 28, '');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::xmlEscape($sheetName) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="1"><fill><patternFill patternType="none"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            . '</styleSheet>');

        $zip->addFromString('xl/worksheets/sheet1.xml', self::buildSheetXml($title, $headers, $rows, $summary));
        $zip->close();

        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . Str::slug($title) . '.xlsx"',
        ]);
    }

    public static function downloadPdf(string $title, array $headers, array $rows, array $summary = []): Response
    {
        $html = '<html><head><meta charset="utf-8"><style>'
            . 'body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#111827;}'
            . 'h2{margin:0 0 8px 0;font-size:16px;color:#0f172a;}'
            . '.meta{margin-bottom:12px;font-size:10px;color:#4b5563;}'
            . '.summary{margin-bottom:12px;padding:8px;background:#f3f4f6;border-radius:4px;}'
            . 'table{width:100%;border-collapse:collapse;}'
            . 'th{background:#0f172a;color:#ffffff;text-align:left;padding:6px;font-size:10px;}'
            . 'td{border-bottom:1px solid #e5e7eb;padding:5px 6px;font-size:10px;}'
            . '</style></head><body>';
        $html .= '<h2>' . e($title) . '</h2>';
        $html .= '<div class="meta">Vita-Origin ERP · Generated ' . e(now()->format('Y-m-d H:i')) . ' (BDT)</div>';
        if (! empty($summary)) {
            $html .= '<div class="summary">';
            foreach ($summary as $k => $v) {
                $html .= '<strong>' . e((string) $k) . ':</strong> ' . e((string) $v) . ' &nbsp;&nbsp; ';
            }
            $html .= '</div>';
        }
        $html .= '<table><thead><tr>';
        foreach ($headers as $h) {
            $html .= '<th>' . e((string) $h) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($row as $cell) {
                $html .= '<td>' . e((string) $cell) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></body></html>';

        return Pdf::loadHTML($html)->download(Str::slug($title) . '.pdf');
    }

    private static function buildSheetXml(string $title, array $headers, array $rows, array $summary): string
    {
        $allRows = [];
        $allRows[] = ['row' => [$title . ' — Generated ' . now()->format('Y-m-d H:i')], 'bold' => true];
        if (! empty($summary)) {
            $sumLine = [];
            foreach ($summary as $k => $v) {
                $sumLine[] = $k . ': ' . $v;
            }
            $allRows[] = ['row' => $sumLine, 'bold' => false];
        }
        $allRows[] = ['row' => $headers, 'bold' => true];
        foreach ($rows as $r) {
            $allRows[] = ['row' => array_values($r), 'bold' => false];
        }

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($allRows as $rIdx => $entry) {
            $rowNum = $rIdx + 1;
            $styleAttr = $entry['bold'] ? ' s="1"' : '';
            $sheetXml .= '<row r="' . $rowNum . '">';
            foreach ($entry['row'] as $cIdx => $cellVal) {
                $colRef = self::colName($cIdx) . $rowNum;
                $safeVal = self::sanitizeCell($cellVal);
                $sheetXml .= '<c r="' . $colRef . '" t="inlineStr"' . $styleAttr . '><is><t>'
                    . self::xmlEscape($safeVal)
                    . '</t></is></c>';
            }
            $sheetXml .= '</row>';
        }

        return $sheetXml . '</sheetData></worksheet>';
    }

    private static function colName(int $index): string
    {
        $name = '';
        $n = $index;
        while ($n >= 0) {
            $name = chr(65 + ($n % 26)) . $name;
            $n = intdiv($n, 26) - 1;
        }

        return $name;
    }

    private static function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
