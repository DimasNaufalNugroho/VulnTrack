<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Penulis PDF sederhana tanpa pustaka eksternal (PDF 1.4, ukuran A4).
 * Hanya memakai huruf standar PDF (Helvetica dan Courier) dengan encoding WinAnsi,
 * sehingga file hasilnya kecil dan bisa dibuka di semua pembaca PDF.
 *
 * Mendukung: paragraf dengan pembungkusan kata, judul, tabel, kotak kode, garis,
 * perpindahan halaman otomatis, serta catatan kaki (nomor halaman) tiap halaman.
 * Karakter di luar ASCII diganti padanannya karena WinAnsi tidak mengenalnya.
 */
final class Pdf
{
    public const A4 = [595.28, 841.89];

    private const MARGIN = 50;
    private const TOP = 58;
    private const BOTTOM = 62;

    /** Nama internal dan nama huruf standar PDF. */
    private const FONTS = [
        'helvetica'        => ['F1', 'Helvetica'],
        'helvetica-bold'   => ['F2', 'Helvetica-Bold'],
        'helvetica-italic' => ['F3', 'Helvetica-Oblique'],
        'courier'          => ['F4', 'Courier'],
        'courier-bold'     => ['F5', 'Courier-Bold'],
    ];

    /** Lebar glyph 32-126 (per 1000 em) dari metrik NimbusSans/NimbusMonoPS yang cocok dengan huruf standar PDF. */
    private const WIDTHS = [
        'helvetica' => [
            278, 278, 355, 556, 556, 889, 667, 222, 333, 333, 389, 584, 278, 333, 278, 278,
            556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
            1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
            667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
            222, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
            556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
        ],
        'helvetica-bold' => [
            278, 333, 474, 556, 556, 889, 722, 278, 333, 333, 389, 584, 278, 333, 278, 278,
            556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611,
            975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778,
            667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556,
            278, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611,
            611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584,
        ],
        'helvetica-italic' => [
            278, 278, 355, 556, 556, 889, 667, 222, 333, 333, 389, 584, 278, 333, 278, 278,
            556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
            1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
            667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
            222, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
            556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
        ],
        'courier' => [
            600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600,
            600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600,
            600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600,
            600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600,
            600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600,
            600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600,
        ],
        'courier-bold' => [
            600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600,
            600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600,
            600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600,
            600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600,
            600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600,
            600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600, 600,
        ],
    ];

    /** Pengganti ASCII untuk karakter non-WinAnsi yang sering muncul dalam teks Indonesia. */
    private const TRANSLIT = [
        "\u{200B}" => '', "\u{00A0}" => ' ', "\u{2010}" => '-', "\u{2011}" => '-', "\u{2012}" => '-', "\u{2013}" => '-',
        "\u{2014}" => '-', "\u{2015}" => '-', "\u{2018}" => "'", "\u{2019}" => "'", "\u{201A}" => ',',
        "\u{201C}" => '"', "\u{201D}" => '"', "\u{201E}" => '"', "\u{2026}" => '...', "\u{2022}" => '*',
        "\u{2032}" => "'", "\u{2033}" => '"', "\u{2039}" => '<', "\u{203A}" => '>', "\u{2044}" => '/',
        "\u{2190}" => '<-', "\u{2192}" => '->', "\u{2191}" => '^', "\u{2193}" => 'v',
        "\u{00D7}" => 'x', "\u{00F7}" => '/', "\u{2264}" => '<=', "\u{2265}" => '>=', "\u{2260}" => '!=',
        "\u{00B0}" => ' derajat', "\u{00B7}" => '.', "\u{25CF}" => '*', "\u{25B2}" => '^',
    ];

    private const GRAY = [0.39, 0.45, 0.55];
    private const INK = [0.11, 0.17, 0.29];
    private const NAVY = [0.118, 0.227, 0.541];

    /** @var string[] isi (content stream) tiap halaman */
    private array $pages = [];
    private string $stream = '';
    private int $page = 0;
    private string $family = 'helvetica';
    private string $style = '';
    private float $size = 10.5;
    private float $leading = 1.5;
    private float $x = self::MARGIN;
    private float $y = self::TOP;
    /** @var callable|null fn(Pdf $pdf, int $nomorHalaman, int $totalHalaman) */
    private $pageEnd = null;

    public function __construct(private readonly string $title = '')
    {
        $this->addPage();
    }

    // ------------------------------------------------------------ Pengaturan

    public function setFont(string $family, string $style = ''): void
    {
        $this->family = $family === 'courier' ? 'courier' : 'helvetica';
        $style = strtoupper($style);
        $this->style = $style === 'B' ? 'B' : ($style === 'I' && $this->family === 'helvetica' ? 'I' : '');
    }

    public function setSize(float $size): void
    {
        $this->size = $size;
    }

    /** Jarak antarbaris sebagai pengali ukuran huruf (1.5 = 150%). */
    public function setLeading(float $leading): void
    {
        $this->leading = $leading;
    }

    /** Catatan kaki: dipanggil satu kali per halaman saat PDF dirakit. */
    public function setPageEnd(callable $fn): void
    {
        $this->pageEnd = $fn;
    }

    public function width(): float
    {
        return self::A4[0];
    }

    public function height(): float
    {
        return self::A4[1];
    }

    public function margin(): float
    {
        return self::MARGIN;
    }

    public function contentWidth(): float
    {
        return self::A4[0] - 2 * self::MARGIN;
    }

    public function y(): float
    {
        return $this->y;
    }

    public function setY(float $y): void
    {
        $this->y = max(self::TOP, min($y, $this->height() - self::BOTTOM));
    }

    // ------------------------------------------------------------ Halaman

    public function addPage(): void
    {
        if ($this->page > 0) {
            $this->pages[] = $this->stream;
        }
        $this->page++;
        $this->stream = '';
        $this->y = self::TOP;
    }

    public function pageNumber(): int
    {
        return $this->page;
    }

    /** Pindah ke halaman baru bila $height tidak muat di sisa halaman ini. */
    public function ensure(float $height): void
    {
        if ($this->y + $height > $this->height() - self::BOTTOM) {
            $this->addPage();
        }
    }

    // ------------------------------------------------------------ Gambar dasar

    /** Tulis teks pada posisi (x, y) dengan y diukur dari tepi atas halaman. */
    public function text(float $x, float $y, string $text, array $color = self::INK, ?float $size = null): void
    {
        $text = self::ascii($text);
        if ($text === '') {
            return;
        }

        [$name] = self::FONTS[$this->key()];
        $this->stream .= sprintf(
            "%.3F %.3F %.3F rg BT /%s %.2F Tf 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n",
            $color[0], $color[1], $color[2], $name, $size ?? $this->size, $x, $this->height() - $y, self::escape($text)
        );
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $color = self::GRAY, float $thickness = 0.6): void
    {
        $h = $this->height();
        $this->stream .= sprintf(
            "%.3F %.3F %.3F RG %.2F w %.2F %.2F m %.2F %.2F l S\n",
            $color[0], $color[1], $color[2], $thickness, $x1, $h - $y1, $x2, $h - $y2
        );
    }

    /** Persegi panjang dengan (x, y) di sudut kiri atas. */
    public function rect(float $x, float $y, float $w, float $h, ?array $fill = null, ?array $stroke = null): void
    {
        $top = $this->height() - $y;
        if ($fill !== null) {
            $this->stream .= sprintf("%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f\n", $fill[0], $fill[1], $fill[2], $x, $top - $h, $w, $h);
        }
        if ($stroke !== null) {
            $this->stream .= sprintf("%.3F %.3F %.3F RG 0.6 w %.2F %.2F %.2F %.2F re S\n", $stroke[0], $stroke[1], $stroke[2], $x, $top - $h, $w, $h);
        }
    }

    // ------------------------------------------------------------ Teks berukuran

    public function stringWidth(string $text, ?float $size = null): float
    {
        $table = self::WIDTHS[$this->key()];
        $width = 0.0;
        foreach (str_split(self::ascii($text)) as $char) {
            $code = ord($char);
            $width += $table[$code - 32] ?? 600;
        }

        return $width * ($size ?? $this->size) / 1000;
    }

    /** Pecah teks menjadi baris yang muat dalam $width; baris baru (\n) dipertahankan. */
    public function wrap(string $text, float $width, ?float $size = null): array
    {
        $size ??= $this->size;
        $lines = [];
        foreach (explode("\n", self::ascii($text)) as $source) {
            $source = rtrim($source);
            if ($source === '') {
                $lines[] = '';
                continue;
            }

            $line = '';
            foreach (explode(' ', $source) as $word) {
                $candidate = $line === '' ? $word : $line . ' ' . $word;
                if ($line !== '' && $this->stringWidth($candidate, $size) > $width) {
                    $lines[] = $line;
                    $line = $word;
                } else {
                    $line = $candidate;
                }

                // Kata yang lebih panjang dari lebar kolom (mis. URL atau hash) dipotong per karakter.
                while ($this->stringWidth($line, $size) > $width && strlen($line) > 1) {
                    $cut = strlen($line);
                    while ($cut > 1 && $this->stringWidth(substr($line, 0, $cut), $size) > $width) {
                        $cut--;
                    }
                    $lines[] = substr($line, 0, $cut);
                    $line = ltrim(substr($line, $cut));
                }
            }
            $lines[] = $line;
        }

        return $lines;
    }

    /** Paragraf dengan pembungkusan kata dan perpindahan halaman otomatis. */
    public function paragraph(string $text, ?float $width = null, ?float $size = null, float $indent = 0, array $color = self::INK): void
    {
        $size ??= $this->size;
        $width ??= $this->contentWidth() - $indent;
        $lineHeight = $size * $this->leading;

        foreach ($this->wrap($text, $width, $size) as $line) {
            $this->ensure($lineHeight);
            $this->y += $lineHeight;
            $this->text($this->x + $indent, $this->y - $lineHeight + $size, $line, $color, $size);
        }
    }

    /** Judul bagian: teks tebal biru tua dengan garis bawah tipis; tidak terpisah dari baris berikutnya. */
    public function heading(string $text, float $size = 13, float $spaceBefore = 20, float $spaceAfter = 8): void
    {
        $lineHeight = $size * $this->leading;
        $this->ensure($spaceBefore + $lineHeight + $spaceAfter + 2 * $this->size * $this->leading);
        $this->y += $spaceBefore;

        $this->setFont('helvetica', 'B');
        $this->paragraph($text, null, $size, 0, self::NAVY);
        $this->setFont('helvetica');

        $this->y += 3;
        $this->line($this->x, $this->y, $this->x + $this->contentWidth(), $this->y, [0.85, 0.89, 0.94], 1.2);
        $this->y += $spaceAfter;
    }

    /** Pasangan label (abu-abu) dan nilai (tebal) pada satu baris, dipakai untuk informasi laporan. */
    public function metaRow(float $x, float $width, string $label, string $value): void
    {
        $lineHeight = $this->size * $this->leading;
        $this->ensure($lineHeight);

        $this->setFont('helvetica');
        $labelWidth = $this->stringWidth($label . '  ');
        $this->setFont('helvetica', 'B');
        $maxValue = $width - $labelWidth;
        $value = self::ascii($value);
        while ($value !== '' && $this->stringWidth($value) > $maxValue) {
            $value = mb_substr($value, 0, -1);
        }
        $value = rtrim($value);

        $this->y += $lineHeight;
        $baseline = $this->y - $lineHeight + $this->size;
        $this->setFont('helvetica');
        $this->text($x, $baseline, $label, self::GRAY);
        $this->setFont('helvetica', 'B');
        $this->text($x + $width - $this->stringWidth($value), $baseline, $value, self::INK);
        $this->setFont('helvetica');
    }

    /**
     * Kotak berisi teks monospace (bukti pengujian). Baris dipotong sesuai lebar dan
     * kotaknya otomatis menyambung ke halaman berikutnya bila perlu.
     */
    public function codeBlock(string $text, float $size = 8.6, int $maxLines = 80): void
    {
        $pad = 9;
        $lineHeight = $size * 1.45;
        $inner = $this->contentWidth() - 2 * $pad;
        $perLine = max(10, (int) floor($inner / (0.6 * $size)));
        $background = [0.965, 0.973, 0.988];

        $this->setFont('courier');
        $lines = [];
        foreach (explode("\n", self::ascii($text)) as $source) {
            $source = rtrim($source);
            if ($source === '') {
                $lines[] = '';
                continue;
            }
            foreach (mb_str_split($source, $perLine) as $chunk) {
                $lines[] = $chunk;
            }
        }
        $this->setFont('helvetica');

        $truncated = count($lines) > $maxLines;
        if ($truncated) {
            $lines = array_slice($lines, 0, $maxLines);
        }

        // Jika kotak tidak muat di sisa halaman tetapi muat pada satu halaman penuh, mulai di halaman baru.
        $total = (count($lines) + 2) * $lineHeight;
        if ($total > $this->height() - self::BOTTOM - $this->y && $total <= $this->height() - self::BOTTOM - self::TOP) {
            $this->addPage();
        }

        $this->ensure($lineHeight);
        $this->y += $lineHeight;
        $this->setFont('courier');
        foreach ($lines as $line) {
            $this->ensure($lineHeight);
            $this->rect($this->x, $this->y - $lineHeight, $this->contentWidth(), $lineHeight, $background);
            $this->text($this->x + $pad, $this->y - $lineHeight + $size + 1.6, $line, [0.15, 0.2, 0.3], $size);
            $this->y += $lineHeight;
        }
        $this->ensure($lineHeight);
        $this->y += $lineHeight;
        $this->setFont('helvetica');

        if ($truncated) {
            $this->paragraph('[Bukti pengujian dipotong setelah ' . $maxLines . ' baris. Versi lengkap tersedia di aplikasi VulnTrack.]', null, $size - 0.6, 0, self::GRAY);
        }
        $this->y += 4;
    }

    /**
     * Tabel sederhana.
     *
     * @param array $columns daftar ['label' => string, 'width' => float, 'align' => 'L'|'C'|'R']
     * @param array $rows    daftar baris; sel berupa string atau ['text' => ..., 'style' => 'B', 'color' => [r,g,b]]
     */
    public function table(array $columns, array $rows, float $size = 9): void
    {
        $pad = 5;
        $lineHeight = $size * 1.4;
        $widths = array_map(static fn (array $column): float => (float) $column['width'], $columns);
        $total = array_sum($widths);

        $header = function () use ($columns, $widths, $total, $pad, $lineHeight, $size): void {
            $height = $lineHeight + 2 * $pad;
            $this->ensure($height);
            $this->rect($this->x, $this->y, $total, $height, self::NAVY);
            $this->setFont('helvetica', 'B');
            $cursor = $this->x;
            foreach ($columns as $i => $column) {
                $label = strtoupper(self::ascii($column['label']));
                $inner = $widths[$i] - 2 * $pad;
                $tx = $cursor + $pad;
                if ($column['align'] === 'C') {
                    $tx += ($inner - $this->stringWidth($label)) / 2;
                } elseif ($column['align'] === 'R') {
                    $tx += $inner - $this->stringWidth($label);
                }
                $this->text($tx, $this->y + $pad + $size, $label, [1, 1, 1], $size);
                $cursor += $widths[$i];
            }
            $this->setFont('helvetica');
            $this->y += $height;
        };

        $header();

        foreach ($rows as $index => $row) {
            $cells = [];
            $rowLines = 1;
            foreach ($columns as $i => $column) {
                $cell = is_array($row[$i]) ? $row[$i] : ['text' => (string) $row[$i]];
                $cell['text'] = (string) ($cell['text'] ?? '');
                $cell['style'] = $cell['style'] ?? '';
                $cell['color'] = $cell['color'] ?? null;
                $this->setFont($cell['font'] ?? 'helvetica', $cell['style']);
                $cell['lines'] = $this->wrap($cell['text'], $widths[$i] - 2 * $pad, $size);
                $this->setFont('helvetica');
                $rowLines = max($rowLines, count($cell['lines']));
                $cells[] = $cell;
            }

            $height = $rowLines * $lineHeight + 2 * $pad;
            $pageBefore = $this->page;
            $this->ensure($height + $lineHeight);
            if ($this->page !== $pageBefore) {
                $header(); // header diulang di halaman baru
            }

            if ($index % 2 === 1) {
                $this->rect($this->x, $this->y, $total, $height, [0.973, 0.98, 0.988]);
            }

            $cursor = $this->x;
            foreach ($cells as $i => $cell) {
                $inner = $widths[$i] - 2 * $pad;
                $this->setFont($cell['font'] ?? 'helvetica', $cell['style']);
                foreach ($cell['lines'] as $n => $line) {
                    $tx = $cursor + $pad;
                    if ($columns[$i]['align'] === 'C') {
                        $tx += ($inner - $this->stringWidth($line, $size)) / 2;
                    } elseif ($columns[$i]['align'] === 'R') {
                        $tx += $inner - $this->stringWidth($line, $size);
                    }
                    $this->text($tx, $this->y + $pad + $n * $lineHeight + $size, $line, $cell['color'] ?? self::INK, $size);
                }
                $this->setFont('helvetica');
                $cursor += $widths[$i];
            }

            $this->line($this->x, $this->y + $height, $this->x + $total, $this->y + $height, [0.886, 0.91, 0.941], 0.5);
            $this->y += $height;
        }
    }

    // ------------------------------------------------------------ Hasil akhir

    /** Rakit seluruh halaman menjadi byte PDF. */
    public function output(): string
    {
        if ($this->stream !== '' || $this->pages === []) {
            $this->pages[] = $this->stream;
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', array_map(static fn (int $n): string => $n . ' 0 R', range(8, 7 + 2 * count($this->pages), 2))) . '] /Count ' . count($this->pages) . ' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Oblique /Encoding /WinAnsiEncoding >>';
        $objects[6] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>';
        $objects[7] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>';

        $total = count($this->pages);
        foreach ($this->pages as $i => $content) {
            $number = 8 + 2 * $i;
            if ($this->pageEnd !== null) {
                ($this->pageEnd)($this, $i + 1, $total);
                $content .= $this->stream;
                $this->stream = '';
            }
            $objects[$number] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R /F5 7 0 R >> >> /Contents %d 0 R >>', self::A4[0], self::A4[1], $number + 1);
            $objects[$number + 1] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
        }

        $info = 8 + 2 * $total;
        $zone = date('O');
        $objects[$info] = '<< /Title (' . self::escape(self::ascii($this->title)) . ') /Producer (VulnTrack) /Creator (VulnTrack - Web Application Vulnerability Management Platform) /CreationDate (D:' . date('YmdHis') . substr($zone, 0, 3) . "'" . substr($zone, 3) . "') >>";

        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $number => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= $number . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . ' /Root 1 0 R /Info ' . $info . " 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";

        return $pdf;
    }

    // ------------------------------------------------------------ Internal

    private function key(): string
    {
        $suffix = $this->style === 'B' ? '-bold' : ($this->style === 'I' ? '-italic' : '');

        return $this->style === 'I' && $this->family === 'courier' ? 'courier' : $this->family . $suffix;
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    /** Ubah teks UTF-8 menjadi ASCII yang aman untuk encoding WinAnsi. */
    public static function ascii(string $text): string
    {
        $text = strtr($text, self::TRANSLIT);
        $text = str_replace("\r\n", "\n", $text);
        $text = str_replace("\r", "\n", $text);

        if (preg_match('/[\x80-\xFF]/', $text)) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            $text = $converted === false || $converted === '' ? preg_replace('/[\x80-\xFF]+/', '?', $text) ?? $text : $converted;
        }

        // Karakter kontrol (selain tab dan baris baru) tidak boleh masuk ke string PDF.
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text) ?? $text;

        return str_replace("\t", '    ', $text);
    }
}
