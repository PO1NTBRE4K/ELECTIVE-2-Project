<?php
// Company Employee's List: read-only report, searchable by Employee Number.
require_once __DIR__ . '/includes/auth.php';   // also loads db.php ($conn) and blocks logged-out visitors

$search = trim($_GET['employee_number'] ?? '');

$sql = "SELECT employee_number,
               CONCAT_WS(' ', first_name, NULLIF(middle_name, ''), last_name) AS employee_name,
               birth_date, qualified_dependents, civil_status,
               department, designation, employee_status
        FROM employees";

if ($search !== '') {
    $stmt = $conn->prepare($sql . " WHERE employee_number = ? ORDER BY employee_number");
    $stmt->bind_param('s', $search);
} else {
    $stmt = $conn->prepare($sql . " ORDER BY employee_number");
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Company Employee's List</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="rep-area">
        <h1 class="rep-title">Company Employee's List</h1>

        <form class="rep-search" method="get" action="employee_report.php">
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
                        <th>Date of Birth</th>
                        <th>Qual. Dependents</th>
                        <th>Civil Status</th>
                        <th>Department</th>
                        <th>Designation</th>
                        <th>Employee Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr class="rep-empty"><td colspan="8">No records found</td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td class="rep-nowrap"><?= htmlspecialchars((string)$r['employee_number']) ?></td>
                        <td><?= htmlspecialchars((string)$r['employee_name']) ?></td>
                        <td class="rep-nowrap"><?= htmlspecialchars((string)$r['birth_date']) ?></td>
                        <td><?= htmlspecialchars((string)$r['qualified_dependents']) ?></td>
                        <td><?= htmlspecialchars((string)$r['civil_status']) ?></td>
                        <td><?= htmlspecialchars((string)$r['department']) ?></td>
                        <td><?= htmlspecialchars((string)$r['designation']) ?></td>
                        <td><?= htmlspecialchars((string)$r['employee_status']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>
