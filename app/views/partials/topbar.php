<?php
use App\Core\Auth;

/**
 * Topbar: tombol menu (mobile), pencarian cepat, notifikasi aktivitas, dan menu profil.
 */
$user = Auth::user();
$notifications = \App\Models\ActivityLog::recent(6);
$pageLabel = trim(current_path(), '/');
$pageLabel = $pageLabel === '' ? 'Dashboard' : ucwords(str_replace(['/', '-'], ' / ', $pageLabel), ' /');
?>
<header class="topbar">
    <button class="icon-btn menu-toggle" id="menuToggle" type="button" aria-label="Buka menu" aria-controls="sidebar">
        <?= icon('menu') ?>
    </button>

    <form class="topbar-search" action="<?= url('/vulnerabilities') ?>" method="GET" role="search">
        <?= icon('search', 18) ?>
        <input type="search" name="q" placeholder="Cari kerentanan atau endpoint..." value="<?= e($_GET['q'] ?? '') ?>">
    </form>

    <div class="topbar-right">
        <div class="dropdown" data-dropdown>
            <button class="icon-btn" type="button" aria-label="Aktivitas terbaru" data-dropdown-toggle>
                <?= icon('bell') ?>
                <span class="pulse-dot" title="Ada aktivitas baru"></span>
            </button>
            <div class="dropdown-menu dropdown-notifications">
                <p class="dropdown-title">Aktivitas Terbaru</p>
                <ul class="activity-list compact">
                    <?php foreach ($notifications as $activity): ?>
                        <li>
                            <span class="activity-icon act-<?= e($activity['action']) ?>"><?= icon(activity_icon($activity['action']), 14) ?></span>
                            <span class="activity-text">
                                <?= e(str_limit($activity['description'], 64)) ?>
                                <small><?= e(time_ago($activity['created_at'])) ?></small>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a class="dropdown-footer" href="<?= url('/dashboard') ?>#activity">Lihat semua aktivitas</a>
            </div>
        </div>

        <div class="dropdown" data-dropdown>
            <button class="profile-btn" type="button" data-dropdown-toggle>
                <?= avatar_tag($user['name'], $user['avatar_color']) ?>
                <span class="profile-name">
                    <strong><?= e($user['name']) ?></strong>
                    <small><?= e($user['email']) ?></small>
                </span>
                <?= icon('chevron', 16) ?>
            </button>
            <div class="dropdown-menu dropdown-profile">
                <a href="<?= url('/profile') ?>"><?= icon('user', 16) ?> Profile Settings</a>
                <a href="<?= url('/cvss') ?>"><?= icon('calculator', 16) ?> CVSS Calculator</a>
                <hr>
                <form method="POST" action="<?= url('/logout') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="logout-btn"><?= icon('logout', 16) ?> Keluar</button>
                </form>
            </div>
        </div>
    </div>
</header>
