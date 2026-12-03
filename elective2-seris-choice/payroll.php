<?php
require_once __DIR__ . '/includes/auth.php';   // also loads db.php -> $conn (mysqli) + session

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function num($key) { $v = $_POST[$key] ?? ''; return is_numeric($v) ? round((float)$v, 2) : 0.0; }
function isDate($s) { return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $s); }

// Number columns of the payroll table. The form inputs use these same names.
$cols = ['basic_rate', 'basic_hours', 'basic_income',
         'hon_rate', 'hon_hours', 'hon_income',
         'other_rate', 'other_hours', 'other_income',
         'gross_income', 'sss', 'philhealth', 'pagibig', 'income_tax',
         'sss_loan', 'pagibig_loan', 'savings_deposit', 'savings_loan', 'salary_loan', 'other_loans',
         'total_deductions', 'net_income'];

$action = $_POST['action'] ?? '';
$empNo  = trim($_POST['employee_number'] ?? '');
$emp    = null;
$msg    = '';
$msgOk  = false;

// Load the employee for Search, Save and Update.
if (in_array($action, ['search', 'save', 'update'], true)) {
    $stmt = $conn->prepare('SELECT * FROM employees WHERE employee_number = ?');
    $stmt->bind_param('s', $empNo);
    $stmt->execute();
    $emp = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$emp) { $msg = 'Not found'; }
}

// Save = INSERT, Update = UPDATE the row for this employee and paydate.
if ($emp && in_array($action, ['save', 'update'], true)) {
    $paydate = $_POST['paydate'] ?? '';
    if (!isDate($paydate)) {
        $msg = 'Please enter a valid paydate.';
    } else {
        $vals = array_map('num', $cols);
        if ($action === 'save') {
            $sql = 'INSERT INTO payroll (employee_number, paydate, ' . implode(', ', $cols) . ') VALUES (?, ?, '
                 . implode(', ', array_fill(0, count($cols), '?')) . ')';
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('ss' . str_repeat('d', count($cols)), $empNo, $paydate, ...$vals);
            $stmt->execute();
            $msg = $stmt->affected_rows > 0 ? 'Payroll saved.' : 'Could not save payroll.';
            $msgOk = $stmt->affected_rows > 0;
        } else {
            $sql = 'UPDATE payroll SET ' . implode('=?, ', $cols) . '=? WHERE employee_number = ? AND paydate = ?';
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(str_repeat('d', count($cols)) . 'ss', ...array_merge($vals, [$empNo, $paydate]));
            $stmt->execute();
            $msg = $stmt->affected_rows > 0 ? 'Payroll updated.' : 'No saved payroll for this employee and paydate, or nothing changed.';
            $msgOk = $stmt->affected_rows > 0;
        }
        $stmt->close();
    }
}

// Value helpers for the form (posted values stay in the boxes).
function pv($key) { return h($_POST[$key] ?? ''); }
function ev($emp, $key) { return h($emp[$key] ?? ''); }

// Editable fields: on Search take the employee's saved values.
$dependents = $action === 'search' && $emp ? ($emp['qualified_dependents'] ?? '') : ($_POST['qualified_dependents'] ?? '');
$paydateVal = $_POST['paydate'] ?? '';
if ($action === 'search' && $emp && isDate((string)($emp['paydate'] ?? ''))) { $paydateVal = $emp['paydate']; }

function readonlyField($label, $value) {
    echo '<div class="pay-row"><label>' . h($label) . '</label>'
       . '<input type="text" value="' . h($value) . '" readonly></div>';
}
function inputField($label, $name, $readonly = false) {
    echo '<div class="pay-row"><label for="' . $name . '">' . h($label) . '</label>'
       . '<input type="number" step="0.01" min="0" id="' . $name . '" name="' . $name . '" value="' . pv($name) . '"'
       . ($readonly ? ' readonly' : '') . '></div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payroll - SE-RI'S Choice</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="pay-area">
        <div class="pay-card">
            <h1 class="page-title">SE-RI`S CHOICE PAYROLL</h1>

            <?php if ($msg): ?>
                <div class="reg-msg <?= $msgOk ? 'reg-msg-ok' : 'reg-msg-error' ?>"><?= h($msg) ?></div>
            <?php endif; ?>
            <div class="reg-msg reg-msg-error" id="formula-warning" hidden>
                The payroll formula is not set yet. Regular deductions will show 0.00 until it is added to js/payroll.js.
            </div>

            <form method="post" action="payroll.php" id="payroll-form" autocomplete="off">
                <h2 class="pay-heading">EMPLOYEE BASIC INFO:</h2>
                <div class="pay-grid">
                    <div class="pay-col">
                        <div class="pay-photo">
                            <?php if ($emp && !empty($emp['picture_path'])): ?>
                                <img src="<?= h($emp['picture_path']) ?>" alt="Employee photo">
                            <?php else: ?>
                                <svg viewBox="0 0 100 100" aria-label="No photo">
                                    <rect width="100" height="100" fill="#e9e9e9"/>
                                    <circle cx="50" cy="38" r="20" fill="#777"/>
                                    <path d="M12 100c0-26 16-38 38-38s38 12 38 38z" fill="#777"/>
                                </svg>
                            <?php endif; ?>
                        </div>
                        <div class="pay-row">
                            <label for="employee_number">Employee Number:</label>
                            <input type="text" id="employee_number" name="employee_number" value="<?= h($empNo) ?>">
                        </div>
                        <div class="pay-row">
                            <label>Search Employee:</label>
                            <button type="submit" name="action" value="search" class="pay-btn pay-search">SEARCH</button>
                        </div>
                        <?php readonlyField('Department:', $emp['department'] ?? ''); ?>
                    </div>

                    <div class="pay-col">
                        <?php
                        readonlyField('Firstname:', $emp['first_name'] ?? '');
                        readonlyField('Middle Name:', $emp['middle_name'] ?? '');
                        readonlyField('Surname:', $emp['last_name'] ?? '');
                        readonlyField('Civil Status:', $emp['civil_status'] ?? '');
                        ?>
                        <div class="pay-row">
                            <label for="qualified_dependents">Qualified Dependents Status:</label>
                            <input type="text" id="qualified_dependents" name="qualified_dependents" value="<?= h($dependents) ?>">
                        </div>
                        <div class="pay-row">
                            <label for="paydate">Paydate:</label>
                            <input type="date" id="paydate" name="paydate" value="<?= h($paydateVal) ?>">
                        </div>
                        <?php
                        readonlyField('Employee Status:', $emp['employee_status'] ?? '');
                        readonlyField('Designation:', $emp['designation'] ?? '');
                        ?>
                    </div>
                </div>

                <div class="pay-grid">
                    <div class="pay-col">
                        <h2 class="pay-heading">BASIC INCOME:</h2>
                        <?php inputField('Rate / Hour:', 'basic_rate'); inputField('No. of Hours / Cut Off:', 'basic_hours'); inputField('Income / Cut Off:', 'basic_income', true); ?>

                        <h2 class="pay-heading">HONORARIUM INCOME:</h2>
                        <?php inputField('Rate / Hour:', 'hon_rate'); inputField('No. of Hours / Cut Off:', 'hon_hours'); inputField('Income / Cut Off:', 'hon_income', true); ?>

                        <h2 class="pay-heading">OTHER INCOME:</h2>
                        <?php inputField('Rate / Hour:', 'other_rate'); inputField('No. of Hours / Cut Off:', 'other_hours'); inputField('Income / Cut Off:', 'other_income', true); ?>

                        <h2 class="pay-heading">SUMMARY INCOME:</h2>
                        <?php inputField('GROSS INCOME:', 'gross_income', true); inputField('NET INCOME:', 'net_income', true); ?>
                    </div>

                    <div class="pay-col">
                        <h2 class="pay-heading">REGULAR DEDUCTIONS:</h2>
                        <?php
                        inputField('SSS Contribution:', 'sss', true);
                        inputField('PhilHealth Contribution:', 'philhealth', true);
                        inputField('Pagibig Contribution:', 'pagibig', true);
                        inputField('Income Tax Contribution:', 'income_tax', true);
                        ?>
                        <h2 class="pay-heading">OTHER DEDUCTIONS:</h2>
                        <?php
                        inputField('SSS Loan:', 'sss_loan');
                        inputField('Pagibig Loan:', 'pagibig_loan');
                        inputField('Faculty Savings Deposit:', 'savings_deposit');
                        inputField('Faculty Savings Loan:', 'savings_loan');
                        inputField('Salary Loan:', 'salary_loan');
                        inputField('Other Loans:', 'other_loans');
                        ?>
                        <h2 class="pay-heading">DEDUCTION SUMMARY:</h2>
                        <?php inputField('Total Deductions:', 'total_deductions', true); ?>

                        <div class="pay-actions">
                            <button type="button" id="btn-gross" class="pay-btn pay-blue">GROSS INCOME</button>
                            <button type="button" id="btn-net" class="pay-btn pay-blue">NET INCOME</button>
                            <button type="submit" name="action" value="save" class="pay-btn pay-teal">SAVE</button>
                            <button type="submit" name="action" value="update" class="pay-btn pay-teal">UPDATE</button>
                            <a href="payroll.php" class="pay-btn pay-new">NEW</a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>
</div>
<script src="js/payroll.js"></script>
</body>
</html>
