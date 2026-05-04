<?php
require_once '../config/database.php';

if (isLoggedIn()) {
    redirect(appUrl('pages/dashboard.php'));
}

$pageTitle = 'Login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Enter both username and password.';
    } else {
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password'])) {
                $error = 'Invalid username or password.';
            } elseif (($user['status'] ?? 'active') !== 'active') {
                $error = 'This account is inactive. Please contact an administrator.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                $update = $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
                $update->execute([$user['id']]);

                redirect(appUrl('pages/dashboard.php'));
            }
        } catch (PDOException $e) {
            error_log('Login Error: ' . $e->getMessage());
            $error = 'Login failed because the database is not ready or not imported yet.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo sanitize($pageTitle); ?> - <?php echo sanitize(SITE_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo appUrl('css/style.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-logo">
                <h1><i class="fas fa-hospital"></i> ApexCare HMS</h1>
                <p>Hospital operations, scheduling, and billing in one secure system.</p>
            </div>

            <?php include_once '../includes/flash.php'; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?php echo old('username'); ?>" placeholder="Enter your username" autocomplete="username" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-right-to-bracket"></i> Sign in
                </button>
            </form>

            <div class="credential-box">
                <strong>Demo credentials</strong><br>
                Admin: <code>admin / admin123</code><br>
                Doctor: <code>doctor / admin123</code><br>
                Staff: <code>staff / admin123</code>
            </div>
        </div>
    </div>

    <script src="<?php echo appUrl('js/main.js'); ?>"></script>
</body>
</html>
