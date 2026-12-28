<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Chart;
use App\Core\Controller;
use App\Models\ActivityLog;
use App\Models\Report;
use App\Models\Target;
use App\Models\Vulnerability;

/** Dashboard: ringkasan statistik, grafik, aktivitas dan temuan terbaru. */
final class DashboardController extends Controller
{
    public function index(): void
    {
        $severity = Vulnerability::countBySeverity();   // ['critical' => 2, 'high' => 10, ...]
        $status = Vulnerability::countByStatus();       // ['open' => 12, 'in_progress' => 4, ...]
        $total = array_sum($severity);

        // Data diagram lingkaran: hanya tingkat dengan warna tetap.
        $donut = [];
        $colors = ['critical' => '#ef4444', 'high' => '#f97316', 'medium' => '#f59e0b', 'low' => '#22c55e', 'info' => '#22d3ee'];
        foreach ($colors as $level => $color) {
            $donut[] = ['key' => $level, 'label' => severity_label($level), 'value' => $severity[$level], 'color' => $color];
        }

        // Data diagram garis: 6 bulan terakhir, label bulan dalam bahasa Indonesia.
        $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $columns = [];
        foreach (Vulnerability::monthlyTrend(6) as $row) {
            $columns[] = ['label' => $months[(int) substr($row['ym'], 5, 2)], 'discovered' => $row['discovered'], 'fixed' => $row['fixed']];
        }
        $trendChart = Chart::line(
            $columns,
            [
                ['name' => 'Temuan baru', 'color' => '#8b5cf6', 'values' => array_column($columns, 'discovered')],
                ['name' => 'Diperbaiki', 'color' => '#22c55e', 'values' => array_column($columns, 'fixed')],
            ]
        );

        $owasp = Vulnerability::countByOwasp();

        view('dashboard/index', [
            'pageTitle'      => 'Dashboard',
            'severity'       => $severity,
            'vulnTotal'      => $total,
            'openCount'      => $status['open'] + $status['in_progress'],
            'openHighRisk'   => Vulnerability::countOpenHighRisk(),
            'fixedCount'     => $status['fixed'],
            'fixedRate'      => $total > 0 ? round($status['fixed'] / $total * 100) : 0,
            'targetCounts'   => Target::countByStatus(),
            'reportCount'    => Report::countAll(),
            'reportsMonth'   => Report::countThisMonth(),
            'avgScore'       => Vulnerability::averageScore(),
            'donutChart'     => Chart::donut($donut),
            'donutData'      => $donut,
            'trendChart'     => $trendChart,
            'owaspChart'     => Chart::hbars(array_map(static fn (array $row) => [
                'label' => $row['code'],
                'sub'   => $row['name'],
                'value' => $row['total'],
            ], $owasp), '#6366f1'),
            'owaspData'      => $owasp,
            'activities'     => ActivityLog::recent(8),
            'recentVulns'    => Vulnerability::recent(5),
            'topTargets'     => Target::topRisky(5),
            'user'           => $this->user,
        ]);
    }
}
