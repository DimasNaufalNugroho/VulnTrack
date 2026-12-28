<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\CvssCalculator;

/**
 * Kalkulator CVSS v3.1.
 * Skor dihitung di browser setiap metrik diubah (cvss.js), tetapi halaman ini juga
 * menghitung ulang di server agar tetap berfungsi tanpa JavaScript dan bisa menerima
 * vektor dari halaman lain lewat ?vector=CVSS:3.1/...
 */
final class CvssController extends Controller
{
    /** Vektor awal halaman kalkulator (semua metrik dampak = None sehingga skornya 0.0). */
    private const DEFAULT_VECTOR = 'CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:N/A:N';

    private const METRICS = ['AV', 'AC', 'PR', 'UI', 'S', 'C', 'I', 'A'];

    public function index(): void
    {
        $this->render($this->vectorFrom($_GET, (string) ($_GET['vector'] ?? '')));
    }

    /** Form tanpa JavaScript mengirim pilihan metrik ke sini; hasilnya dirender ulang. */
    public function calculate(): void
    {
        $this->requirePost();
        Auth::verifyCsrf();

        $this->render($this->vectorFrom($_POST, (string) ($_POST['vector_text'] ?? '')));
    }

    // ------------------------------------------------------------ Internal

    private function render(string $vector): void
    {
        $result = CvssCalculator::calculate($vector);

        view('cvss/calculator', [
            'pageTitle'     => 'CVSS Calculator v3.1',
            'result'        => $result,
            'metrics'       => $result['metrics'],
            'defaultVector' => self::DEFAULT_VECTOR,
        ]);
    }

    /**
     * Tentukan vektor yang dipakai: teks yang ditempel pengguna, delapan metrik dari form,
     * atau vektor awal. Vektor yang tidak valid memunculkan pesan dan kembali ke nilai awal.
     */
    private function vectorFrom(array $source, string $pasted): string
    {
        $candidate = $pasted;

        if (trim($candidate) === '') {
            $candidate = (string) ($source['cvss_vector'] ?? '');
            $metrics = [];
            foreach (self::METRICS as $metric) {
                $value = strtoupper(trim((string) ($source[$metric] ?? '')));
                if ($value === '') {
                    $metrics = [];
                    break;
                }
                $metrics[$metric] = $value;
            }
            if (count($metrics) === 8) {
                $candidate = CvssCalculator::buildVector($metrics);
            }
        }

        if (trim($candidate) === '') {
            return self::DEFAULT_VECTOR;
        }

        try {
            return CvssCalculator::calculate($candidate)['vector'];
        } catch (\InvalidArgumentException) {
            flash('error', 'Vektor CVSS tidak valid. Gunakan format seperti ' . self::DEFAULT_VECTOR . '.');
            return self::DEFAULT_VECTOR;
        }
    }
}
