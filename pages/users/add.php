<?php
require_once '../../config/database.php';

requireLogin('admin');

$pageTitle = 'Add User';
$pageSubtitle = 'Create a new system account';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $fullName = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $role = sanitize($_POST['role'] ?? 'staff');
    $status = sanitize($_POST['status'] ?? 'active');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $fullName === '' || $password === '') {
        $error = 'Username, full name, and password are required.';
    } elseif (!in_array($role, ['admin', 'doctor', 'staff'], true) || !in_array($status, ['active', 'inactive'], true)) {
        $error = 'Invalid role or status selected.';
    } else {
        try {
            $pdo = getDBConnection();

            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR (email <> "" AND email = ?) LIMIT 1');
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $error = 'A user with that username or email already exists.';
            } else {
                $insert = $pdo->prepare('
                    INSERT INTO users (username, password, full_name, email, role, status)
                    VALUES (?, ?, ?, ?, ?, ?)
                ');
                $insert->execute([$username, password_hash($password, PASSWORD_BCRYPT), $fullName, $email, $role, $status]);

                redirectWithFlash(appUrl('pages/users/'), 'success', 'User account created successfully.');
            }
        } catch (PDOException $e) {
            error_log('User Add Error: ' . $e->getMessage());
            $error = 'User account could not be created.';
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
                <h2 class="page-title">Create User</h2>
                <p class="page-subtitle">Provision login access for administrators, doctors, or staff.</p>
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
                            <input type="text" id="username" name="username" value="<?php echo old('username'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="full_name">Full Name *</label>
                            <input type="text" id="full_name" name="full_name" value="<?php echo old('full_name'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo old('email'); ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="role">Role *</label>
                            <select id="role" name="role" required>
                                <option value="admin" <?php echo selected($_POST['role'] ?? '', 'admin'); ?>>Admin</option>
                                <option value="doctor" <?php echo selected($_POST['role'] ?? '', 'doctor'); ?>>Doctor</option>
                                <option value="staff" <?php echo selected($_POST['role'] ?? 'staff', 'staff'); ?>>Staff</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="status">Status *</label>
                            <select id="status" name="status" required>
                                <option value="active" <?php echo selected($_POST['status'] ?? 'active', 'active'); ?>>Active</option>
                                <option value="inactive" <?php echo selected($_POST['status'] ?? '', 'inactive'); ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="password">Password *</label>
                            <input type="password" id="password" name="password" required>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Create User
                        </button>
                        <a href="<?php echo appUrl('pages/users/'); ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
