<?php
require_once __DIR__ . '/includes/auth.php';   // login check (also loads db.php -> $conn)

// 1) Read the search box. Only digits are valid because sale_id is a number.
$search = trim($_GET['sale_id'] ?? '');
$rows   = [];

// 2) Prepared statement: filtered when the box has a value, full list when empty.
if ($search === '') {
    $stmt = $conn->prepare(
        'SELECT product_name, quantity, product_price, discount_amount, discounted_amount,
                discount_option, cash_given, change_amount, sale_id
         FROM sales ORDER BY sale_id ASC'
    );
} elseif (ctype_digit($search)) {
    $stmt = $conn->prepare(
        'SELECT product_name, quantity, product_price, discount_amount, discounted_amount,
                discount_option, cash_given, change_amount, sale_id
         FROM sales WHERE sale_id = ?'
    );
    $id = (int) $search;
    $stmt->bind_param('i', $id);
} else {
    $stmt = null;   // non-numeric text can never match a Sale ID -> "No records found"
}

if ($stmt) {
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Small helper: escape text safely for HTML.
function e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>POS Sales List - SE-RI'S Choice</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="rep-area">
        <h1 class="rep-title">POS Sales List</h1>

        <!-- Search: GET form, the only control on this page -->
        <form class="rep-search" method="get" action="pos_report.php">
            <label for="sale_id">Sale Id No.:</label>
            <input type="text" id="sale_id" name="sale_id" value="<?= e($search) ?>">
            <button type="submit">SEARCH</button>
        </form>

        <div class="rep-scroll">
            <table class="rep-table rep-table-pos">
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Quantity</th>
                        <th>Product Price</th>
                        <th>Discount Amount</th>
                        <th>Discounted Amount</th>
                        <th>Discount Option</th>
                        <th>Cash Given</th>
                        <th>Change</th>
                        <th>Sale ID</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr class="rep-empty"><td colspan="9">No records found</td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td><?= e($r['product_name']) ?></td>
                        <td><?= (int) $r['quantity'] ?></td>
                        <td><?= number_format((float) $r['product_price'], 2) ?></td>
                        <td><?= number_format((float) $r['discount_amount'], 2) ?></td>
                        <td><?= number_format((float) $r['discounted_amount'], 2) ?></td>
                        <td><?= e($r['discount_option']) ?></td>
                        <td><?= number_format((float) $r['cash_given'], 2) ?></td>
                        <td><?= number_format((float) $r['change_amount'], 2) ?></td>
                        <td><?= (int) $r['sale_id'] ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>
