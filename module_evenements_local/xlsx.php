<?php
// Fichier Excel (.xlsx) minimal, sans extension PHP supplémentaire (ZIP non compressé)
function xlsx(array $rows, array $largeurs): string
{
    $cols = '';
    foreach ($largeurs as $i => $l) $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $l . '" customWidth="1"/>';
    $data = '';
    foreach ($rows as $n => $row) {
        $data .= '<row r="' . ($n + 1) . '">';
        foreach (array_values($row) as $i => $v) {
            $ref = chr(65 + $i) . ($n + 1);
            $data .= is_int($v) ? "<c r=\"$ref\"><v>$v</v></c>"
                : "<c r=\"$ref\" t=\"inlineStr\"><is><t>" . htmlspecialchars((string)$v, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</t></is></c>';
        }
        $data .= '</row>';
    }
    $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $main = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
    $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $pkg = 'xmlns="http://schemas.openxmlformats.org/package/2006/relationships"';
    $ct = 'application/vnd.openxmlformats-officedocument.spreadsheetml';
    $files = [
        '[Content_Types].xml' => $x . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="' . $ct . '.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="' . $ct . '.worksheet+xml"/></Types>',
        '_rels/.rels' => "$x<Relationships $pkg><Relationship Id=\"rId1\" Type=\"$rel/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>",
        'xl/workbook.xml' => "$x<workbook $main xmlns:r=\"$rel\"><sheets><sheet name=\"Participants\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>",
        'xl/_rels/workbook.xml.rels' => "$x<Relationships $pkg><Relationship Id=\"rId1\" Type=\"$rel/worksheet\" Target=\"worksheets/sheet1.xml\"/></Relationships>",
        'xl/worksheets/sheet1.xml' => "$x<worksheet $main><cols>$cols</cols><sheetData>$data</sheetData></worksheet>",
    ];
    $zip = $dir = '';
    foreach ($files as $nom => $c) {
        // version, drapeaux, méthode (0 = stocké), heure, date, CRC, tailles, longueur du nom, extra
        $h = pack('vvvvvVVVvv', 20, 0, 0, 0, 33, crc32($c), strlen($c), strlen($c), strlen($nom), 0);
        $dir .= "PK\x01\x02" . pack('v', 20) . $h . pack('vvvVV', 0, 0, 0, 0, strlen($zip)) . $nom;
        $zip .= "PK\x03\x04" . $h . $nom . $c;
    }
    return $zip . $dir . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($files), count($files), strlen($dir), strlen($zip), 0);
}
