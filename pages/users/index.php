<?php
require_once '../../config/database.php';

requireLogin('admin');

$pageTitle = 'Users';
$pageSubtitle = 'Admin access control and account management';

if (isset($_GET['toggle'], $_GET['status']) && ctype_digit($_GET['toggle']) && in_array($_GET['status'], ['active', 'inactive'], true)) {
    $targetUserId = (int) $_GET['toggle'];
    $status = $_GET['status'];

    if ($targetUserId === (int) ($_SESSION['user_id'] ?? 0) && $status === 'inactive') {
        redirectWithFlash(appUrl('pages/users/'), 'warning', 'You cannot deactivate your own account.');
    }

    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('UPDATE users SET status = ? WHERE id = ?');
        $stmt->execute([$status, $targetUserId]);
        redirectWithFlash(appUrl('pages/users/'), 'success', 'User status updated successfully.');
    } catch (PDOException $e) {
        error_log('User Status Error: ' . $e->getMessage());
        redirectWithFlash(appUrl('pages/users/'), 'danger', 'User status could not be updated.');
    }
}

try {
    $pdo = getDBConnection();
    $users = $pdo->query('SELECT id, username, full_name, email, role, status, last_login, created_at FROM users ORDER BY created_at DESC')->fetchAll();
} catch (PDOException $e) {
    error_log('Users List Error: ' . $e->getMessage());
    $users = [];
    $error = 'User accounts could not be loaded.';
}

include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<div class="main-content">
    <?php include_once '../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <div>
                <h2 class="page-title">System Users</h2>
                <p class="page-subtitle">Manage admin, doctor, and staff access.</p>
            </div>
            <a href="<?php echo appUrl('pages/users/add.php'); ?>" class="btn btn-primary">
                <i class="fas fa-user-plus"></i> Add User
            </a>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="card">
            <div class="card-body" style="padding: 0;">
                <?php if (empty($users)): ?>
                <div class="empty-state">
                    <i class="fas fa-user-cog"></i>
                    <h3>No users found</h3>
                    <p>Create the first account to enable access control.</p>
                </div>
                <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Last Login</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td>
                                    <span class="table-title"><?php echo sanitize($user['full_name']); ?></span>
                                    <span class="table-note"><?php echo sanitize($user['username'] . ' • ' . ($user['email'] ?: 'No email')); ?></span>
                                </td>
                                <td><?php echo ucfirst(sanitize($user['role'])); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst(sanitize($user['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo formatDateTime($user['last_login']); ?></td>
                                <td><?php echo formatDateTime($user['created_at']); ?></td>
                                <td>
                                    <div class="action-btns">
                                        <a href="<?php echo appUrl('pages/users/edit.php?id=' . $user['id']); ?>" class="action-btn edit" title="Edit">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                        <?php if ($user['status'] === 'active'): ?>
                                        <a href="<?php echo appUrl('pages/users/?toggle=' . $user['id'] . '&status=inactive'); ?>" class="action-btn delete" title="Deactivate">
                                            <i class="fas fa-user-slash"></i>
                                        </a>
                                        <?php else: ?>
                                        <a href="<?php echo appUrl('pages/users/?toggle=' . $user['id'] . '&status=active'); ?>" class="action-btn view" title="Activate">
                                            <i class="fas fa-user-check"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
