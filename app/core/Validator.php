<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\CvssCalculator;

/**
 * Validasi input di sisi server.
 *
 * Contoh pemakaian:
 *   $v = new Validator($_POST, [
 *       'name' => 'required|min:3|max:120',
 *       'url'  => 'required|url',
 *   ]);
 *   if (! $v->validate()) { $v->errors(); }   // ['name' => 'Nama minimal 3 karakter.']
 *
 * Aturan: required, min:n, max:n, email, url, integer, numeric, in:a,b,c,
 *         date, exists:tabel,kolom, unique:tabel,kolom,id_diabaikan, confirmed, cvss
 */
final class Validator
{
    private array $errors = [];

    /** Nama field -> label Indonesia untuk pesan error. */
    private const LABELS = [
        'name' => 'Nama', 'username' => 'Username', 'email' => 'Email', 'password' => 'Kata sandi',
        'password_confirmation' => 'Konfirmasi kata sandi', 'current_password' => 'Kata sandi saat ini',
        'new_password' => 'Kata sandi baru', 'title' => 'Judul', 'url' => 'URL target',
        'description' => 'Deskripsi', 'environment' => 'Environment', 'status' => 'Status',
        'target_id' => 'Target', 'owasp_category_id' => 'Kategori OWASP', 'endpoint' => 'Endpoint',
        'http_method' => 'Metode HTTP', 'cvss_vector' => 'Vektor CVSS', 'evidence' => 'Bukti pengujian',
        'impact' => 'Dampak', 'recommendation' => 'Rekomendasi', 'discovered_at' => 'Tanggal ditemukan',
        'fixed_at' => 'Tanggal perbaikan', 'summary' => 'Ringkasan eksekutif', 'methodology' => 'Metodologi',
        'period_start' => 'Tanggal mulai', 'period_end' => 'Tanggal selesai', 'report_type' => 'Jenis laporan',
        'identifier' => 'Username atau email', 'avatar_color' => 'Warna avatar',
    ];

    public function __construct(private readonly array $data, private readonly array $rules, private readonly array $messages = [])
    {
    }

    public function validate(): bool
    {
        $this->errors = [];

        foreach ($this->rules as $field => $ruleList) {
            $value = $this->data[$field] ?? null;
            $label = self::LABELS[$field] ?? ucfirst(str_replace(['_', '.'], ' ', $field));

            foreach (explode('|', $ruleList) as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

                // Field opsional yang kosong dilewati (kecuali aturan required).
                if ($name !== 'required' && $this->isEmpty($value)) {
                    continue;
                }

                if (! $this->passes($name, $value, $param, $field)) {
                    $this->errors[$field] = $this->messages[$field . '.' . $name] ?? $this->message($name, $label, $param);
                    break; // satu pesan error per field sudah cukup
                }
            }
        }

        return $this->errors === [];
    }

    /** Satu pesan error per field: ['field' => 'pesan']. */
    public function errors(): array
    {
        return $this->errors;
    }

    private function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || (is_array($value) && $value === []);
    }

    private function passes(string $rule, mixed $value, ?string $param, string $field): bool
    {
        switch ($rule) {
            case 'required':
                return ! $this->isEmpty($value);
            case 'min':
                return mb_strlen((string) $value) >= (int) $param;
            case 'max':
                return mb_strlen((string) $value) <= (int) $param;
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
            case 'url':
                return $this->isHttpUrl((string) $value);
            case 'integer':
                return filter_var($value, FILTER_VALIDATE_INT) !== false;
            case 'numeric':
                return is_numeric($value);
            case 'in':
                return in_array($value, explode(',', (string) $param), true);
            case 'date':
                $date = \DateTime::createFromFormat('Y-m-d', (string) $value);
                return $date !== false && $date->format('Y-m-d') === $value;
            case 'confirmed':
                return $value === ($this->data[$field . '_confirmation'] ?? null);
            case 'exists':
                [$table, $column] = explode(',', (string) $param);
                $stmt = Database::pdo()->prepare("SELECT COUNT(*) FROM `$table` WHERE `$column` = :value");
                $stmt->execute(['value' => $value]);
                return (int) $stmt->fetchColumn() > 0;
            case 'unique':
                [$table, $column, $ignore] = array_pad(explode(',', (string) $param), 3, null);
                $sql = "SELECT COUNT(*) FROM `$table` WHERE `$column` = :value";
                $bindings = ['value' => $value];
                if ($ignore !== null && (int) $ignore > 0) {
                    $sql .= ' AND id <> :ignore';
                    $bindings['ignore'] = (int) $ignore;
                }
                $stmt = Database::pdo()->prepare($sql);
                $stmt->execute($bindings);
                return (int) $stmt->fetchColumn() === 0;
            case 'cvss':
                return CvssCalculator::parseVector((string) $value) !== null;
            case 'after_or_equal':
                // Bandingkan sebagai tanggal Y-m-d; dilewati bila salah satu belum diisi.
                $other = (string) ($this->data[(string) $param] ?? '');
                if ($other === '') {
                    return true;
                }

                return \DateTime::createFromFormat('Y-m-d', (string) $value) >= \DateTime::createFromFormat('Y-m-d', $other);
        }

        throw new \InvalidArgumentException('Aturan validasi tidak dikenal: ' . $rule);
    }

    /** URL valid harus memakai skema http atau https (menolak javascript:, data:, dll). */
    private function isHttpUrl(string $value): bool
    {
        $parts = parse_url($value);

        return $parts !== false
            && isset($parts['scheme'], $parts['host'])
            && in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            && filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    /** Teks error default per aturan; $label sudah berupa nama kolom dalam bahasa Indonesia. */
    private function message(string $rule, string $label, ?string $param): string
    {
        return match ($rule) {
            'required'  => "$label wajib diisi.",
            'min'       => "$label minimal $param karakter.",
            'max'       => "$label maksimal $param karakter.",
            'email'     => "Format $label tidak valid.",
            'url'       => "$label harus berupa URL lengkap yang diawali http:// atau https://.",
            'integer'   => "$label harus berupa angka.",
            'numeric'   => "$label harus berupa angka.",
            'in'        => "$label tidak valid.",
            'date'      => "$label harus berupa tanggal (YYYY-MM-DD).",
            'confirmed' => "Konfirmasi $label tidak sama.",
            'exists'    => "$label yang dipilih tidak ditemukan.",
            'unique'    => "$label sudah digunakan.",
            'cvss'      => "$label tidak valid menurut CVSS v3.1.",
            'after_or_equal' => "$label tidak boleh lebih awal dari " . strtolower((string) (self::LABELS[(string) $param] ?? $param)) . '.',
            default     => "$label tidak valid.",
        };
    }
}
