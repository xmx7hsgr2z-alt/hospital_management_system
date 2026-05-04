<?php
require_once '../../config/database.php';

requireLogin('admin');

$userId = $_GET['id'] ?? '';
if (!ctype_digit($userId)) {
    redirectWithFlash(appUrl('pages/users/'), 'warning', 'Invalid user selected.');
}

$pageTitle = 'Edit User';
$pageSubtitle = 'Update access details, role, and password';

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        redirectWithFlash(appUrl('pages/users/'), 'warning', 'User account not found.');
    }
} catch (PDOException $e) {
    error_log('User Fetch Error: ' . $e->getMessage());
    redirectWithFlash(appUrl('pages/users/'), 'danger', 'User account could not be loaded.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $fullName = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $role = sanitize($_POST['role'] ?? 'staff');
    $status = sanitize($_POST['status'] ?? 'active');
    $newPassword = $_POST['password'] ?? '';

    if ($username === '' || $fullName === '') {
        $error = 'Username and full name are required.';
    } elseif ((int) $userId === (int) ($_SESSION['user_id'] ?? 0) && $status === 'inactive') {
        $error = 'You cannot deactivate your own account.';
    } elseif (!in_array($role, ['admin', 'doctor', 'staff'], true) || !in_array($status, ['active', 'inactive'], true)) {
        $error = 'Invalid role or status selected.';
    } else {
        try {
            $duplicate = $pdo->prepare('SELECT id FROM users WHERE (username = ? OR (email <> "" AND email = ?)) AND id <> ? LIMIT 1');
            $duplicate->execute([$username, $email, $userId]);

            if ($duplicate->fetch()) {
                $error = 'A user with that username or email already exists.';
            } else {
                if ($newPassword !== '') {
                    $update = $pdo->prepare('
                        UPDATE users
                        SET username = ?, full_name = ?, email = ?, role = ?, status = ?, password = ?
                        WHERE id = ?
                    ');
                    $update->execute([$username, $fullName, $email, $role, $status, password_hash($newPassword, PASSWORD_BCRYPT), $userId]);
                } else {
                    $update = $pdo->prepare('
                        UPDATE users
                        SET username = ?, full_name = ?, email = ?, role = ?, status = ?
                        WHERE id = ?
                    ');
                    $update->execute([$username, $fullName, $email, $role, $status, $userId]);
                }

                if ((int) $userId === (int) ($_SESSION['user_id'] ?? 0)) {
                    $_SESSION['username'] = $username;
                    $_SESSION['full_name'] = $fullName;
                    $_SESSION['email'] = $email;
                    $_SESSION['role'] = $role;
                }

                redirectWithFlash(appUrl('pages/users/'), 'success', 'User account updated successfully.');
            }
        } catch (PDOException $e) {
            error_log('User Update Error: ' . $e->getMessage());
            $error = 'User account could not be updated.';
        }
    }
}

include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<div class="main-content">
    <?php include_once '../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <div>
                <h2 class="page-title">Edit User</h2>
                <p class="page-subtitle">Update role, account status, and optional password reset.</p>
            </div>
            <a href="<?php echo appUrl('pages/users/'); ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Users
            </a>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="username">Username *</label>
                            <input type="text" id="username" name="username" value="<?php echo old('username', $user['username']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="full_name">Full Name *</label>
                            <input type="text" id="full_name" name="full_name" value="<?php echo old('full_name', $user['full_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo old('email', $user['email']); ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="role">Role *</label>
                            <select id="role" name="role" required>
                                <option value="admin" <?php echo selected($_POST['role'] ?? $user['role'], 'admin'); ?>>Admin</option>
                                <option value="doctor" <?php echo selected($_POST['role'] ?? $user['role'], 'doctor'); ?>>Doctor</option>
                                <option value="staff" <?php echo selected($_POST['role'] ?? $user['role'], 'staff'); ?>>Staff</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="status">Status *</label>
                            <select id="status" name="status" required>
                                <option value="active" <?php echo selected($_POST['status'] ?? $user['status'], 'active'); ?>>Active</option>
                                <option value="inactive" <?php echo selected($_POST['status'] ?? $user['status'], 'inactive'); ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="password">New Password</label>
                            <input type="password" id="password" name="password" placeholder="Leave blank to keep current password">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update User
                        </button>
                        <a href="<?php echo appUrl('pages/users/'); ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
