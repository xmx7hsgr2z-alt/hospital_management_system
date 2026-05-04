<div class="header">
    <div>
        <?php if (!empty($pageSubtitle)): ?>
        <div class="header-kicker"><?php echo sanitize($pageSubtitle); ?></div>
        <?php endif; ?>
        <h1 class="header-title"><?php echo sanitize($pageTitle ?? 'Dashboard'); ?></h1>
    </div>

    <div class="header-user">
        <div class="user-info">
            <div class="user-name"><?php echo sanitize($_SESSION['full_name'] ?? 'User'); ?></div>
            <div class="user-role"><?php echo ucfirst(sanitize($_SESSION['role'] ?? 'staff')); ?></div>
        </div>
        <div class="user-avatar"><?php echo initials($_SESSION['full_name'] ?? 'User'); ?></div>
        <a href="<?php echo appUrl('pages/logout.php'); ?>" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>
