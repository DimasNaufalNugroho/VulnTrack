<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Kalkulator skor CVSS v3.1 (Base Metrics).
 * Rumus mengikuti dokumen resmi "CVSS v3.1 Specification Document" dari FIRST.
 *
 * Base = fungsi dari Exploitability dan Impact:
 *   ISS         = 1 - (1 - C) x (1 - I) x (1 - A)
 *   Impact      = 6.42 x ISS                                   (Scope Unchanged)
 *               = 7.52 x (ISS - 0.029) - 3.25 x (ISS - 0.02)^15 (Scope Changed)
 *   Exploit     = 8.22 x AV x AC x PR x UI
 *   Base        = Roundup(min(Impact + Exploit, 10))            (Scope Unchanged)
 *               = Roundup(min(1.08 x (Impact + Exploit), 10))   (Scope Changed)
 */
final class CvssCalculator
{
    public const PREFIX = 'CVSS:3.1';

    private const AV = ['N' => 0.85, 'A' => 0.62, 'L' => 0.55, 'P' => 0.20];
    private const AC = ['L' => 0.77, 'H' => 0.44];
    private const UI = ['N' => 0.85, 'R' => 0.62];
    private const CIA = ['H' => 0.56, 'L' => 0.22, 'N' => 0.00];
    private const PR_UNCHANGED = ['N' => 0.85, 'L' => 0.62, 'H' => 0.27];
    private const PR_CHANGED = ['N' => 0.85, 'L' => 0.68, 'H' => 0.50];
    private const KEYS = ['AV', 'AC', 'PR', 'UI', 'S', 'C', 'I', 'A'];

    /**
     * Ubah vektor CVSS menjadi array metrik. Mengembalikan null jika tidak valid.
     * Menerima "AV:N/AC:L/..." maupun "CVSS:3.1/AV:N/AC:L/...".
     */
    public static function parseVector(string $vector): ?array
    {
        $vector = strtoupper(trim($vector));
        if (str_starts_with($vector, self::PREFIX . '/')) {
            $vector = substr($vector, strlen(self::PREFIX) + 1);
        }

        $metrics = [];
        foreach (explode('/', $vector) as $part) {
            if ($part === '') {
                continue;
            }
            if (! preg_match('/^([A-Z]{1,2}):([A-Z])$/', $part, $m)) {
                return null;
            }
            [, $key, $value] = $m;
            if (! in_array($key, self::KEYS, true) || isset($metrics[$key])) {
                return null; // metrik tidak dikenal atau duplikat
            }
            $metrics[$key] = $value;
        }

        if (count($metrics) !== 8) {
            return null;
        }

        $prTable = $metrics['S'] === 'C' ? self::PR_CHANGED : self::PR_UNCHANGED;
        $valid = isset(self::AV[$metrics['AV']], self::AC[$metrics['AC']], self::UI[$metrics['UI']], $prTable[$metrics['PR']])
            && in_array($metrics['S'], ['U', 'C'], true)
            && isset(self::CIA[$metrics['C']], self::CIA[$metrics['I']], self::CIA[$metrics['A']]);

        return $valid ? $metrics : null;
    }

    /** Susun vektor baku dari array metrik. */
    public static function buildVector(array $metrics): string
    {
        $parts = [];
        foreach (self::KEYS as $key) {
            $parts[] = $key . ':' . $metrics[$key];
        }

        return self::PREFIX . '/' . implode('/', $parts);
    }

    /** Hitung skor dan detail lainnya dari sebuah vektor. */
    public static function calculate(string $vector): array
    {
        $m = self::parseVector($vector);
        if ($m === null) {
            throw new \InvalidArgumentException('Vektor CVSS v3.1 tidak valid: ' . $vector);
        }

        $iss = 1 - ((1 - self::CIA[$m['C']]) * (1 - self::CIA[$m['I']]) * (1 - self::CIA[$m['A']]));

        $impact = $m['S'] === 'C'
            ? 7.52 * ($iss - 0.029) - 3.25 * pow($iss - 0.02, 15)
            : 6.42 * $iss;
        $impact = max($impact, 0.0);

        $pr = $m['S'] === 'C' ? self::PR_CHANGED[$m['PR']] : self::PR_UNCHANGED[$m['PR']];
        $exploitability = 8.22 * self::AV[$m['AV']] * self::AC[$m['AC']] * $pr * self::UI[$m['UI']];

        if ($impact <= 0) {
            $score = 0.0;
        } elseif ($m['S'] === 'U') {
            $score = self::roundup(min($impact + $exploitability, 10));
        } else {
            $score = self::roundup(min(1.08 * ($impact + $exploitability), 10));
        }

        return [
            'score'         => $score,
            'severity'      => self::severityFromScore($score),
            'vector'        => self::buildVector($m),
            'metrics'       => $m,
            'impact'        => round($impact, 2),
            'exploitability' => round($exploitability, 2),
        ];
    }

    /**
     * Pembulatan ke atas CVSS v3.1 ke satu angka desimal (spec Appendix A).
     * Contoh: 3.0000001 -> 3.1, tetapi 3.0000000 -> 3.0.
     */
    public static function roundup(float $input): float
    {
        $intInput = (int) round($input * 100000);

        if ($intInput % 10000 === 0) {
            return $intInput / 100000;
        }

        return (floor($intInput / 10000) + 1) / 10;
    }

    /** Tingkat keparahan kualitatif sesuai CVSS v3.1 (0 = None, disimpan sebagai "info"). */
    public static function severityFromScore(float $score): string
    {
        if ($score <= 0.0) {
            return 'info';
        }
        if ($score < 4.0) {
            return 'low';
        }
        if ($score < 7.0) {
            return 'medium';
        }
        if ($score < 9.0) {
            return 'high';
        }

        return 'critical';
    }

    /**
     * Daftar metrik beserta pilihan nilai, label, dan penjelasan.
     * Dipakai untuk menggambar dropdown di form kerentanan dan kalkulator.
     */
    public static function metricOptions(): array
    {
        return [
            'AV' => ['label' => 'Attack Vector (AV)', 'values' => [
                'N' => ['label' => 'Network (N)', 'desc' => 'Dapat dieksploitasi dari jaringan (internet/intranet).'],
                'A' => ['label' => 'Adjacent (A)', 'desc' => 'Hanya dari jaringan yang berdekatan (Wi-Fi/segmen sama).'],
                'L' => ['label' => 'Local (L)', 'desc' => 'Perlu akses lokal ke sistem (mis. via aplikasi lain).'],
                'P' => ['label' => 'Physical (P)', 'desc' => 'Perlu akses fisik ke perangkat.'],
            ]],
            'AC' => ['label' => 'Attack Complexity (AC)', 'values' => [
                'L' => ['label' => 'Low (L)', 'desc' => 'Tidak ada syarat khusus; eksploitasi langsung berhasil.'],
                'H' => ['label' => 'High (H)', 'desc' => 'Perlu kondisi tertentu (race condition, knowledge tertentu, dll).'],
            ]],
            'PR' => ['label' => 'Privileges Required (PR)', 'values' => [
                'N' => ['label' => 'None (N)', 'desc' => 'Tidak butuh akun atau hak akses.'],
                'L' => ['label' => 'Low (L)', 'desc' => 'Butuh akun biasa (user biasa).'],
                'H' => ['label' => 'High (H)', 'desc' => 'Butuh hak administratif/khusus.'],
            ]],
            'UI' => ['label' => 'User Interaction (UI)', 'values' => [
                'N' => ['label' => 'None (N)', 'desc' => 'Dapat dieksploitasi tanpa campur tangan pengguna.'],
                'R' => ['label' => 'Required (R)', 'desc' => 'Butuh korban melakukan aksi (klik link, buka halaman).'],
            ]],
            'S'  => ['label' => 'Scope (S)', 'values' => [
                'U' => ['label' => 'Unchanged (U)', 'desc' => 'Dampak terbatas pada komponen yang rentan.'],
                'C' => ['label' => 'Changed (C)', 'desc' => 'Dampak meluas ke komponen lain di luar cakupan rentan.'],
            ]],
            'C'  => ['label' => 'Confidentiality (C)', 'values' => [
                'H' => ['label' => 'High (H)', 'desc' => 'Seluruh data dapat dibaca/dibocorkan.'],
                'L' => ['label' => 'Low (L)', 'desc' => 'Sebagian data dapat dibaca.'],
                'N' => ['label' => 'None (N)', 'desc' => 'Tidak ada dampak kerahasiaan.'],
            ]],
            'I'  => ['label' => 'Integrity (I)', 'values' => [
                'H' => ['label' => 'High (H)', 'desc' => 'Seluruh data dapat diubah/dimanipulasi.'],
                'L' => ['label' => 'Low (L)', 'desc' => 'Sebagian data dapat diubah.'],
                'N' => ['label' => 'None (N)', 'desc' => 'Tidak ada dampak integritas.'],
            ]],
            'A'  => ['label' => 'Availability (A)', 'values' => [
                'H' => ['label' => 'High (H)', 'desc' => 'Layanan bisa dibuat tidak tersedia total.'],
                'L' => ['label' => 'Low (L)', 'desc' => 'Kinerja menurun atau gangguan sebagian.'],
                'N' => ['label' => 'None (N)', 'desc' => 'Tidak ada dampak ketersediaan.'],
            ]],
        ];
    }

    /** Nama metrik singkat untuk tampilan, mis. ['AV' => 'Attack Vector', ...]. */
    public static function metricShortLabels(): array
    {
        return [
            'AV' => 'Attack Vector', 'AC' => 'Attack Complexity', 'PR' => 'Privileges Required',
            'UI' => 'User Interaction', 'S' => 'Scope', 'C' => 'Confidentiality',
            'I' => 'Integrity', 'A' => 'Availability',
        ];
    }

    /** Nama lengkap nilai metrik, mis. AV:N -> "Network". */
    public static function valueLabel(string $metric, string $value): string
    {
        $options = self::metricOptions();

        return $options[$metric]['values'][$value]['label'] ?? $value;
    }
}
