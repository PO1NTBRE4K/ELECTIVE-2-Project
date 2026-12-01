<?php
// Shared Admin menu. Highlights the link of the page that is currently open.
$company = "SE-RI'S Choice";
$current = basename($_SERVER['PHP_SELF']);
$links = [
    'admin.php'             => 'Home',
    'employee_register.php' => 'Employee Registration',
    'employee_report.php'   => 'Employee Report',
    'payroll.php'           => 'Payroll',
    'payroll_report.php'    => 'Payroll Report',
    'pos.php'               => 'POS',
    'pos_report.php'        => 'POS Sales Report',
    'user_account.php'      => 'User Account',
    'logout.php'            => 'Logout',
];
?>
<aside class="sidebar">
    <div class="sidebar-brand"><?= htmlspecialchars($company) ?></div>
    <nav class="sidebar-nav">
        <?php foreach ($links as $file => $label): ?>
            <a href="<?= htmlspecialchars($file) ?>"
               class="<?= $file === $current ? 'active' : '' ?>"><?= htmlspecialchars($label) ?></a>
        <?php endforeach; ?>
    </nav>
</aside>