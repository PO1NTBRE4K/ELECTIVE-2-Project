<?php
require_once __DIR__ . '/includes/auth.php';   // logged-out visitors go to index.php; also loads $conn
$products   = require __DIR__ . '/includes/products.php';
$categories = ['utensils' => 'Utensils', 'bags' => 'LP Bags', 'perfumes' => 'Perfumes', 'lights' => 'Lights', 'shoes' => 'Shoes'];
$discounts  = ['Senior Citizen' => 0.30, 'With Disc. Card' => 0.20, 'Employee Disc.' => 0.15, 'No Discount' => 0.0];

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// ---- Save / Update (called by pos.js with fetch). Everything is re-checked here. ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $reply = function ($ok, $msg, $extra = []) {
        echo json_encode(array_merge(['ok' => $ok, 'message' => $msg], $extra));
        exit;
    };
    $action = $_POST['action'] ?? '';
    $name   = $_POST['name'] ?? '';
    $qty    = (int)($_POST['quantity'] ?? 0);
    $option = $_POST['option'] ?? '';
    $cash   = (float)($_POST['cash'] ?? 0);

    $price = null;                              // price comes from products.php, not from the browser
    foreach ($products as $list) {
        foreach ($list as $p) {
            if ($p['name'] === $name) { $price = (float)$p['price']; }
        }
    }
    if ($price === null)              { $reply(false, 'Product not found.'); }
    if ($qty < 1)                     { $reply(false, 'Quantity must be 1 or more.'); }
    if (!isset($discounts[$option]))  { $reply(false, 'Choose a discount option.'); }

    $sub  = round($price * $qty, 2);
    $disc = round($sub * $discounts[$option], 2);
    $net  = round($sub - $disc, 2);
    if (round($cash, 2) < $net)       { $reply(false, 'Cash given is less than the discounted total.'); }
    $change = round($cash - $net, 2);

    if ($action === 'save') {
        $stmt = $conn->prepare('INSERT INTO sales (product_name, quantity, product_price, discount_amount, discounted_amount, discount_option, cash_given, change_amount) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->bind_param('sidddsdd', $name, $qty, $price, $disc, $net, $option, $cash, $change);
        $stmt->execute();
        $id = $conn->insert_id;
        $reply(true, 'Sale saved. Sale ID: ' . $id, ['sale_id' => $id, 'change' => number_format($change, 2, '.', '')]);
    }
    if ($action === 'update') {
        $id = (int)($_POST['sale_id'] ?? 0);
        if ($id < 1) { $reply(false, 'Save a sale first.'); }
        $stmt = $conn->prepare('UPDATE sales SET product_name=?, quantity=?, product_price=?, discount_amount=?, discounted_amount=?, discount_option=?, cash_given=?, change_amount=? WHERE sale_id=?');
        $stmt->bind_param('sidddsddi', $name, $qty, $price, $disc, $net, $option, $cash, $change, $id);
        $stmt->execute();
        $reply(true, 'Sale updated. Sale ID: ' . $id, ['sale_id' => $id, 'change' => number_format($change, 2, '.', '')]);
    }
    $reply(false, 'Unknown action.');
}

// ---- Page ----
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>POS - SE-RI'S Choice</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="pos-area">
        <h1 class="page-title">SE-RI`S CHOICE STORE</h1>

        <div class="pos-find">
            <button type="button" class="pos-search-btn" id="btn-search">SEARCH</button>
            <input type="text" id="search" placeholder="Search product" autocomplete="off">
            <select id="category-select">
                <option value="">---select category---</option>
                <?php foreach ($categories as $key => $label): ?>
                    <option value="<?= h($key) ?>"<?= $key === 'utensils' ? ' selected' : '' ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php foreach ($categories as $key => $label): ?>
            <?php $list = $products[$key] ?? []; if (!$list) { continue; } ?>
            <section class="pos-group" data-cat="<?= h($key) ?>">
                <h2 class="pos-cat-heading"><?= h($label) ?></h2>
                <div class="pos-products">
                    <?php foreach ($list as $p): ?>
                        <button type="button" class="pos-item" data-cat="<?= h($key) ?>" data-name="<?= h($p['name']) ?>" data-price="<?= h(number_format($p['price'], 2, '.', '')) ?>">
                            <img src="<?= h($p['picture'] ?? $p['img'] ?? '') ?>" alt="<?= h($p['name']) ?>">
                            <span class="pos-item-name"><?= h($p['name']) ?></span>
                            <span class="pos-item-price">&#8369;<?= h(number_format($p['price'], 2)) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
        <p class="pos-empty" id="pos-hint">Select a category to see products.</p>
        <p class="pos-empty" id="pos-empty" hidden>No products found</p>

        <div class="pos-bottom">
            <section>
                <p class="pos-heading">Order Details:</p>
                <div class="pos-row"><label for="item-name">Name of an Item:</label><input type="text" id="item-name" class="pos-plain" readonly></div>
                <div class="pos-row"><label for="quantity">Quantity:</label><input type="text" id="quantity" value="1"></div>
                <div class="pos-row"><label for="price">Price:</label><input type="text" id="price" class="pos-plain" readonly></div>
                <div class="pos-row"><label for="discount-amount">Discount Amount:</label><input type="text" id="discount-amount" readonly></div>
                <div class="pos-row"><label for="discounted-amount">Discounted Amount:</label><input type="text" id="discounted-amount" readonly></div>
                <div class="pos-row"><label for="total-quantity">Total Quantity:</label><input type="text" id="total-quantity" readonly></div>
                <div class="pos-row"><label for="total-discount">Total Discount Given:</label><input type="text" id="total-discount" readonly></div>
                <div class="pos-row"><label for="total-discounted">Total Discounted Amount:</label><input type="text" id="total-discounted" readonly></div>
                <div class="pos-row"><label for="cash-given">Cash Given:</label><input type="text" id="cash-given"></div>
                <div class="pos-row"><label for="change">Change:</label><input type="text" id="change" readonly></div>
            </section>

            <section>
                <p class="pos-heading">Order Discount Options:</p>
                <div class="pos-disc">
                    <?php foreach ($discounts as $label => $rate): ?>
                        <label><input type="radio" name="discount" value="<?= h($label) ?>"> <?= h($label) ?> (<?= h((int)round($rate * 100)) ?>%)</label>
                    <?php endforeach; ?>
                </div>

                <div class="pos-actions">
                    <button type="button" class="pos-btn pos-btn-calc" id="btn-calc">CALCULATE CHANGE</button>
                    <button type="button" class="pos-btn pos-btn-new" id="btn-new">NEW</button>
                    <button type="button" class="pos-btn pos-btn-save" id="btn-save">SAVE</button>
                    <button type="button" class="pos-btn pos-btn-update" id="btn-update">UPDATE</button>
                </div>
                <div class="pos-msg" id="pos-msg"></div>

                <div class="pos-keypad">
                    <button type="button" class="pos-key pos-key-enter" data-key="ENTER">ENTER</button>
                    <button type="button" class="pos-key" data-key="/">/</button>
                    <button type="button" class="pos-key" data-key="*">*</button>
                    <button type="button" class="pos-key" data-key="-">-</button>
                    <button type="button" class="pos-key" data-key="7">7</button>
                    <button type="button" class="pos-key" data-key="8">8</button>
                    <button type="button" class="pos-key" data-key="9">9</button>
                    <button type="button" class="pos-key" data-key="4">4</button>
                    <button type="button" class="pos-key" data-key="5">5</button>
                    <button type="button" class="pos-key" data-key="6">6</button>
                    <button type="button" class="pos-key" data-key="1">1</button>
                    <button type="button" class="pos-key" data-key="2">2</button>
                    <button type="button" class="pos-key" data-key="3">3</button>
                    <button type="button" class="pos-key" data-key="0">0</button>
                    <button type="button" class="pos-key" data-key=".">.</button>
                    <button type="button" class="pos-key" data-key="+">+</button>
                </div>
            </section>
        </div>
    </main>
</div>
<script src="js/pos.js"></script>
</body>
</html>