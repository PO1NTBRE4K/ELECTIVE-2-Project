<?php
require_once __DIR__ . '/includes/auth.php';   // loads db.php ($conn) and blocks logged-out visitors

// Small gray avatar used when an employee has no photo.
$avatar = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E"
        . "%3Crect width='100' height='100' fill='%23FFFDF8'/%3E%3Ccircle cx='50' cy='38' r='20' fill='%23B4E4D6'/%3E"
        . "%3Cellipse cx='50' cy='95' rx='34' ry='30' fill='%23B4E4D6'/%3E%3C/svg%3E";

// Finds one employee (plus their user account, if any) by employee number.
function find_employee(mysqli $conn, string $no): ?array
{
    $st = $conn->prepare(
        "SELECT e.employee_number, e.first_name, e.middle_name, e.last_name, e.suffix,
                e.department, e.designation, e.picture_path,
                u.username, u.user_type, u.user_status
         FROM employees e
         LEFT JOIN users u ON u.employee_number = e.employee_number
         WHERE e.employee_number = ? LIMIT 1");
    $st->bind_param('s', $no);
    $st->execute();
    return $st->get_result()->fetch_assoc() ?: null;
}

// 1) AJAX lookup: user_account.php?lookup=EMP-0001 returns JSON for the JavaScript below.
if (isset($_GET['lookup'])) {
    header('Content-Type: application/json');
    $row = find_employee($conn, trim($_GET['lookup']));
    echo json_encode($row ? ['found' => true] + $row : ['found' => false]);
    exit;
}

// 2) Save / Delete handling.
$msg = '';
$msgType = 'error';
$emp = null;
$no = $username = $type = $status = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $no       = trim($_POST['employee_number'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $type     = $_POST['user_type'] ?? '';
    $status   = $_POST['user_status'] ?? '';
    $emp      = $no !== '' ? find_employee($conn, $no) : null;

    try {
        if ($no === '') {
            $msg = 'Employee Number is required.';
        } elseif (!$emp) {
            $msg = 'Employee not found';
        } elseif ($action === 'delete') {
            $st = $conn->prepare('DELETE FROM users WHERE employee_number = ?');
            $st->bind_param('s', $no);
            $st->execute();
            if ($st->affected_rows > 0) { $msg = 'User account deleted.'; $msgType = 'ok'; }
            else                        { $msg = 'This employee has no user account.'; }
        } else { // save
            $exists = $emp['username'] !== null;   // does this employee already have a users row?
            if ($username === '' || !in_array($type, ['Admin', 'User'], true)
                                 || !in_array($status, ['Active', 'Inactive'], true)) {
                $msg = 'Please fill in Username, User Type and User Status.';
            } elseif (!$exists && $password === '') {
                $msg = 'Password is required for a new account.';
            } elseif ($password !== $confirm) {
                $msg = 'Password and Confirm Password do not match.';
            } else {
                // Reject a username that belongs to a different employee's account.
                $st = $conn->prepare('SELECT 1 FROM users WHERE username = ? AND employee_number <> ?');
                $st->bind_param('ss', $username, $no);
                $st->execute();
                if ($st->get_result()->num_rows > 0) {
                    $msg = 'Username is already taken.';
                } elseif (!$exists) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $st = $conn->prepare('INSERT INTO users (employee_number, username, password_hash, user_type, user_status) VALUES (?,?,?,?,?)');
                    $st->bind_param('sssss', $no, $username, $hash, $type, $status);
                    $st->execute();
                    $msg = 'User account saved.'; $msgType = 'ok';
                } elseif ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $st = $conn->prepare('UPDATE users SET username=?, password_hash=?, user_type=?, user_status=? WHERE employee_number=?');
                    $st->bind_param('sssss', $username, $hash, $type, $status, $no);
                    $st->execute();
                    $msg = 'User account updated.'; $msgType = 'ok';
                } else { // blank password: keep the old hash
                    $st = $conn->prepare('UPDATE users SET username=?, user_type=?, user_status=? WHERE employee_number=?');
                    $st->bind_param('ssss', $username, $type, $status, $no);
                    $st->execute();
                    $msg = 'User account updated.'; $msgType = 'ok';
                }
            }
        }
    } catch (mysqli_sql_exception $e) {
        $msg = 'Database error. Nothing was saved.';   // also catches a duplicate-username race
        $msgType = 'error';
    }

    if ($msgType === 'ok') {            // success: show an empty form again
        $emp = null; $no = $username = $type = $status = '';
    }
}

$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User Account - SE-RI'S Choice</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
</head>
<body>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="ua-area">
        <h1 class="ua-title">User Account Information</h1>

        <div id="ua-msg" class="reg-msg reg-msg-<?= $h($msgType) ?>" <?= $msg === '' ? 'hidden' : '' ?>><?= $h($msg) ?></div>

        <form id="ua-form" method="post" action="user_account.php" autocomplete="off">
            <div class="ua-panel">
                <div class="ua-top">
                    <div class="ua-photo">
                        <img id="ua-photo" alt="Employee photo"
                             src="<?= $emp && $emp['picture_path'] ? $h($emp['picture_path']) : $h($avatar) ?>">
                    </div>
                    <div class="ua-row ua-cols-5">
                        <div class="ua-field"><label>First Name</label>
                            <input id="ua-first" readonly value="<?= $h($emp['first_name'] ?? '') ?>"></div>
                        <div class="ua-field"><label>Middle Name</label>
                            <input id="ua-middle" readonly value="<?= $h($emp['middle_name'] ?? '') ?>"></div>
                        <div class="ua-field"><label>Last Name</label>
                            <input id="ua-last" readonly value="<?= $h($emp['last_name'] ?? '') ?>"></div>
                        <div class="ua-field"><label>Suffix</label>
                            <input id="ua-suffix" readonly value="<?= $h($emp['suffix'] ?? '') ?>"></div>
                        <div class="ua-field"><label>Department</label>
                            <input id="ua-dept" readonly value="<?= $h($emp['department'] ?? '') ?>"></div>
                    </div>
                </div>

                <div class="ua-row ua-cols-4">
                    <div class="ua-field"><label>Designation</label>
                        <input id="ua-desig" readonly value="<?= $h($emp['designation'] ?? '') ?>"></div>
                    <div class="ua-field"><label for="username">Username</label>
                        <input id="username" name="username" maxlength="50" value="<?= $h($username) ?>"></div>
                    <div class="ua-field"><label for="password">Password</label>
                        <input id="password" name="password" type="password"></div>
                    <div></div>
                </div>

                <div class="ua-row ua-cols-4">
                    <div class="ua-field"><label for="confirm_password">Confirm Password</label>
                        <input id="confirm_password" name="confirm_password" type="password"></div>
                    <div class="ua-field"><label for="user_type">User Type</label>
                        <select id="user_type" name="user_type">
                            <option value=""></option>
                            <option value="Admin" <?= $type === 'Admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="User" <?= $type === 'User' ? 'selected' : '' ?>>User</option>
                        </select></div>
                    <div class="ua-field"><label for="user_status">User Status</label>
                        <select id="user_status" name="user_status">
                            <option value=""></option>
                            <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                            <option value="Inactive" <?= $status === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select></div>
                    <div class="ua-field"><label for="employee_number">Employee Number</label>
                        <div class="ua-search">
                            <input id="employee_number" name="employee_number" maxlength="20" value="<?= $h($no) ?>">
                            <button type="button" id="ua-search" class="ua-btn ua-btn-search">Search</button>
                        </div></div>
                </div>

                <div class="ua-actions">
                    <button type="submit" name="action" value="save" class="ua-btn ua-btn-save">Save</button>
                    <button type="submit" name="action" value="delete" class="ua-btn ua-btn-delete"
                            onclick="return confirm('Delete the user account for this employee?');">Delete</button>
                    <button type="button" id="ua-cancel" class="ua-btn ua-btn-cancel">Cancel</button>
                </div>
            </div>
        </form>
    </main>
</div>

<script>
const AVATAR = <?= json_encode($avatar) ?>;
const $ = id => document.getElementById(id);
const empFields = { first_name: 'ua-first', middle_name: 'ua-middle', last_name: 'ua-last',
                    suffix: 'ua-suffix', department: 'ua-dept', designation: 'ua-desig' };

function showMsg(text, type) {
    const box = $('ua-msg');
    box.textContent = text;                       // textContent: never interpreted as HTML
    box.className = 'reg-msg reg-msg-' + (type || 'error');
    box.hidden = text === '';
}

function clearEmployee() {                        // empties the read-only part and the photo
    Object.values(empFields).forEach(id => $(id).value = '');
    $('ua-photo').src = AVATAR;
}

async function lookup() {
    const no = $('employee_number').value.trim();
    if (no === '') { clearEmployee(); showMsg('Enter an Employee Number to search.', 'error'); return; }
    try {
        const res = await fetch('user_account.php?lookup=' + encodeURIComponent(no));
        const d = await res.json();
        if (!d.found) { clearEmployee(); showMsg('Employee not found', 'error'); return; }
        showMsg('');
        for (const [key, id] of Object.entries(empFields)) $(id).value = d[key] || '';
        $('ua-photo').src = d.picture_path || AVATAR;
        // Existing account (if any) is shown so Save can update it.
        $('username').value = d.username || '';
        $('user_type').value = d.user_type || '';
        $('user_status').value = d.user_status || '';
        $('password').value = $('confirm_password').value = '';
    } catch (e) {
        showMsg('Could not look up the employee. Try again.', 'error');
    }
}

$('ua-search').addEventListener('click', lookup);
$('employee_number').addEventListener('blur', () => {
    if ($('employee_number').value.trim() !== '') { lookup(); }   // auto-load only when something is typed
});
$('employee_number').addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); lookup(); }   // Enter loads the employee, not submit
});

$('ua-cancel').addEventListener('click', () => {
    ['username', 'password', 'confirm_password', 'user_type', 'user_status', 'employee_number']
        .forEach(id => $(id).value = '');
    clearEmployee();
    showMsg('');
});
</script>
</body>
</html>
