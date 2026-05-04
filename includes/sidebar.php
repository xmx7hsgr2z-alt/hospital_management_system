<?php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
?>

<?php if (isLoggedIn()): ?>
<aside class="sidebar">
    <div class="sidebar-header">
        <h2><i class="fas fa-hospital"></i> ApexCare</h2>
        <p><?php echo sanitize(SITE_SHORT_NAME); ?></p>
    </div>
    
    <nav class="sidebar-menu">
        <div class="menu-section">Main</div>
        
        <a href="<?php echo appUrl('pages/dashboard.php'); ?>" class="menu-item <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        
        <div class="menu-section">Management</div>
        
        <a href="<?php echo appUrl('pages/patients/'); ?>" class="menu-item <?php echo $currentDir === 'patients' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>
            <span>Patients</span>
        </a>
        
        <a href="<?php echo appUrl('pages/doctors/'); ?>" class="menu-item <?php echo $currentDir === 'doctors' ? 'active' : ''; ?>">
            <i class="fas fa-user-md"></i>
            <span>Doctors</span>
        </a>
        
        <a href="<?php echo appUrl('pages/appointments/'); ?>" class="menu-item <?php echo $currentDir === 'appointments' ? 'active' : ''; ?>">
            <i class="fas fa-calendar-check"></i>
            <span>Appointments</span>
        </a>
        
        <a href="<?php echo appUrl('pages/bills/'); ?>" class="menu-item <?php echo in_array($currentDir, ['bills', 'billing'], true) ? 'active' : ''; ?>">
            <i class="fas fa-file-invoice-dollar"></i>
            <span>Bills</span>
        </a>
        
        <?php if (getUserRole() === 'admin'): ?>
        <div class="menu-section">Settings</div>
        
        <a href="<?php echo appUrl('pages/users/'); ?>" class="menu-item <?php echo $currentDir === 'users' ? 'active' : ''; ?>">
            <i class="fas fa-user-cog"></i>
            <span>Users</span>
        </a>
        <?php endif; ?>
    </nav>
</aside>
<?php endif; ?>
