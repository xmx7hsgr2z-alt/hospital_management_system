<?php
require_once '../../config/database.php';

requireLogin();

$pageTitle = 'Doctors';
$pageSubtitle = 'Doctor roster, fees, and specialties';

$search = sanitize($_GET['search'] ?? '');
$doctors = [];

if (isset($_GET['delete']) && ctype_digit($_GET['delete'])) {
    requireLogin('admin');

    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('DELETE FROM doctors WHERE id = ?');
        $stmt->execute([$_GET['delete']]);
        redirectWithFlash(appUrl('pages/doctors/'), 'success', 'Doctor deleted successfully.');
    } catch (PDOException $e) {
        error_log('Doctor Delete Error: ' . $e->getMessage());
        redirectWithFlash(appUrl('pages/doctors/'), 'danger', 'Doctor could not be deleted.');
    }
}

try {
    $pdo = getDBConnection();
    $sql = '
        SELECT d.*,
               (SELECT COUNT(*) FROM appointments a WHERE a.doctor_id = d.id) AS total_appointments
        FROM doctors d
        WHERE 1 = 1
    ';
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (d.doctor_id LIKE ? OR d.first_name LIKE ? OR d.last_name LIKE ? OR d.specialization LIKE ? OR d.email LIKE ?)';
        $searchTerm = '%' . $search . '%';
        $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm];
    }

    $sql .= ' ORDER BY d.first_name ASC, d.last_name ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $doctors = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Doctor List Error: ' . $e->getMessage());
    $error = 'Doctor records could not be loaded.';
}

include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<div class="main-content">
    <?php include_once '../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <div>
                <h2 class="page-title">Doctor Directory</h2>
                <p class="page-subtitle">Maintain specialties, schedules, and consultation fees.</p>
            </div>
            <a href="<?php echo appUrl('pages/doctors/add.php'); ?>" class="btn btn-primary">
                <i class="fas fa-user-md"></i> Add Doctor
            </a>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="search-bar">
            <form method="GET" class="search-form">
                <input type="text" name="search" class="search-input" value="<?php echo $search; ?>" placeholder="Search by doctor ID, name, specialty, or email">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Search
                </button>
                <a href="<?php echo appUrl('pages/doctors/'); ?>" class="btn btn-secondary">Clear</a>
            </form>
        </div>

        <div class="card">
            <div class="card-body" style="padding: 0;">
                <?php if (empty($doctors)): ?>
                <div class="empty-state">
                    <i class="fas fa-user-doctor"></i>
                    <h3>No doctors found</h3>
                    <p>Add a doctor to begin assigning appointments.</p>
                    <a href="<?php echo appUrl('pages/doctors/add.php'); ?>" class="btn btn-primary">Add Doctor</a>
                </div>
                <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Specialty</th>
                                <th>Contact</th>
                                <th>Fee</th>
                                <th>Visits</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($doctors as $doctor): ?>
                            <tr>
                                <td>
                                    <span class="table-title">Dr. <?php echo sanitize($doctor['first_name'] . ' ' . $doctor['last_name']); ?></span>
                                    <span class="table-note"><?php echo sanitize($doctor['doctor_id']); ?></span>
                                </td>
                                <td>
                                    <span class="table-title"><?php echo sanitize($doctor['specialization']); ?></span>
                                    <span class="table-note"><?php echo sanitize($doctor['qualification'] ?: 'Qualification not added'); ?></span>
                                </td>
                                <td>
                                    <span class="table-title"><?php echo sanitize($doctor['phone'] ?: '-'); ?></span>
                                    <span class="table-note"><?php echo sanitize($doctor['email'] ?: 'No email on file'); ?></span>
                                </td>
                                <td><?php echo formatCurrency($doctor['consultation_fee']); ?></td>
                                <td><?php echo number_format((int) $doctor['total_appointments']); ?></td>
                                <td>
                                    <div class="action-btns">
                                        <a href="<?php echo appUrl('pages/doctors/view.php?id=' . $doctor['id']); ?>" class="action-btn view" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="<?php echo appUrl('pages/doctors/edit.php?id=' . $doctor['id']); ?>" class="action-btn edit" title="Edit">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                        <?php if (hasPermission('admin')): ?>
                                        <a href="<?php echo appUrl('pages/doctors/?delete=' . $doctor['id']); ?>" class="action-btn delete delete-btn" title="Delete" data-message="Delete this doctor profile?">
                                            <i class="fas fa-trash"></i>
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
