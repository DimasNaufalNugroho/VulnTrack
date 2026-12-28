<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Menyusun dokumen PDF laporan pengujian keamanan (App\Core\Pdf) dari data laporan,
 * statistik target, dan daftar temuan. Susunan bagiannya sama dengan halaman laporan
 * di aplikasi: ringkasan eksekutif, ringkasan risiko, daftar temuan, detail temuan,
 * metodologi, dan tanda tangan.
 */
final class ReportPdf
{
    private const NAVY = [0.118, 0.227, 0.541];
    private const INK = [0.059, 0.09, 0.165];
    private const BODY = [0.2, 0.255, 0.333];
    private const GRAY = [0.39, 0.45, 0.55];
    private const LINE = [0.886, 0.91, 0.941];
    private const SOFT = [0.973, 0.98, 0.988];

    /** Warna tingkat keparahan, sama dengan warna badge di aplikasi. */
    private const SEVERITY_COLORS = [
        'critical' => [0.863, 0.149, 0.149],
        'high'     => [0.918, 0.345, 0.047],
        'medium'   => [0.851, 0.467, 0.024],
        'low'      => [0.086, 0.639, 0.29],
        'info'     => [0.031, 0.569, 0.698],
    ];

    /**
     * @param array $report   baris laporan (dengan target_name, target_url, author_name dari JOIN)
     * @param array $stats    hasil Target::vulnerabilityStats()
     * @param array $findings daftar kerentanan target, paling berbahaya lebih dulu
     */
    public static function build(array $report, array $stats, array $findings): string
    {
        $pdf = new Pdf($report['report_no'] . ' - ' . $report['title']);
        self::setFooter($pdf, $report);
        self::drawHeader($pdf, $report);
        self::drawSummary($pdf, $report, $stats);
        self::drawRiskBoxes($pdf, $stats);
        self::drawFindingsTable($pdf, $findings);
        self::drawFindingDetails($pdf, $findings);
        self::drawMethodology($pdf, $report);
        self::drawSignature($pdf, $report);

        return $pdf->output();
    }

    // ------------------------------------------------------------ Bagian dokumen

    private static function setFooter(Pdf $pdf, array $report): void
    {
        $pdf->setPageEnd(static function (Pdf $pdf, int $number, int $total) use ($report): void {
            $bottom = $pdf->height() - 36;
            $pdf->line($pdf->margin(), $bottom - 16, $pdf->width() - $pdf->margin(), $bottom - 16, self::LINE, 0.5);
            $pdf->setFont('helvetica');
            $pdf->setSize(8);
            $pdf->text($pdf->margin(), $bottom, $report['report_no'] . ' - ' . $report['title'], self::GRAY);
            $label = 'Halaman ' . $number . ' dari ' . $total;
            $pdf->text($pdf->width() - $pdf->margin() - $pdf->stringWidth($label), $bottom, $label, self::GRAY);
        });
    }

    /** Kepala laporan: merek, nomor laporan, judul, dan kotak informasi. */
    private static function drawHeader(Pdf $pdf, array $report): void
    {
        $m = $pdf->margin();
        $right = $pdf->width() - $m;
        $width = $pdf->contentWidth();

        $pdf->setFont('helvetica', 'B');
        $pdf->setSize(18);
        $pdf->text($m, 34, 'VulnTrack', self::NAVY);
        $pdf->setFont('helvetica');
        $pdf->setSize(8.5);
        $pdf->text($m + $pdf->stringWidth('VulnTrack') + 10, 34, 'Web Application Vulnerability Management Platform', self::GRAY);

        $label = 'LAPORAN KEAMANAN APLIKASI WEB';
        $pdf->setSize(8);
        $pdf->text($right - $pdf->stringWidth($label), 25, $label, self::GRAY);
        $pdf->setFont('helvetica', 'B');
        $pdf->setSize(13);
        $pdf->text($right - $pdf->stringWidth($report['report_no']), 39, $report['report_no'], self::NAVY);
        $pdf->line($m, 50, $right, 50, self::NAVY, 2);

        $pdf->setY(60);
        $pdf->setLeading(1.35);
        $pdf->paragraph($report['title'], null, 19, 0, self::INK);
        $pdf->setFont('helvetica');
        $pdf->setSize(10.5);
        $pdf->paragraph(report_type_label((string) $report['report_type']) . ' - ' . $report['target_name'], null, 10.5, 0, self::GRAY);

        // Kotak informasi: 3 baris x 2 kolom
        $rowHeight = 18;
        $boxHeight = 3 * $rowHeight + 18;
        $pdf->ensure($boxHeight + 18);
        $top = $pdf->y() + 12;
        $pdf->rect($m, $top, $width, $boxHeight, self::SOFT, self::LINE);

        $period = $report['period_start'] && $report['period_end']
            ? format_date_long((string) $report['period_start']) . ' s.d. ' . format_date_long((string) $report['period_end'])
            : '-';
        $rows = [
            ['Target', (string) $report['target_name'], 'URL', (string) $report['target_url']],
            ['Jenis Pengujian', report_type_label((string) $report['report_type']), 'Periode', $period],
            ['Disusun oleh', (string) ($report['author_name'] ?? '-'), 'Tanggal Dibuat', format_date_long((string) $report['created_at'])],
        ];

        $pdf->setSize(9.5);
        $pdf->setLeading(1.6);
        $column = ($width - 36) / 2;
        $pdf->setY($top + 8);
        foreach ($rows as [$leftLabel, $leftValue, $rightLabel, $rightValue]) {
            $y = $pdf->y();
            $pdf->metaRow($m + 14, $column, $leftLabel, $leftValue);
            $pdf->setY($y);
            $pdf->metaRow($m + 22 + $column, $column, $rightLabel, $rightValue);
        }
        $pdf->setY($top + $boxHeight);
    }

    private static function drawSummary(Pdf $pdf, array $report, array $stats): void
    {
        $pdf->setLeading(1.55);
        $pdf->heading('1. Ringkasan Eksekutif');
        $pdf->setSize(10);
        $pdf->paragraph((string) $report['summary'], null, 10, 0, self::BODY);

        $pdf->setY($pdf->y() + 4);
        $pdf->paragraph(report_overview_text($stats), null, 10, 0, self::BODY);
    }

    /** Lima kotak jumlah temuan per tingkat keparahan. */
    private static function drawRiskBoxes(Pdf $pdf, array $stats): void
    {
        $pdf->heading('2. Ringkasan Risiko');

        $levels = ['critical', 'high', 'medium', 'low', 'info'];
        $gap = 8;
        $boxWidth = ($pdf->contentWidth() - $gap * 4) / 5;
        $boxHeight = 50;
        $pdf->ensure($boxHeight + 16);
        $top = $pdf->y() + 4;
        $x = $pdf->margin();

        foreach ($levels as $level) {
            $color = self::SEVERITY_COLORS[$level];
            $pdf->rect($x, $top, $boxWidth, $boxHeight, self::SOFT, self::LINE);
            $pdf->rect($x, $top, $boxWidth, 4, $color);

            $count = (string) (int) $stats[$level];
            $pdf->setFont('helvetica', 'B');
            $pdf->text($x + ($boxWidth - $pdf->stringWidth($count, 19)) / 2, $top + 30, $count, self::INK, 19);

            $name = strtoupper(severity_label($level));
            $pdf->setFont('helvetica');
            $pdf->text($x + ($boxWidth - $pdf->stringWidth($name, 8)) / 2, $top + 43, $name, $color, 8);
            $x += $boxWidth + $gap;
        }

        $pdf->setY($top + $boxHeight + 4);
    }

    private static function drawFindingsTable(Pdf $pdf, array $findings): void
    {
        $pdf->heading('3. Daftar Temuan');

        if ($findings === []) {
            $pdf->setSize(10);
            $pdf->paragraph('Tidak ada temuan yang tercatat untuk target ini pada saat laporan disusun.', null, 10, 0, self::BODY);

            return;
        }

        $pdf->table(
            [
                ['label' => 'No', 'width' => 24, 'align' => 'C'],
                ['label' => 'Temuan', 'width' => 228, 'align' => 'L'],
                ['label' => 'OWASP', 'width' => 50, 'align' => 'L'],
                ['label' => 'CVSS', 'width' => 34, 'align' => 'C'],
                ['label' => 'Tingkat', 'width' => 54, 'align' => 'L'],
                ['label' => 'Status', 'width' => 105.28, 'align' => 'L'],
            ],
            array_map(static fn (int $index, array $vuln): array => [
                (string) ($index + 1),
                ['text' => (string) $vuln['title'], 'style' => 'B'],
                (string) $vuln['owasp_code'],
                number_format((float) $vuln['cvss_score'], 1),
                ['text' => severity_label((string) $vuln['severity']), 'style' => 'B', 'color' => self::SEVERITY_COLORS[$vuln['severity']] ?? self::GRAY],
                vuln_status_label((string) $vuln['status']),
            ], array_keys($findings), $findings),
            8.5
        );
    }

    /** Satu blok per temuan: judul, informasi, deskripsi, bukti, dampak, dan rekomendasi. */
    private static function drawFindingDetails(Pdf $pdf, array $findings): void
    {
        $pdf->heading('4. Detail Temuan');

        foreach ($findings as $index => $vuln) {
            $severity = (string) $vuln['severity'];
            $color = self::SEVERITY_COLORS[$severity] ?? self::GRAY;
            $pdf->ensure(96);

            $pdf->setY($pdf->y() + 8);
            $pdf->setFont('helvetica', 'B');
            $pdf->setLeading(1.4);
            $pdf->paragraph(($index + 1) . '. ' . $vuln['title'], $pdf->contentWidth() - 2, 11.5, 0, self::INK);
            $pdf->setFont('helvetica');
            $pdf->setSize(9);
            $pdf->paragraph(
                severity_label($severity) . ' (CVSS ' . number_format((float) $vuln['cvss_score'], 1) . ') - ' . $vuln['owasp_code'] . ' '
                . $vuln['owasp_name'] . ' - ' . strtoupper((string) $vuln['http_method']) . ' ' . $vuln['endpoint']
                . ' - Status: ' . vuln_status_label((string) $vuln['status'])
                . ' - Ditemukan: ' . format_date_long((string) $vuln['discovered_at']),
                null, 9, 0, $color
            );

            self::label($pdf, 'Deskripsi');
            $pdf->paragraph((string) $vuln['description'], null, 9.5, 0, self::BODY);

            if (trim((string) $vuln['evidence']) !== '') {
                self::label($pdf, 'Bukti Pengujian');
                $pdf->codeBlock((string) $vuln['evidence']);
            }
            if (trim((string) $vuln['impact']) !== '') {
                self::label($pdf, 'Dampak');
                $pdf->paragraph((string) $vuln['impact'], null, 9.5, 0, self::BODY);
            }
            if (trim((string) $vuln['recommendation']) !== '') {
                self::label($pdf, 'Rekomendasi');
                $pdf->paragraph((string) $vuln['recommendation'], null, 9.5, 0, self::BODY);
            }

            $pdf->setY($pdf->y() + 6);
            $pdf->line($pdf->margin(), $pdf->y(), $pdf->width() - $pdf->margin(), $pdf->y(), self::LINE, 0.5);
        }
    }

    private static function drawMethodology(Pdf $pdf, array $report): void
    {
        $pdf->heading('5. Metodologi Pengujian');
        $pdf->setSize(10);
        $pdf->setLeading(1.55);
        $pdf->paragraph(trim((string) ($report['methodology'] ?? '')) !== '' ? (string) $report['methodology'] : 'Metodologi pengujian belum diisi pada laporan ini.', null, 10, 0, self::BODY);
    }

    private static function drawSignature(Pdf $pdf, array $report): void
    {
        $pdf->ensure(120);
        $pdf->setY($pdf->y() + 30);

        $m = $pdf->margin();
        $half = $pdf->contentWidth() / 2;
        $pdf->setFont('helvetica');
        $pdf->setSize(9.5);
        $pdf->text($m, $pdf->y(), 'Disusun oleh,', self::BODY);
        $pdf->text($m + $half + 20, $pdf->y(), 'Diperiksa oleh,', self::BODY);

        $pdf->setY($pdf->y() + 62);
        $pdf->line($m, $pdf->y(), $m + $half - 20, $pdf->y(), [0.059, 0.09, 0.165], 0.7);
        $pdf->line($m + $half + 20, $pdf->y(), $pdf->width() - $m, $pdf->y(), [0.059, 0.09, 0.165], 0.7);

        $pdf->setFont('helvetica', 'B');
        $pdf->text($m, $pdf->y() + 13, (string) ($report['author_name'] ?? '-'), self::INK);
        $pdf->text($m + $half + 20, $pdf->y() + 13, '(nama dan tanggal)', self::GRAY);

        $pdf->setFont('helvetica-italic');
        $pdf->setSize(8);
        $pdf->setY($pdf->y() + 34);
        $pdf->paragraph('Laporan ini dihasilkan otomatis oleh VulnTrack pada ' . format_date_long(date('Y-m-d H:i:s')) . '. Nilai CVSS dihitung dengan standar CVSS v3.1.', null, 8, 0, self::GRAY);
    }

    /** Judul kecil untuk bagian di dalam detail temuan; tidak terpisah dari isinya. */
    private static function label(Pdf $pdf, string $text): void
    {
        $pdf->ensure(30);
        $pdf->setY($pdf->y() + 3);
        $pdf->setFont('helvetica', 'B');
        $pdf->setSize(8.5);
        $pdf->paragraph(strtoupper($text), null, 8.5, 0, self::NAVY);
        $pdf->setFont('helvetica');
        $pdf->setY($pdf->y() - 2);
    }
}
