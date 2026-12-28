<?php
declare(strict_types=1);

/**
 * Daftar route VulnTrack.
 * Format: $router->get('/path/{id}', 'NamaController@metode')
 * Form HTML hanya mendukung GET dan POST, sehingga aksi ubah/hapus juga memakai POST.
 */

use App\Core\Router;

$router = new Router();

// ---------------------------------------------------------------- Autentikasi
$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->post('/logout', 'AuthController@logout');

// ---------------------------------------------------------------- Dashboard
$router->get('/', 'DashboardController@index');
$router->get('/dashboard', 'DashboardController@index');

// ---------------------------------------------------------------- Target Management
$router->get('/targets', 'TargetController@index');
$router->get('/targets/create', 'TargetController@create');
$router->post('/targets', 'TargetController@store');
$router->get('/targets/{id}', 'TargetController@show');
$router->get('/targets/{id}/edit', 'TargetController@edit');
$router->post('/targets/{id}', 'TargetController@update');
$router->post('/targets/{id}/delete', 'TargetController@destroy');

// ---------------------------------------------------------------- Vulnerability Management
$router->get('/vulnerabilities', 'VulnerabilityController@index');
$router->get('/vulnerabilities/create', 'VulnerabilityController@create');
$router->post('/vulnerabilities', 'VulnerabilityController@store');
$router->get('/vulnerabilities/{id}', 'VulnerabilityController@show');
$router->get('/vulnerabilities/{id}/edit', 'VulnerabilityController@edit');
$router->post('/vulnerabilities/{id}', 'VulnerabilityController@update');
$router->post('/vulnerabilities/{id}/delete', 'VulnerabilityController@destroy');
$router->post('/vulnerabilities/{id}/status', 'VulnerabilityController@updateStatus');

// ---------------------------------------------------------------- CVSS Calculator v3.1
$router->get('/cvss', 'CvssController@index');
$router->post('/cvss', 'CvssController@calculate');

// ---------------------------------------------------------------- Security Reports
$router->get('/reports', 'ReportController@index');
$router->get('/reports/create', 'ReportController@create');
$router->post('/reports', 'ReportController@store');
$router->get('/reports/{id}', 'ReportController@show');
$router->get('/reports/{id}/edit', 'ReportController@edit');
$router->post('/reports/{id}', 'ReportController@update');
$router->get('/reports/{id}/pdf', 'ReportController@exportPdf');
$router->post('/reports/{id}/delete', 'ReportController@destroy');

// ---------------------------------------------------------------- Profile Settings
$router->get('/profile', 'ProfileController@index');
$router->post('/profile', 'ProfileController@update');
$router->post('/profile/password', 'ProfileController@updatePassword');

return $router;
