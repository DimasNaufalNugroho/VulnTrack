<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ReportPdf;
use App\Core\Validator;
use App\Models\ActivityLog;
use App\Models\Report;
use App\Models\Target;
use App\Models\Vulnerability;

/**
 * Security Reports: laporan pengujian keamanan per target.
 * Laporan memuat seluruh temuan target saat itu dan dapat diunduh sebagai PDF
 * (dibuat di server oleh App\Core\ReportPdf) atau dicetak lewat browser.
 */
final class ReportController extends Controller
{
    private const PER_PAGE = 8;

    private const FORM_KEYS = ['title', 'report_type', 'target_id', 'period_start', 'period_end', 'summary', 'methodology'];

    public function index(): void
    {
        $filters = $this->filters();
        $result = Report::paginate($filters, self::PER_PAGE);

        view('reports/index', [
            'pageTitle'  => 'Security Reports',
            'reports'    => $result['items'],
            'filters'    => $filters,
            'pagination' => [
                'total'    => $result['total'],
                'perPage'  => self::PER_PAGE,
                'current'  => $filters['page'],
                'lastPage' => max(1, (int) ceil($result['total'] / self::PER_PAGE)),
            ],
        ]);
    }

    public function create(): void
    {
        $targetId = ctype_digit((string) ($_GET['target_id'] ?? '')) ? (int) $_GET['target_id'] : '';

        view('reports/create', [
            'pageTitle' => 'Buat Laporan',
            'report'    => [
                'target_id'     => $targetId,
                'report_type'   => 'penetration_test',
                'period_start'  => date('Y-m-01'),
                'period_end'    => date('Y-m-d'),
            ],
            'targets'   => Target::options(),
        ]);
    }

    public function store(): void
    {
        $this->requirePost();
        Auth::verifyCsrf();

        $data = post_input(self::FORM_KEYS);
        if ($errors = $this->validate($data)) {
            redirect_back_with_errors('/reports/create', $errors, $data);
        }

        $id = Report::create($data + ['user_id' => Auth::id()]);

        ActivityLog::log('create', 'report', $id, 'Membuat laporan "' . $data['title'] . '"');
        flash('success', 'Laporan ' . Report::find($id)['report_no'] . ' berhasil dibuat.');

        redirect('/reports/' . $id);
    }

    public function show(int $id): void
    {
        [$report, $stats, $findings] = $this->reportData($id);

        view('reports/show', [
            'pageTitle' => 'Laporan ' . $report['report_no'],
            'report'    => $report,
            'stats'     => $stats,
            'findings'  => $findings,
        ]);
    }

    /** Unduh laporan sebagai berkas PDF yang dibuat di server. */
    public function exportPdf(int $id): void
    {
        [$report, $stats, $findings] = $this->reportData($id);

        $pdf = ReportPdf::build($report, $stats, $findings);

        ActivityLog::log('export', 'report', $id, 'Mengunduh PDF laporan ' . $report['report_no']);

        $filename = $report['report_no'] . '-' . preg_replace('/[^A-Za-z0-9]+/', '-', $report['target_name']) . '.pdf';

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('X-Content-Type-Options: nosniff');

        echo $pdf;
        exit;
    }

    public function edit(int $id): void
    {
        $report = Report::find($id);
        if ($report === null) {
            $this->abortNotFound('Laporan');
        }

        view('reports/edit', ['pageTitle' => 'Ubah Laporan', 'report' => $report, 'targets' => Target::options()]);
    }

    public function update(int $id): void
    {
        $this->requirePost();
        Auth::verifyCsrf();

        $report = Report::find($id);
        if ($report === null) {
            $this->abortNotFound('Laporan');
        }

        $data = post_input(self::FORM_KEYS);
        if ($errors = $this->validate($data)) {
            redirect_back_with_errors('/reports/' . $id . '/edit', $errors, $data);
        }

        // Pada perubahan data, target tetap dikirim dari form sebagai input tersembunyi dan dipertahankan.
        Report::update($id, $data);

        ActivityLog::log('update', 'report', $id, 'Mengubah laporan "' . $data['title'] . '"');
        flash('success', 'Laporan berhasil diperbarui.');

        redirect('/reports/' . $id);
    }

    public function destroy(int $id): void
    {
        $this->requirePost();
        Auth::verifyCsrf();

        $report = Report::find($id);
        if ($report === null) {
            $this->abortNotFound('Laporan');
        }

        Report::delete($id);

        ActivityLog::log('delete', 'report', $id, 'Menghapus laporan "' . $report['report_no'] . '"');
        flash('success', 'Laporan ' . $report['report_no'] . ' telah dihapus.');

        redirect('/reports');
    }

    // ------------------------------------------------------------ Internal

    /** Data yang dipakai halaman lihat dan ekspor PDF: laporan, statistik target, dan daftar temuan. */
    private function reportData(int $id): array
    {
        $report = Report::find($id);
        if ($report === null) {
            $this->abortNotFound('Laporan');
        }

        return [$report, Target::vulnerabilityStats((int) $report['target_id']), Vulnerability::forTarget((int) $report['target_id'])];
    }

    private function filters(): array
    {
        return [
            'q'    => trim((string) ($_GET['q'] ?? '')),
            'type' => (string) ($_GET['type'] ?? ''),
            'page' => max(1, (int) ($_GET['page'] ?? 1)),
        ];
    }

    /** Aturan validasi form laporan (sama untuk tambah dan ubah). */
    private function validate(array $data): array
    {
        $validator = new Validator($data, [
            'title'        => 'required|max:160',
            'report_type'  => 'required|in:' . implode(',', Report::TYPES),
            'target_id'    => 'required|integer|exists:targets,id',
            'period_start' => 'date',
            'period_end'   => 'date|after_or_equal:period_start',
            'summary'      => 'required|max:5000',
            'methodology'  => 'max:10000',
        ], [
            'period_end.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);
        $validator->validate();

        return $validator->errors();
    }
}
