<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\ActivityLog;
use App\Models\Target;
use App\Models\Vulnerability;

/** Target Management: kelola aplikasi web yang menjadi objek pengujian. */
final class TargetController extends Controller
{
    private const PER_PAGE = 8;

    /** Daftar target dengan pencarian, filter, urutan, dan paginasi. */
    public function index(): void
    {
        $filters = $this->filters();
        $result = Target::paginate($filters, self::PER_PAGE);

        view('targets/index', [
            'pageTitle'  => 'Target Management',
            'targets'    => $result['items'],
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
        view('targets/create', ['pageTitle' => 'Tambah Target']);
    }

    public function store(): void
    {
        $this->requirePost();
        Auth::verifyCsrf();

        $data = post_input(['name', 'url', 'environment', 'status', 'description']);
        if ($errors = $this->validate($data)) {
            redirect_back_with_errors('/targets/create', $errors, $data);
        }

        $data['user_id'] = Auth::id();
        $id = Target::create($data);

        ActivityLog::log('create', 'target', $id, 'Menambahkan target "' . $data['name'] . '"');
        flash('success', 'Target "' . $data['name'] . '" berhasil ditambahkan.');

        redirect('/targets/' . $id);
    }

    /** Halaman detail target beserta daftar kerentanannya. */
    public function show(int $id): void
    {
        $target = Target::find($id);
        if ($target === null) {
            $this->abortNotFound('Target');
        }

        view('targets/show', [
            'pageTitle' => $target['name'],
            'target'    => $target,
            'stats'     => Target::vulnerabilityStats($id),
            'vulns'     => Vulnerability::forTarget($id),
        ]);
    }

    public function edit(int $id): void
    {
        $target = Target::find($id);
        if ($target === null) {
            $this->abortNotFound('Target');
        }

        view('targets/edit', ['pageTitle' => 'Ubah Target', 'target' => $target]);
    }

    public function update(int $id): void
    {
        $this->requirePost();
        Auth::verifyCsrf();

        $target = Target::find($id);
        if ($target === null) {
            $this->abortNotFound('Target');
        }

        $data = post_input(['name', 'url', 'environment', 'status', 'description']);
        if ($errors = $this->validate($data)) {
            redirect_back_with_errors('/targets/' . $id . '/edit', $errors, $data);
        }

        Target::update($id, $data);

        ActivityLog::log('update', 'target', $id, 'Mengubah target "' . $data['name'] . '"');
        flash('success', 'Target berhasil diperbarui.');

        redirect('/targets/' . $id);
    }

    public function destroy(int $id): void
    {
        $this->requirePost();
        Auth::verifyCsrf();

        $target = Target::find($id);
        if ($target === null) {
            $this->abortNotFound('Target');
        }

        Target::delete($id);

        ActivityLog::log('delete', 'target', $id, 'Menghapus target "' . $target['name'] . '"');
        flash('success', 'Target "' . $target['name'] . '" beserta kerentanan dan laporannya telah dihapus.');

        redirect('/targets');
    }

    /** Filter dari query string; nilai tidak valid diabaikan oleh model. */
    private function filters(): array
    {
        return [
            'q'           => trim((string) ($_GET['q'] ?? '')),
            'environment' => (string) ($_GET['environment'] ?? ''),
            'status'      => (string) ($_GET['status'] ?? ''),
            'sort'        => (string) ($_GET['sort'] ?? 'newest'),
            'page'        => max(1, (int) ($_GET['page'] ?? 1)),
        ];
    }

    /** Aturan validasi form target (sama untuk tambah dan ubah). */
    private function validate(array $data): array
    {
        $validator = new Validator($data, [
            'name'        => 'required|max:120',
            'url'         => 'required|url|max:255',
            'environment' => 'required|in:production,staging,development',
            'status'      => 'required|in:active,archived',
            'description' => 'max:2000',
        ], [
            'url.url' => 'Format URL tidak valid. Gunakan awalan http:// atau https://, misalnya https://app.contoh.com',
        ]);
        $validator->validate();

        return $validator->errors();
    }
}
