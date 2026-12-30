<?php
/** Penulis .xlsx kecil tanpa ekstensi zip (di XAMPP ekstensi zip sering belum aktif). */
class Xlsx
{
    public static function build(iterable $rows): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/><cols><col min="1" max="30" width="19" customWidth="1"/></cols><sheetData>';
        $n = 0;
        foreach ($rows as $r) {
            $n++;
            $x .= '<row r="' . $n . '">';
            foreach (array_values($r) as $i => $v) {
                $ref = chr(65 + $i) . $n;
                if (is_int($v) || is_float($v)) $x .= "<c r=\"$ref\"><v>$v</v></c>";
                elseif ((string) $v !== '') $x .= "<c r=\"$ref\" t=\"inlineStr\"" . ($n === 1 ? ' s="1"' : '') . '><is><t xml:space="preserve">' . htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $v), ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</t></is></c>';
            }
            $x .= '</row>';
        }
        $x .= '</sheetData></worksheet>';
        $h = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $ns = 'http://schemas.openxmlformats.org';
        return self::zip([
            '[Content_Types].xml' => $h . "<Types xmlns=\"$ns/package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml\"/><Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/><Override PartName=\"/xl/styles.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml\"/></Types>",
            '_rels/.rels' => $h . "<Relationships xmlns=\"$ns/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$ns/officeDocument/2006/relationships/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>",
            'xl/workbook.xml' => $h . "<workbook xmlns=\"$ns/spreadsheetml/2006/main\" xmlns:r=\"$ns/officeDocument/2006/relationships\"><sheets><sheet name=\"Data\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>",
            'xl/_rels/workbook.xml.rels' => $h . "<Relationships xmlns=\"$ns/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$ns/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet1.xml\"/><Relationship Id=\"rId2\" Type=\"$ns/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/></Relationships>",
            'xl/styles.xml' => $h . "<styleSheet xmlns=\"$ns/spreadsheetml/2006/main\"><fonts count=\"2\"><font><sz val=\"11\"/><name val=\"Calibri\"/></font><font><b/><sz val=\"11\"/><name val=\"Calibri\"/></font></fonts><fills count=\"2\"><fill><patternFill patternType=\"none\"/></fill><fill><patternFill patternType=\"gray125\"/></fill></fills><borders count=\"1\"><border/></borders><cellStyleXfs count=\"1\"><xf/></cellStyleXfs><cellXfs count=\"2\"><xf fontId=\"0\"/><xf fontId=\"1\" applyFont=\"1\"/></cellXfs></styleSheet>",
            'xl/worksheets/sheet1.xml' => $x,
        ]);
    }

    private static function zip(array $files): string
    {
        $out = $dir = '';
        $time = (int) date('H') << 11 | (int) date('i') << 5 | intdiv((int) date('s'), 2);
        $date = ((int) date('Y') - 1980) << 9 | (int) date('n') << 5 | (int) date('j');
        foreach ($files as $n => $d) {
            $z = gzdeflate($d, 6);
            $h = pack('vvvvvVVVvv', 20, 0, 8, $time, $date, crc32($d), strlen($z), strlen($d), strlen($n), 0);
            $dir .= "PK\x01\x02" . pack('v', 20) . $h . pack('vvvVV', 0, 0, 0, 0, strlen($out)) . $n;
            $out .= "PK\x03\x04" . $h . $n . $z;
        }
        return $out . $dir . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($files), count($files), strlen($dir), strlen($out), 0);
    }
}
