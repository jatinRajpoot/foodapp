<?php
require_once __DIR__ . '/../bootstrap.php';

use Backend\Database;
use Backend\SessionManager;

SessionManager::start();

if (SessionManager::user()) {
    header('Location: dashboard.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please provide both username and password.';
    } else {
        $stmt = Database::connection()->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            SessionManager::login($admin);
            header('Location: dashboard.php');
            exit;
        }

        $error = 'Invalid credentials, try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TastePoint Admin Login</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
<div class="login-screen">
    <div class="login-card">
        <h1>Welcome back</h1>
        <p>Sign in to manage TastePoint.</p>
        <?php if ($error): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="admin" required>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="••••••" required>
            <button type="submit" class="primary">Sign In</button>
        </form>
        <p style="font-size: 13px; color: #94a3b8; margin-top: 18px;">Default: admin / admin123</p>
    </div>
</div>
</body>
</html>
