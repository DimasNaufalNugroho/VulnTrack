<?php
/**
 * Sidebar navigasi. Item aktif ditentukan oleh is_active().
 */
$menu = [
    ['href' => '/dashboard', 'icon' => 'dashboard', 'label' => 'Dashboard'],
    ['href' => '/targets', 'icon' => 'target', 'label' => 'Target Management'],
    ['href' => '/vulnerabilities', 'icon' => 'bug', 'label' => 'Vulnerabilities'],
    ['href' => '/cvss', 'icon' => 'calculator', 'label' => 'CVSS Calculator'],
    ['href' => '/reports', 'icon' => 'report', 'label' => 'Security Reports'],
];
$statusCounts = \App\Models\Vulnerability::countByStatus();
$countBadge = $statusCounts['open'] + $statusCounts['in_progress'];
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= url('/dashboard') ?>">
        <span class="brand-mark"><?= icon('shield', 22) ?></span>
        <span class="brand-text">
            <strong>Vuln<span>Track</span></strong>
            <small>Vulnerability Management</small>
        </span>
    </a>

    <nav class="nav" aria-label="Navigasi utama">
        <p class="nav-title">Menu Utama</p>
        <?php foreach ($menu as $item): ?>
            <a class="nav-link<?= is_active(trim($item['href'], '/')) ? ' active' : '' ?>" href="<?= url($item['href']) ?>">
                <?= icon($item['icon']) ?>
                <span><?= e($item['label']) ?></span>
                <?php if ($item['href'] === '/vulnerabilities' && $countBadge > 0): ?>
                    <span class="nav-badge"><?= $countBadge ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>

        <p class="nav-title">Akun</p>
        <a class="nav-link<?= is_active('profile') ? ' active' : '' ?>" href="<?= url('/profile') ?>">
            <?= icon('settings') ?>
            <span>Profile Settings</span>
        </a>
    </nav>

    <div class="sidebar-foot">
        <div class="risk-card">
            <p class="risk-card-title">Skor Risiko Aplikasi</p>
            <?php $avgScore = \App\Models\Vulnerability::averageScore(); ?>
            <p class="risk-card-score"><?= number_format($avgScore, 1) ?><small>/10</small></p>
            <div class="risk-bar"><span style="width:<?= (int) round($avgScore * 10) ?>%"></span></div>
            <p class="risk-card-note">Rata-rata CVSS seluruh temuan</p>
        </div>
    </div>
</aside>
