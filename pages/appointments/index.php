<?php
require_once '../../config/database.php';

requireLogin();

$pageTitle = 'Appointments';
$pageSubtitle = 'Schedule management and visit tracking';

$search = sanitize($_GET['search'] ?? '');
$statusFilter = sanitize($_GET['status'] ?? '');
$doctorFilter = $_GET['doctor'] ?? '';
$appointments = [];
$doctors = [];

if (isset($_GET['delete']) && ctype_digit($_GET['delete'])) {
    requireLogin('admin');

    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('DELETE FROM appointments WHERE id = ?');
        $stmt->execute([$_GET['delete']]);
        redirectWithFlash(appUrl('pages/appointments/'), 'success', 'Appointment deleted successfully.');
    } catch (PDOException $e) {
        error_log('Appointment Delete Error: ' . $e->getMessage());
        redirectWithFlash(appUrl('pages/appointments/'), 'danger', 'Appointment could not be deleted.');
    }
}

if (isset($_GET['id'], $_GET['set_status']) && ctype_digit($_GET['id']) && in_array($_GET['set_status'], ['scheduled', 'completed', 'cancelled'], true)) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('UPDATE appointments SET status = ? WHERE id = ?');
        $stmt->execute([$_GET['set_status'], $_GET['id']]);
        redirectWithFlash(appUrl('pages/appointments/'), 'success', 'Appointment status updated.');
    } catch (PDOException $e) {
        error_log('Appointment Status Error: ' . $e->getMessage());
        redirectWithFlash(appUrl('pages/appointments/'), 'danger', 'Appointment status could not be updated.');
    }
}

try {
    $pdo = getDBConnection();

    $sql = "
        SELECT
            a.*,
            p.patient_id AS patient_code,
            CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
            d.doctor_id AS doctor_code,
            CONCAT(d.first_name, ' ', d.last_name) AS doctor_name,
            d.specialization
        FROM appointments a
        INNER JOIN patients p ON p.id = a.patient_id
        INNER JOIN doctors d ON d.id = a.doctor_id
        WHERE 1 = 1
    ";
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (a.appointment_id LIKE ? OR p.patient_id LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ?)';
        $searchTerm = '%' . $search . '%';
        $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
    }

    if ($statusFilter !== '') {
        $sql .= ' AND a.status = ?';
        $params[] = $statusFilter;
    }

    if (ctype_digit((string) $doctorFilter)) {
        $sql .= ' AND a.doctor_id = ?';
        $params[] = $doctorFilter;
    }

    $sql .= ' ORDER BY a.appointment_date DESC, a.appointment_time DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $appointments = $stmt->fetchAll();

    $doctors = $pdo->query('SELECT id, first_name, last_name FROM doctors ORDER BY first_name, last_name')->fetchAll();
} catch (PDOException $e) {
    error_log('Appointment List Error: ' . $e->getMessage());
    $error = 'Appointments could not be loaded.';
}

include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<div class="main-content">
    <?php include_once '../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <div>
                <h2 class="page-title">Appointment Board</h2>
                <p class="page-subtitle">Monitor scheduled, completed, and cancelled visits.</p>
            </div>
            <a href="<?php echo appUrl('pages/appointments/add.php'); ?>" class="btn btn-primary">
                <i class="fas fa-calendar-plus"></i> New Appointment
            </a>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="search-bar">
            <form method="GET" class="search-form">
                <input type="text" name="search" class="search-input" value="<?php echo $search; ?>" placeholder="Search by appointment ID or patient details">
                <select name="status" class="filter-select">
                    <option value="">All statuses</option>
                    <option value="scheduled" <?php echo selected($statusFilter, 'scheduled'); ?>>Scheduled</option>
                    <option value="completed" <?php echo selected($statusFilter, 'completed'); ?>>Completed</option>
                    <option value="cancelled" <?php echo selected($statusFilter, 'cancelled'); ?>>Cancelled</option>
                </select>
                <select name="doctor" class="filter-select">
                    <option value="">All doctors</option>
                    <?php foreach ($doctors as $doctor): ?>
                    <option value="<?php echo $doctor['id']; ?>" <?php echo selected($doctorFilter, $doctor['id']); ?>>
                        Dr. <?php echo sanitize($doctor['first_name'] . ' ' . $doctor['last_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <a href="<?php echo appUrl('pages/appointments/'); ?>" class="btn btn-secondary">Clear</a>
            </form>
        </div>

        <div class="card">
            <div class="card-body" style="padding: 0;">
                <?php if (empty($appointments)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-days"></i>
                    <h3>No appointments found</h3>
                    <p>Create a new appointment to begin scheduling doctor visits.</p>
                    <a href="<?php echo appUrl('pages/appointments/add.php'); ?>" class="btn btn-primary">Create Appointment</a>
                </div>
                <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Appointment</th>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Schedule</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appointment): ?>
                            <tr>
                                <td><?php echo sanitize($appointment['appointment_id']); ?></td>
                                <td>
                                    <span class="table-title"><?php echo sanitize($appointment['patient_name']); ?></span>
                                    <span class="table-note"><?php echo sanitize($appointment['patient_code']); ?></span>
                                </td>
                                <td>
                                    <span class="table-title">Dr. <?php echo sanitize($appointment['doctor_name']); ?></span>
                                    <span class="table-note"><?php echo sanitize($appointment['specialization']); ?></span>
                                </td>
                                <td>
                                    <span class="table-title"><?php echo formatDate($appointment['appointment_date']); ?></span>
                                    <span class="table-note"><?php echo formatTimeValue($appointment['appointment_time']); ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo appointmentBadgeClass($appointment['status']); ?>">
                                        <?php echo ucfirst($appointment['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <a href="<?php echo appUrl('pages/appointments/view.php?id=' . $appointment['id']); ?>" class="action-btn view" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="<?php echo appUrl('pages/appointments/edit.php?id=' . $appointment['id']); ?>" class="action-btn edit" title="Edit">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                        <?php if ($appointment['status'] !== 'completed'): ?>
                                        <a href="<?php echo appUrl('pages/appointments/?id=' . $appointment['id'] . '&set_status=completed'); ?>" class="action-btn edit" title="Mark completed">
                                            <i class="fas fa-check"></i>
                                        </a>
                                        <?php endif; ?>
                                        <?php if ($appointment['status'] !== 'cancelled'): ?>
                                        <a href="<?php echo appUrl('pages/appointments/?id=' . $appointment['id'] . '&set_status=cancelled'); ?>" class="action-btn delete" title="Cancel appointment">
                                            <i class="fas fa-xmark"></i>
                                        </a>
                                        <?php endif; ?>
                                        <?php if (hasPermission('admin')): ?>
                                        <a href="<?php echo appUrl('pages/appointments/?delete=' . $appointment['id']); ?>" class="action-btn delete delete-btn" title="Delete" data-message="Delete this appointment?">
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
