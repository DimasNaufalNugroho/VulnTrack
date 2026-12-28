<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Router sederhana: mencocokkan path request dengan daftar route di app/routes.php.
 * Parameter dalam URL ditulis seperti {id}, contoh: /targets/{id}/edit
 */
final class Router
{
    /** @var array<string, array<int, array{0: string, 1: string}>> */
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $path, string $handler): void
    {
        $this->routes['GET'][] = [$this->pattern($path), $handler];
    }

    public function post(string $path, string $handler): void
    {
        $this->routes['POST'][] = [$this->pattern($path), $handler];
    }

    /** Jalankan controller yang cocok, atau tampilkan 404/405. */
    public function dispatch(string $method, string $path): void
    {
        $path = '/' . trim($path, '/');
        $methodNotFound = false;

        foreach ($this->routes[$method] ?? [] as [$pattern, $handler]) {
            if (preg_match($pattern, $path, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY); // ambil parameter bernama saja
                $this->call($handler, $params);
                return;
            }
        }

        // Path ada tetapi metodenya berbeda (mis. dibuka dengan GET padahal route-nya POST).
        foreach ($this->routes as $verb => $routes) {
            foreach ($routes as [$pattern]) {
                if ($verb !== $method && preg_match($pattern, $path)) {
                    $methodNotFound = true;
                }
            }
        }

        http_response_code($methodNotFound ? 405 : 404);
        if (! Auth::check()) {
            redirect('/login');
        }
        view('errors/message', [
            'code'    => $methodNotFound ? 405 : 404,
            'title'   => $methodNotFound ? 'Metode Tidak Diizinkan' : 'Halaman Tidak Ditemukan',
            'message' => $methodNotFound
                ? 'Halaman ini hanya dapat diakses dengan metode tertentu.'
                : 'Halaman yang Anda buka tidak tersedia atau sudah dipindahkan.',
        ]);
    }

    private function pattern(string $path): string
    {
        // {id} -> angka saja, {slug} -> segmen apa pun selain garis miring.
        $pattern = preg_replace('#\{id\}#', '(?P<id>\d+)', $path);
        $pattern = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern);

        return '#^' . $pattern . '$#';
    }

    private function call(string $handler, array $params): void
    {
        [$shortName, $method] = explode('@', $handler, 2);
        $class = 'App\\Controllers\\' . $shortName;

        if (!class_exists($class) || !method_exists($class, $method)) {
            throw new \RuntimeException("Handler tidak ditemukan: $handler");
        }

        // Parameter angka (mis. {id}) dikirim sebagai int agar cocok dengan type hint controller.
        $params = array_map(static fn (string $value): int|string => ctype_digit($value) ? (int) $value : $value, $params);

        (new $class())->$method(...$params);
    }
}
