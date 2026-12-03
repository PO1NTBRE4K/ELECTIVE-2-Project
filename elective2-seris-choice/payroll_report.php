<?php
require_once __DIR__ . '/includes/auth.php';   // also loads db.php; sends logged-out visitors to index.php

// 1. Read the search box (GET, so the result can be refreshed or bookmarked)
$search = trim($_GET['employee_number'] ?? '');

// 2. One SELECT: payroll joined with employees; WHERE is added only when the box has a value
$sql = "SELECT p.employee_number,
               CONCAT_WS(' ', e.first_name, NULLIF(e.middle_name, ''), e.last_name) AS employee_name,
               p.basic_income, p.hon_income, p.other_income,
               p.gross_income, p.total_deductions, p.net_income, p.paydate
        FROM payroll p
        JOIN employees e ON e.employee_number = p.employee_number";
if ($search !== '') {
    $sql .= " WHERE p.employee_number = ?";
}
$sql .= " ORDER BY p.paydate DESC, p.id DESC";

$stmt = $conn->prepare($sql);
if ($search !== '') {
    $stmt->bind_param('s', $search);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Small helper: money with 2 decimals
function money($v) { return number_format((float)$v, 2); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Employee's Payroll List</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="rep-area">
        <h1 class="rep-title">Employee's Payroll List</h1>

        <form class="rep-search" method="get" action="payroll_report.php">
            <label for="employee_number">Employee Number:</label>
            <input type="text" id="employee_number" name="employee_number"
                   value="<?= htmlspecialchars($search) ?>">
            <button type="submit">SEARCH</button>
        </form>

        <div class="rep-scroll">
            <table class="rep-table">
                <thead>
                    <tr>
                        <th>Employee Number</th>
                        <th>Employee Name</th>
                        <th>Basic Income</th>
                        <th>Honorarium Income</th>
                        <th>Other Income</th>
                        <th>Gross Income</th>
                        <th>Total Deduction</th>
                        <th>Net Income</th>
                        <th>Paydate</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr class="rep-empty"><td colspan="9">No records found</td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['employee_number']) ?></td>
                        <td><?= htmlspecialchars($r['employee_name']) ?></td>
                        <td><?= money($r['basic_income']) ?></td>
                        <td><?= money($r['hon_income']) ?></td>
                        <td><?= money($r['other_income']) ?></td>
                        <td><?= money($r['gross_income']) ?></td>
                        <td><?= money($r['total_deductions']) ?></td>
                        <td><?= money($r['net_income']) ?></td>
                        <td><?= htmlspecialchars((string)$r['paydate']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>