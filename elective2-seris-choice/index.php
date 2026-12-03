<?php
require_once __DIR__ . '/includes/db.php';

// Already logged in? Go straight to the Admin page.
if (!empty($_SESSION['user'])) {
    header('Location: admin.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Enter your username and password.';
    } else {
        $stmt = $conn->prepare(
            'SELECT id, employee_number, username, password_hash, user_type, user_status
             FROM users WHERE username = ?'
        );
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Wrong username or password.';
        } elseif ($user['user_status'] !== 'Active') {
            $error = 'This account is inactive. Contact the administrator.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'              => $user['id'],
                'employee_number' => $user['employee_number'],
                'username'        => $user['username'],
                'user_type'       => $user['user_type'],
            ];
            header('Location: admin.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - SE-RI'S Choice</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
</head>
<body class="login-page">
    <main class="login-card">
        <img class="logo" src="img/logo.svg" alt="" width="72" height="72">
        <h1>SE-RI'S Choice</h1>

        <?php if ($error !== ''): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="post" action="index.php" autocomplete="off">
            <label for="username">Username</label>
            <input type="text" id="username" name="username"
                   value="<?= htmlspecialchars($username) ?>" required autofocus>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">Login</button>
        </form>
    </main>
</body>
</html>
