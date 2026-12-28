<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Pembuat grafik sederhana tanpa pustaka eksternal.
 * - donut():  diagram lingkaran (SVG) untuk distribusi tingkat keparahan.
 * - line():   diagram garis (SVG) untuk tren bulanan.
 * - hbars():  diagram batang mendatar (HTML) untuk kategori OWASP.
 * Semua nilai angka, label sudah di-escape sebelum dicetak.
 */
final class Chart
{
    /** @param array<int, array{label: string, value: int, color: string}> $segments */
    public static function donut(array $segments, int $size = 200, int $thickness = 24): string
    {
        $total = array_sum(array_column($segments, 'value'));
        $radius = ($size - $thickness) / 2;
        $circumference = 2 * M_PI * $radius;
        $center = $size / 2;
        $offset = 0.0;

        $svg = '<svg class="chart-svg donut" viewBox="0 0 ' . $size . ' ' . $size . '" width="' . $size . '" height="' . $size
            . '" role="img" aria-label="Distribusi tingkat keparahan">';

        // Lingkaran dasar (lintasan abu-abu).
        $svg .= '<circle cx="' . $center . '" cy="' . $center . '" r="' . $radius . '" fill="none" stroke="rgba(148,163,184,0.12)" stroke-width="' . $thickness . '"/>';

        if ($total <= 0) {
            $svg .= '<text class="donut-value" x="50%" y="46%" text-anchor="middle">0</text>'
                . '<text class="donut-label" x="50%" y="60%" text-anchor="middle">temuan</text></svg>';

            return $svg;
        }

        foreach ($segments as $segment) {
            $length = $segment['value'] / $total * $circumference;
            if ($length > 0) {
                $svg .= '<circle class="donut-segment" cx="' . $center . '" cy="' . $center . '" r="' . $radius . '" fill="none"'
                    . ' stroke="' . e($segment['color']) . '" stroke-width="' . $thickness . '"'
                    . ' stroke-dasharray="' . self::num($length) . ' ' . self::num($circumference - $length) . '"'
                    . ' stroke-dashoffset="' . self::num(-$offset) . '" transform="rotate(-90 ' . $center . ' ' . $center . ')">'
                    . '<title>' . e($segment['label']) . ': ' . (int) $segment['value'] . ' (' . self::pct($segment['value'], $total) . '%)</title></circle>';
            }
            $offset += $length;
        }

        $svg .= '<text class="donut-value" x="50%" y="46%" text-anchor="middle">' . (int) $total . '</text>'
            . '<text class="donut-label" x="50%" y="60%" text-anchor="middle">total temuan</text></svg>';

        return $svg;
    }

    /**
     * Diagram garis multi-seri.
     *
     * @param array<int, array{label: string}> $columns   satu titik per kolom (mis. per bulan)
     * @param array<int, array{name: string, color: string, values: array<int, int>}> $series
     */
    public static function line(array $columns, array $series, int $width = 620, int $height = 240): string
    {
        $padLeft = 34;
        $padRight = 14;
        $padTop = 14;
        $padBottom = 30;
        $plotW = $width - $padLeft - $padRight;
        $plotH = $height - $padTop - $padBottom;
        $count = max(1, count($columns));

        $max = 1;
        foreach ($series as $line) {
            $max = max($max, (int) max($line['values'] ?: [0]));
        }
        $niceMax = self::niceMax($max);

        $x = static fn (int $i): float => $count === 1 ? $padLeft + $plotW / 2 : $padLeft + $plotW * $i / ($count - 1);
        $y = static fn (int $value): float => $padTop + $plotH * (1 - $value / $niceMax);

        $svg = '<svg class="chart-svg line-chart" viewBox="0 0 ' . $width . ' ' . $height . '" role="img" aria-label="Diagram garis tren bulanan">';

        // Garis bantu horizontal + label sumbu Y (4 tingkat).
        for ($i = 0; $i <= 4; $i++) {
            $value = $niceMax * $i / 4;
            $yy = $y((int) $value);
            $svg .= '<line class="chart-grid-line" x1="' . $padLeft . '" y1="' . self::num($yy) . '" x2="' . ($width - $padRight) . '" y2="' . self::num($yy) . '"/>'
                . '<text class="chart-axis-text" x="' . ($padLeft - 8) . '" y="' . self::num($yy + 4) . '" text-anchor="end">' . self::num($value) . '</text>';
        }

        // Label sumbu X.
        foreach ($columns as $i => $column) {
            $svg .= '<text class="chart-axis-text" x="' . self::num($x($i)) . '" y="' . ($height - 8) . '" text-anchor="middle">' . e($column['label']) . '</text>';
        }

        foreach ($series as $line) {
            $points = [];
            foreach ($line['values'] as $i => $value) {
                $points[] = self::num($x($i)) . ',' . self::num($y((int) $value));
            }
            $path = implode(' ', $points);

            // Area di bawah garis (hanya untuk seri pertama) supaya grafik terlihat lebih hidup.
            if ($line === $series[0]) {
                $svg .= '<polygon class="chart-area" fill="' . e($line['color']) . '" points="' . $padLeft . ',' . ($padTop + $plotH) . ' ' . $path . ' ' . ($width - $padRight) . ',' . ($padTop + $plotH) . '"/>';
            }

            $svg .= '<polyline class="chart-line" stroke="' . e($line['color']) . '" points="' . $path . '"/>';
            foreach ($line['values'] as $i => $value) {
                $svg .= '<circle class="chart-point" cx="' . self::num($x($i)) . '" cy="' . self::num($y((int) $value)) . '" r="4" fill="' . e($line['color']) . '">'
                    . '<title>' . e($line['name']) . ' (' . e($columns[$i]['label']) . '): ' . (int) $value . '</title></circle>';
            }
        }

        return $svg . '</svg>';
    }

    /** Batang mendatar berbasis HTML. @param array<int, array{label: string, sub?: string, value: int, color?: string}> $items */
    public static function hbars(array $items, string $color = '#8b5cf6'): string
    {
        $max = max(1, (int) max(array_merge([0], array_column($items, 'value'))));
        $html = '<div class="hbars">';
        foreach ($items as $item) {
            $width = $item['value'] / $max * 100;
            $html .= '<div class="hbar-row' . ($item['value'] === 0 ? ' is-empty' : '') . '">'
                . '<span class="hbar-label"><span class="mono">' . e($item['label']) . '</span>'
                . (empty($item['sub']) ? '' : '<small>' . e($item['sub']) . '</small>') . '</span>'
                . '<span class="hbar-track"><span class="hbar-fill" style="width:' . self::num($width) . '%;background:' . e($item['color'] ?? $color) . '"></span></span>'
                . '<span class="hbar-value">' . (int) $item['value'] . '</span></div>';
        }

        return $html . '</div>';
    }

    /** Bulatkan nilai maksimum ke angka "cantik" (2, 4, 5, 10, 20, ...) agar sumbu Y rapi. */
    private static function niceMax(int $max): int
    {
        foreach ([2, 4, 5, 8, 10, 12, 16, 20, 25, 30, 40, 50, 60, 80, 100, 120, 160, 200, 250, 300, 400, 500] as $candidate) {
            if ($max <= $candidate) {
                return $candidate;
            }
        }

        return (int) (ceil($max / 500) * 500);
    }

    private static function num(float $value): string
    {
        return number_format($value, 2, '.', '');
    }

    private static function pct(int $value, int $total): string
    {
        return number_format($value / $total * 100, 0);
    }
}
