<?php
namespace App\Controllers;

class ExcelExport
{
    private function xml($value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $value);
        $value = str_replace(["\xEF\xBF\xBE", "\xEF\xBF\xBF"], '', $value);
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function texte($cellule, $valeur, $style): string
    {
        return '<c r="' . $cellule . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">'
            . $this->xml($valeur) . '</t></is></c>';
    }

    private function nombre($cellule, $valeur, $style): string
    {
        return '<c r="' . $cellule . '" s="' . $style . '" t="n"><v>' . $valeur . '</v></c>';
    }

    private function dateExcel($valeur)
    {
        $valeur = (string) $valeur;
        $format = strlen($valeur) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s';
        $date = \DateTime::createFromFormat('!' . $format, $valeur, new \DateTimeZone('UTC'));
        if (!$date || $date->format($format) !== $valeur) {
            return null;
        }
        return $date->getTimestamp() / 86400 + 25569;
    }

    private function feuille($utilisateurs, $titre): string
    {
        $colonnes = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
        $largeurs = [9, 24, 24, 38, 23, 20, 25];
        $entetes = ['ID', 'Nom', 'Prénom', 'Email', 'Téléphone', 'Statut', 'Date d’inscription'];
        $derniere = count($utilisateurs) + 3;
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $xml .= '<dimension ref="A1:G' . $derniere . '"/>';
        $xml .= '<sheetViews><sheetView workbookViewId="0" showGridLines="0">';
        $xml .= '<pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/>';
        $xml .= '<selection pane="bottomLeft" activeCell="A4" sqref="A4"/></sheetView></sheetViews>';
        $xml .= '<sheetFormatPr defaultRowHeight="22"/><cols>';
        foreach ($largeurs as $i => $largeur) {
            $numero = $i + 1;
            $xml .= '<col min="' . $numero . '" max="' . $numero . '" width="' . $largeur . '" customWidth="1"/>';
        }
        $xml .= '</cols><sheetData><row r="1" ht="34" customHeight="1">';
        foreach ($colonnes as $colonne) {
            $xml .= $this->texte($colonne . '1', $colonne === 'A' ? 'AquaFlow — ' . $titre : '', 1);
        }
        $xml .= '</row><row r="2" ht="26" customHeight="1">';
        $xml .= $this->texte('A2', 'Export du ' . date('d/m/Y à H:i') . ' · ' . count($utilisateurs) . ' compte(s)', 2);
        $xml .= '</row><row r="3" ht="28" customHeight="1">';
        foreach ($entetes as $i => $entete) {
            $xml .= $this->texte($colonnes[$i] . '3', $entete, 1);
        }
        $xml .= '</row>';
        $ligne = 4;
        foreach ($utilisateurs as $utilisateur) {
            $valeurs = [];
            foreach (['id_user', 'nom', 'prenom', 'email', 'telephone', 'statut', 'date_creation'] as $champ) {
                $valeurs[] = $utilisateur[$champ] ?? $utilisateur[strtoupper($champ)] ?? '';
            }
            $alterne = $ligne % 2;
            $xml .= '<row r="' . $ligne . '">';
            foreach ($valeurs as $i => $valeur) {
                $cellule = $colonnes[$i] . $ligne;
                if ($i === 0 && ctype_digit((string) $valeur)) {
                    $xml .= $this->nombre($cellule, (int) $valeur, 5 + $alterne);
                } elseif ($i === 6 && $this->dateExcel($valeur) !== null) {
                    $date = number_format($this->dateExcel($valeur), 10, '.', '');
                    $xml .= $this->nombre($cellule, $date, 7 + $alterne);
                } else {
                    $xml .= $this->texte($cellule, $valeur, 3 + $alterne);
                }
            }
            $xml .= '</row>';
            $ligne++;
        }
        $xml .= '</sheetData><autoFilter ref="A3:G' . $derniere . '"/>';
        $xml .= '<mergeCells count="2"><mergeCell ref="A1:G1"/><mergeCell ref="A2:G2"/></mergeCells>';
        $xml .= '<pageMargins left="0.3" right="0.3" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>';
        return $xml . '</worksheet>';
    }

    private function styles(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $xml .= '<numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy hh:mm"/></numFmts>';
        $xml .= '<fonts count="3"><font><sz val="11"/><color rgb="FF17324D"/><name val="Calibri"/></font>';
        $xml .= '<font><b/><sz val="12"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>';
        $xml .= '<font><sz val="10"/><color rgb="FF527080"/><name val="Calibri"/></font></fonts>';
        $xml .= '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>';
        $xml .= '<fill><patternFill patternType="solid"><fgColor rgb="FF087F8C"/><bgColor indexed="64"/></patternFill></fill>';
        $xml .= '<fill><patternFill patternType="solid"><fgColor rgb="FFF0F7F8"/><bgColor indexed="64"/></patternFill></fill></fills>';
        $xml .= '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>';
        $xml .= '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>';
        $xml .= '<cellXfs count="9"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>';
        $xml .= '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFill="1" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>';
        $xml .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>';
        foreach ([49, 0, 164] as $format) {
            foreach ([0, 3] as $fond) {
                $xml .= '<xf numFmtId="' . $format . '" fontId="0" fillId="' . $fond . '" borderId="0" xfId="0" applyNumberFormat="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>';
            }
        }
        $xml .= '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>';
        return $xml . '</styleSheet>';
    }

    public function creer($utilisateurs, $titre): string
    {
        if (!class_exists('ZipArchive')) {
            throw new \RuntimeException('Export Excel indisponible : activez l’extension ZIP de PHP dans XAMPP, puis redémarrez Apache.');
        }
        $fichier = tempnam(sys_get_temp_dir(), 'aquaflow_excel_');
        if ($fichier === false) {
            throw new \RuntimeException('Impossible de créer le fichier Excel temporaire.');
        }
        $zip = new \ZipArchive();
        $ouvert = false;
        try {
            if ($zip->open($fichier, \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Impossible de préparer le fichier Excel.');
            }
            $ouvert = true;
            $prefixe = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
            $relations = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/';
            $parties = [
                '[Content_Types].xml' => $prefixe . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
                '_rels/.rels' => $prefixe . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $relations . 'officeDocument" Target="xl/workbook.xml"/></Relationships>',
                'xl/workbook.xml' => $prefixe . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . $this->xml($titre) . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
                'xl/_rels/workbook.xml.rels' => $prefixe . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $relations . 'worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="' . $relations . 'styles" Target="styles.xml"/></Relationships>',
                'xl/styles.xml' => $this->styles(),
                'xl/worksheets/sheet1.xml' => $this->feuille($utilisateurs, $titre),
            ];
            foreach ($parties as $nom => $contenu) {
                if (!$zip->addFromString($nom, $contenu)) {
                    throw new \RuntimeException('Impossible d’écrire le fichier Excel.');
                }
            }
            if (!$zip->close()) {
                throw new \RuntimeException('Impossible de terminer le fichier Excel.');
            }
            $ouvert = false;
            return $fichier;
        } catch (\Throwable $erreur) {
            if ($ouvert) {
                $zip->close();
            }
            if (is_file($fichier)) {
                unlink($fichier);
            }
            throw $erreur;
        }
    }
}
