<?php
// Shared Admin menu, grouped into sections. Highlights the link of the page that is currently open.
$company = "SE-RI'S Choice";
$current = basename($_SERVER['PHP_SELF']);

// Simple line icons (24x24, drawn with the text colour).
$icons = [
    'home'     => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
    'user-add' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6.5 7-6.5s7 2.5 7 6.5"/><path d="M19 8v6M16 11h6"/>',
    'wallet'   => '<rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18"/><path d="M16 15h2"/><path d="M6 6V5a2 2 0 0 1 2-2h10"/>',
    'cart'     => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.5 12h12L22 7H6.2"/>',
    'key'      => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9"/><path d="m17 6 3 3"/><path d="m15 8 2 2"/>',
    'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.5c2.2.7 3.5 2.7 3.5 5.5"/>',
    'report'   => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5"/><path d="M9 13h7M9 17h5"/>',
    'chart'    => '<path d="M3 21h18"/><rect x="5" y="12" width="3" height="6"/><rect x="10.5" y="7" width="3" height="11"/><rect x="16" y="3" width="3" height="15"/>',
    'logout'   => '<path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h10"/>',
];

// Menu sections: section title => [file => [label, icon]]. A null title means no heading.
$sections = [
    null => [
        'admin.php' => ['Home', 'home'],
    ],
    'Terminals' => [
        'employee_register.php' => ['Employee Registration', 'user-add'],
        'payroll.php'           => ['Payroll', 'wallet'],
        'pos.php'               => ['POS', 'cart'],
        'user_account.php'      => ['User Account', 'key'],
    ],
    'Reports' => [
        'employee_report.php' => ['Employee Report', 'users'],
        'payroll_report.php'  => ['Payroll Report', 'report'],
        'pos_report.php'      => ['POS Sales Report', 'chart'],
    ],
];

$sbIcon = fn($name) => '<svg class="sidebar-icon" viewBox="0 0 24 24" aria-hidden="true">' . $icons[$name] . '</svg>';
$sbUser = $_SESSION['user'] ?? [];
$sbName = (string)($sbUser['username'] ?? 'User');
?>
<aside class="sidebar">
    <a class="sidebar-brand" href="admin.php">
        <img class="sidebar-logo" src="img/logo.svg" alt="" width="40" height="40">
        <span class="sidebar-brand-text">
            <span class="sidebar-brand-name"><?= htmlspecialchars($company) ?></span>
            <span class="sidebar-brand-sub">Management System</span>
        </span>
    </a>

    <nav class="sidebar-nav">
        <?php foreach ($sections as $title => $links): ?>
            <div class="sidebar-section">
                <?php if ($title): ?>
                    <div class="sidebar-section-title"><?= htmlspecialchars($title) ?></div>
                <?php endif; ?>
                <?php foreach ($links as $file => [$label, $icon]): ?>
                    <a href="<?= htmlspecialchars($file) ?>"
                       class="sidebar-link<?= $file === $current ? ' active' : '' ?>"
                       <?= $file === $current ? 'aria-current="page"' : '' ?>>
                        <?= $sbIcon($icon) ?><span><?= htmlspecialchars($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <span class="sidebar-avatar"><?= htmlspecialchars(strtoupper(substr($sbName, 0, 1))) ?></span>
            <span class="sidebar-user-text">
                <span class="sidebar-user-name"><?= htmlspecialchars($sbName) ?></span>
                <span class="sidebar-user-role"><?= htmlspecialchars((string)($sbUser['user_type'] ?? '')) ?></span>
            </span>
        </div>
        <a href="logout.php" class="sidebar-link sidebar-logout"><?= $sbIcon('logout') ?><span>Logout</span></a>
    </div>
</aside>
