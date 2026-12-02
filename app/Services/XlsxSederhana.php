<?php

namespace App\Services;

use RuntimeException;

/**
 * Penulis file .xlsx minimal tanpa library tambahan (memakai ZipArchive
 * bawaan PHP). Cukup untuk laporan tabel: banyak sheet, baris judul tebal,
 * sel teks dan angka.
 *
 * Contoh:
 *   $path = XlsxSederhana::buat([
 *       'Okupansi' => [
 *           ['Terminal', 'Total'],   // baris pertama = judul kolom
 *           ['T1', 20],
 *       ],
 *   ]);
 */
class XlsxSederhana
{
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /**
     * @param array<string, array<int, array<int, mixed>>> $sheets
     * @return string path file sementara (hapus setelah dikirim)
     */
    public static function buat(array $sheets): string
    {
        if ($sheets === []) {
            throw new RuntimeException('Tidak ada data untuk diekspor.');
        }

        $nama = array_keys($sheets);
        $jumlah = count($nama);

        $berkas = [
            '[Content_Types].xml' => self::contentTypes($jumlah),
            '_rels/.rels' => self::relsUtama(),
            'xl/workbook.xml' => self::workbook($nama),
            'xl/_rels/workbook.xml.rels' => self::relsWorkbook($jumlah),
            'xl/styles.xml' => self::styles(),
        ];

        foreach (array_values($sheets) as $i => $baris) {
            $berkas['xl/worksheets/sheet' . ($i + 1) . '.xml'] = self::sheet($baris);
        }

        $path = tempnam(sys_get_temp_dir(), 'xlsx');

        if ($path === false || file_put_contents($path, self::zip($berkas)) === false) {
            throw new RuntimeException('File Excel sementara tidak bisa dibuat di folder temp.');
        }

        return $path;
    }

    /**
     * Penulis ZIP sederhana (tanpa kompresi) agar tidak bergantung pada
     * ekstensi PHP "zip" yang sering belum aktif di XAMPP.
     *
     * @param array<string, string> $berkas nama => isi
     */
    private static function zip(array $berkas): string
    {
        $isi = '';
        $pusat = '';
        $jumlah = 0;

        foreach ($berkas as $nama => $data) {
            $crc = crc32($data);
            $ukuran = strlen($data);
            $panjangNama = strlen($nama);

            $pusat .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50, 20, 20, 0x0800, 0, 0, 0x21, $crc, $ukuran, $ukuran,
                $panjangNama, 0, 0, 0, 0, 0, strlen($isi)
            ) . $nama;

            $isi .= pack(
                'VvvvvvVVVvv',
                0x04034b50, 20, 0x0800, 0, 0, 0x21, $crc, $ukuran, $ukuran, $panjangNama, 0
            ) . $nama . $data;

            $jumlah++;
        }

        return $isi . $pusat . pack(
            'VvvvvVVv',
            0x06054b50, 0, 0, $jumlah, $jumlah, strlen($pusat), strlen($isi), 0
        );
    }

    private static function header(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    }

    private static function contentTypes(int $jumlah): string
    {
        $sheets = '';
        for ($i = 1; $i <= $jumlah; $i++) {
            $sheets .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml"'
                . ' ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return self::header()
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $sheets
            . '</Types>';
    }

    private static function relsUtama(): string
    {
        return self::header()
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbook(array $nama): string
    {
        $sheets = '';
        foreach ($nama as $i => $n) {
            $sheets .= '<sheet name="' . self::esc(self::namaSheet((string) $n, $i + 1))
                . '" sheetId="' . ($i + 1) . '" r:id="rId' . ($i + 1) . '"/>';
        }

        return self::header()
            . '<workbook xmlns="' . self::NS . '"'
            . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheets . '</sheets></workbook>';
    }

    private static function relsWorkbook(int $jumlah): string
    {
        $rel = '';
        for ($i = 1; $i <= $jumlah; $i++) {
            $rel .= '<Relationship Id="rId' . $i . '"'
                . ' Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet"'
                . ' Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $rel .= '<Relationship Id="rId' . ($jumlah + 1) . '"'
            . ' Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles"'
            . ' Target="styles.xml"/>';

        return self::header()
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rel . '</Relationships>';
    }

    /**
     * Indeks gaya sel:
     * 0 biasa | 1 tebal | 2 judul besar | 3 judul seksi (hijau tua) |
     * 4 header tabel (teal, tengah, bergaris) | 5 isi tabel bergaris |
     * 6 isi tabel bergaris rata tengah
     */
    private const GAYA = ['biasa' => 0, 'tebal' => 1, 'judul' => 2, 'seksi' => 3, 'kepala' => 4, 'isi' => 5, 'tengah' => 6];

    private static function styles(): string
    {
        $garis = '<border><left style="thin"><color rgb="FFD5E0DE"/></left><right style="thin"><color rgb="FFD5E0DE"/></right>'
            . '<top style="thin"><color rgb="FFD5E0DE"/></top><bottom style="thin"><color rgb="FFD5E0DE"/></bottom><diagonal/></border>';

        return self::header()
            . '<styleSheet xmlns="' . self::NS . '">'
            . '<fonts count="4">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><color rgb="FF365F65"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF365F65"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF527D82"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>' . $garis . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    /**
     * Baris boleh berupa daftar sel biasa, atau ['__gaya' => 'seksi', 'sel' => [...]]
     * untuk memberi gaya (judul, seksi, kepala, isi, tengah). Baris pertama
     * tanpa '__gaya' tetap tebal agar kompatibel dengan pemakai lama.
     */
    private static function sheet(array $baris): string
    {
        $xml = '';
        $lebar = [];

        foreach (array_values($baris) as $r => $baris1) {
            $gaya = null;
            $sel = $baris1;

            if (is_array($baris1) && (array_key_exists('__gaya', $baris1) || array_key_exists('sel', $baris1))) {
                $gaya = isset($baris1['__gaya']) ? (self::GAYA[$baris1['__gaya']] ?? 0) : null;
                $sel = $baris1['sel'] ?? [];
            } elseif ($r === 0) {
                $gaya = self::GAYA['tebal'];
            }

            $nomorBaris = $r + 1;
            $tinggi = in_array($gaya, [self::GAYA['judul'], self::GAYA['seksi'], self::GAYA['kepala']], true)
                ? ' ht="' . ($gaya === self::GAYA['judul'] ? 24 : 22) . '" customHeight="1"'
                : '';
            $xml .= '<row r="' . $nomorBaris . '"' . $tinggi . '>';

            foreach (array_values($sel) as $c => $nilai) {
                $ref = self::kolom($c) . $nomorBaris;
                $attr = $gaya ? ' s="' . $gaya . '"' : '';

                if (is_int($nilai) || is_float($nilai)) {
                    $xml .= '<c r="' . $ref . '"' . $attr . '><v>' . $nilai . '</v></c>';
                    $panjang = strlen((string) $nilai);
                } elseif ($nilai === null || $nilai === '') {
                    $xml .= '<c r="' . $ref . '"' . $attr . '/>';
                    $panjang = 0;
                } else {
                    if (is_array($nilai)) {
                        $nilai = implode(', ', array_map('strval', $nilai));
                    } elseif (is_object($nilai)) {
                        $nilai = method_exists($nilai, '__toString') ? (string) $nilai : '';
                    } elseif (is_bool($nilai)) {
                        $nilai = $nilai ? 'Ya' : 'Tidak';
                    }
                    $xml .= '<c r="' . $ref . '" t="inlineStr"' . $attr . '>'
                        . '<is><t xml:space="preserve">' . self::esc((string) $nilai) . '</t></is></c>';
                    $panjang = mb_strlen((string) $nilai);
                }

                // Judul dan seksi tidak ikut menentukan lebar kolom.
                if (!in_array($gaya, [self::GAYA['judul'], self::GAYA['seksi']], true)) {
                    $lebar[$c] = max($lebar[$c] ?? 0, $panjang);
                }
            }

            $xml .= '</row>';
        }

        $kolom = '';
        foreach ($lebar as $c => $panjang) {
            $w = max(8, min(48, $panjang + 3));
            $kolom .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . $w . '" customWidth="1"/>';
        }

        return self::header()
            . '<worksheet xmlns="' . self::NS . '">'
            . ($kolom !== '' ? '<cols>' . $kolom . '</cols>' : '')
            . '<sheetData>' . $xml . '</sheetData></worksheet>';
    }

    /** 0 → A, 25 → Z, 26 → AA. */
    private static function kolom(int $indeks): string
    {
        $huruf = '';
        $indeks++;

        while ($indeks > 0) {
            $sisa = ($indeks - 1) % 26;
            $huruf = chr(65 + $sisa) . $huruf;
            $indeks = intdiv($indeks - 1, 26);
        }

        return $huruf;
    }

    /** Nama sheet Excel: maksimal 31 karakter dan tanpa karakter terlarang. */
    private static function namaSheet(string $nama, int $urutan): string
    {
        $nama = trim(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $nama));
        $nama = mb_substr($nama, 0, 31);

        return $nama !== '' ? $nama : 'Sheet' . $urutan;
    }

    private static function esc(string $teks): string
    {
        // Buang karakter kontrol yang tidak sah di XML 1.0.
        $teks = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $teks) ?? '';

        return htmlspecialchars($teks, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}