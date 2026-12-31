<?php
namespace App\Helpers;

/**
 * Minimal dependency-free XLSX writer (OOXML inside ZIP).
 * Uses inline strings and a small custom ZIP writer so it also works when
 * PHP's ZipArchive extension is not enabled in WAMP.
 */
final class XlsxExporter
{
    public static function send(string $filename, string $sheetName, array $headers, array $rows): never
    {
        $bytes = self::build($sheetName, $headers, $rows);
        if (headers_sent()) {
            throw new \RuntimeException('Impossible de préparer le fichier Excel.');
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
        header('Content-Length: ' . strlen($bytes));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $bytes;
        exit;
    }

    public static function build(string $sheetName, array $headers, array $rows): string
    {
        $sheetName = self::safeSheetName($sheetName);
        $allRows = array_merge([$headers], $rows);
        $sheetRows = [];
        foreach ($allRows as $rowIndex => $row) {
            $cells = [];
            foreach (array_values($row) as $columnIndex => $value) {
                $ref = self::columnName($columnIndex + 1) . ($rowIndex + 1);
                $style = $rowIndex === 0 ? ' s="1"' : '';
                if ($value === null || $value === '') {
                    $cells[] = '<c r="' . $ref . '"' . $style . '/>';
                } elseif (is_int($value) || is_float($value)) {
                    $cells[] = '<c r="' . $ref . '"' . $style . '><v>' . self::xml((string)$value) . '</v></c>';
                } elseif (is_numeric($value) && !is_string($value)) {
                    $cells[] = '<c r="' . $ref . '"' . $style . '><v>' . self::xml((string)$value) . '</v></c>';
                } else {
                    $text = self::xml((string)$value);
                    $cells[] = '<c r="' . $ref . '" t="inlineStr"' . $style . '><is><t xml:space="preserve">' . $text . '</t></is></c>';
                }
            }
            $sheetRows[] = '<row r="' . ($rowIndex + 1) . '">' . implode('', $cells) . '</row>';
        }

        $lastCol = self::columnName(max(1, count($headers)));
        $lastRow = max(1, count($allRows));
        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<dimension ref="A1:' . $lastCol . $lastRow . '"/>'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/><sheetData>' . implode('', $sheetRows) . '</sheetData>'
            . '<autoFilter ref="A1:' . $lastCol . $lastRow . '"/>'
            . '<pageMargins left="0.25" right="0.25" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
            . '</worksheet>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::xml($sheetName) . '" sheetId="1" r:id="rId1"/></sheets></workbook>';

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => $workbook,
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',
            'xl/worksheets/sheet1.xml' => $sheetXml,
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts>'
                . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF0B3954"/><bgColor indexed="64"/></patternFill></fill></fills>'
                . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
                . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
                . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
        ];
        return self::zip($files);
    }

    private static function zip(array $files): string
    {
        if (!function_exists('gzdeflate')) {
            throw new \RuntimeException('Le module de compression PHP (zlib) est requis pour créer un fichier Excel.');
        }
        $local = '';
        $central = '';
        $offset = 0;
        $now = getdate();
        $dosTime = (($now['hours'] & 31) << 11) | (($now['minutes'] & 63) << 5) | ((int)($now['seconds'] / 2) & 31);
        $dosDate = ((max(1980, $now['year']) - 1980) << 9) | (($now['mon'] & 15) << 5) | ($now['mday'] & 31);

        foreach ($files as $name => $content) {
            $name = str_replace('\\', '/', $name);
            $compressed = gzdeflate($content, 6);
            $crc = crc32($content);
            $nameLen = strlen($name);
            $compressedLen = strlen($compressed);
            $contentLen = strlen($content);

            $localHeader = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 8, $dosTime, $dosDate, $crc, $compressedLen, $contentLen, $nameLen, 0);
            $local .= $localHeader . $name . $compressed;

            $centralHeader = pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 8, $dosTime, $dosDate, $crc, $compressedLen, $contentLen, $nameLen, 0, 0, 0, 0, 0, $offset);
            $central .= $centralHeader . $name;
            $offset += strlen($localHeader) + $nameLen + $compressedLen;
        }
        $centralOffset = strlen($local);
        $centralSize = strlen($central);
        $count = count($files);
        $end = pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, $centralSize, $centralOffset, 0);
        return $local . $central . $end;
    }

    private static function safeSheetName(string $name): string
    {
        $name = preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', $name) ?: 'Données';
        return substr($name, 0, 31);
    }

    private static function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $name = chr(65 + $remainder) . $name;
            $number = intdiv($number - 1, 26);
        }
        return $name;
    }

    private static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
