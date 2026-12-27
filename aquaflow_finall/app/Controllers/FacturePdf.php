<?php
namespace App\Controllers;

class FacturePdf
{
    public function generer(array $f): string
    {
        $rows=['AQUAFLOW - FACTURE '.$f['reference'], '', 'Citoyen : '.$f['prenom'].' '.$f['nom'], 'Email : '.$f['email'], 'Emission : '.substr($f['date_emission'] ?? '',0,10), 'Echeance : '.substr($f['date_echeance'],0,10), 'Periode : '.substr($f['periode_debut'],0,10).' au '.substr($f['periode_fin'],0,10), 'Consommation : '.$f['consommation_m3'].' m3', 'Statut : '.$f['statut_affiche'], '', 'DESIGNATION / CATEGORIE', 'QUANTITE x PRIX UNITAIRE = MONTANT (DT)', ''];
        foreach ($f['lignes'] as $l) {
            foreach (mb_str_split($l['designation'].' / '.$l['categorie'],78) as $part) $rows[]=$part;
            $rows[]=$l['quantite'].' x '.number_format((float)$l['prix_unitaire'],3,'.','').' = '.number_format((float)$l['montant_ligne'],3,'.','').' DT';
            $rows[]='';
        }
        $rows[]='TOTAL : '.number_format((float)$f['montant_total'],3,'.','').' DT';
        $rows[]='Montant regle : '.number_format((float)$f['montant_regle'],3,'.','').' DT';
        $rows[]='Reste a regler : '.number_format($f['statut']==='Annulée'?0:(float)$f['montant_total']-(float)$f['montant_regle'],3,'.','').' DT';
        if ($f['statut']==='Annulée') $rows[]='FACTURE ANNULEE - NE PAS REGLER';
        $pages=array_chunk($rows,43); $objects=[];
        $objects[1]='<< /Type /Catalog /Pages 2 0 R >>';
        $kids=[];
        foreach ($pages as $i=>$lines) $kids[]=(4+$i*2).' 0 R';
        $objects[2]='<< /Type /Pages /Kids ['.implode(' ',$kids).'] /Count '.count($pages).' >>';
        $objects[3]='<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        foreach ($pages as $i=>$lines) {
            $page=4+$i*2; $content=$page+1;
            $objects[$page]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$content.' 0 R >>';
            $stream="BT /F1 11 Tf 45 790 Td 16 TL\n";
            foreach ($lines as $line) $stream.='('.$this->texte($line).") Tj T*\n";
            $stream.="ET\nBT /F1 9 Tf 45 30 Td (AquaFlow - Page ".($i+1).'/'.count($pages).") Tj ET\n";
            $objects[$content]='<< /Length '.strlen($stream).">>\nstream\n".$stream.'endstream';
        }
        ksort($objects); $pdf="%PDF-1.4\n%\xe2\xe3\xcf\xd3\n"; $offsets=[0];
        foreach ($objects as $id=>$body) { $offsets[$id]=strlen($pdf); $pdf.=$id." 0 obj\n".$body."\nendobj\n"; }
        $xref=strlen($pdf); $pdf.='xref'."\n0 ".(count($objects)+1)."\n0000000000 65535 f \n";
        foreach ($objects as $id=>$body) $pdf.=sprintf("%010d 00000 n \n",$offsets[$id]);
        return $pdf.'trailer << /Size '.(count($objects)+1).' /Root 1 0 R >>'."\nstartxref\n".$xref."\n%%EOF\n";
    }

    private function texte(string $s): string
    {
        $s=iconv('UTF-8','Windows-1252//TRANSLIT',$s);
        return str_replace(['\\','(',')',"\r","\n"],['\\\\','\\(','\\)',' ',' '],$s ?: '');
    }
}
