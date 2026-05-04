<?php
require_once '../../config/database.php';

requireLogin();

$pageTitle = 'Patients';
$pageSubtitle = 'Patient records and demographic details';

$search = sanitize($_GET['search'] ?? '');
$patients = [];

if (isset($_GET['delete']) && ctype_digit($_GET['delete'])) {
    requireLogin('admin');

    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('DELETE FROM patients WHERE id = ?');
        $stmt->execute([$_GET['delete']]);
        redirectWithFlash(appUrl('pages/patients/'), 'success', 'Patient deleted successfully.');
    } catch (PDOException $e) {
        error_log('Patient Delete Error: ' . $e->getMessage());
        redirectWithFlash(appUrl('pages/patients/'), 'danger', 'Patient could not be deleted.');
    }
}

try {
    $pdo = getDBConnection();
    $sql = '
        SELECT p.*,
               (SELECT COUNT(*) FROM appointments a WHERE a.patient_id = p.id) AS total_appointments
        FROM patients p
        WHERE 1 = 1
    ';
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (p.patient_id LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ? OR p.phone LIKE ? OR p.email LIKE ?)';
        $searchTerm = '%' . $search . '%';
        $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm];
    }

    $sql .= ' ORDER BY p.created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $patients = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Patient List Error: ' . $e->getMessage());
    $error = 'Patient records could not be loaded.';
}

include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<div class="main-content">
    <?php include_once '../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <div>
                <h2 class="page-title">Patient Registry</h2>
                <p class="page-subtitle">Search, review, and manage all registered patients.</p>
            </div>
            <a href="<?php echo appUrl('pages/patients/add.php'); ?>" class="btn btn-primary">
                <i class="fas fa-user-plus"></i> Add Patient
            </a>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="search-bar">
            <form method="GET" class="search-form">
                <input type="text" name="search" class="search-input" value="<?php echo $search; ?>" placeholder="Search by patient ID, name, phone, or email">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Search
                </button>
                <a href="<?php echo appUrl('pages/patients/'); ?>" class="btn btn-secondary">Clear</a>
            </form>
        </div>

        <div class="card">
            <div class="card-body" style="padding: 0;">
                <?php if (empty($patients)): ?>
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <h3>No patient records found</h3>
                    <p>Add a patient to begin managing hospital registrations.</p>
                    <a href="<?php echo appUrl('pages/patients/add.php'); ?>" class="btn btn-primary">Add Patient</a>
                </div>
                <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Contact</th>
                                <th>Gender / Age</th>
                                <th>Blood Group</th>
                                <th>Visits</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($patients as $patient): ?>
                            <tr>
                                <td>
                                    <span class="table-title"><?php echo sanitize($patient['first_name'] . ' ' . $patient['last_name']); ?></span>
                                    <span class="table-note"><?php echo sanitize($patient['patient_id']); ?></span>
                                </td>
                                <td>
                                    <span class="table-title"><?php echo sanitize($patient['phone'] ?: '-'); ?></span>
                                    <span class="table-note"><?php echo sanitize($patient['email'] ?: 'No email on file'); ?></span>
                                </td>
                                <td><?php echo ucfirst(sanitize($patient['gender'])); ?> / <?php echo calculateAge($patient['date_of_birth']); ?> yrs</td>
                                <td><?php echo sanitize($patient['blood_group'] ?: '-'); ?></td>
                                <td><?php echo number_format((int) $patient['total_appointments']); ?></td>
                                <td>
                                    <div class="action-btns">
                                        <a href="<?php echo appUrl('pages/patients/view.php?id=' . $patient['id']); ?>" class="action-btn view" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="<?php echo appUrl('pages/patients/edit.php?id=' . $patient['id']); ?>" class="action-btn edit" title="Edit">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                        <?php if (hasPermission('admin')): ?>
                                        <a href="<?php echo appUrl('pages/patients/?delete=' . $patient['id']); ?>" class="action-btn delete delete-btn" title="Delete" data-message="Delete this patient record?">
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
