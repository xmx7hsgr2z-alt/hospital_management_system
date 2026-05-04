<?php
require_once '../../config/database.php';

requireLogin();

$doctorId = $_GET['id'] ?? '';
if (!ctype_digit($doctorId)) {
    redirectWithFlash(appUrl('pages/doctors/'), 'warning', 'Invalid doctor selected.');
}

$pageTitle = 'Doctor Profile';
$pageSubtitle = 'Consultation details and recent appointments';

try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare('SELECT * FROM doctors WHERE id = ? LIMIT 1');
    $stmt->execute([$doctorId]);
    $doctor = $stmt->fetch();

    if (!$doctor) {
        redirectWithFlash(appUrl('pages/doctors/'), 'warning', 'Doctor profile not found.');
    }

    $appointmentsStmt = $pdo->prepare("
        SELECT
            a.id,
            a.appointment_id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            p.patient_id AS patient_code,
            CONCAT(p.first_name, ' ', p.last_name) AS patient_name
        FROM appointments a
        INNER JOIN patients p ON p.id = a.patient_id
        WHERE a.doctor_id = ?
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
        LIMIT 10
    ");
    $appointmentsStmt->execute([$doctorId]);
    $appointments = $appointmentsStmt->fetchAll();
} catch (PDOException $e) {
    error_log('Doctor View Error: ' . $e->getMessage());
    redirectWithFlash(appUrl('pages/doctors/'), 'danger', 'Doctor profile could not be loaded.');
}

include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<div class="main-content">
    <?php include_once '../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <div>
                <h2 class="page-title">Dr. <?php echo sanitize($doctor['first_name'] . ' ' . $doctor['last_name']); ?></h2>
                <p class="page-subtitle"><?php echo sanitize($doctor['doctor_id']); ?> • <?php echo sanitize($doctor['specialization']); ?></p>
            </div>
            <div class="btn-group">
                <a href="<?php echo appUrl('pages/doctors/edit.php?id=' . $doctorId); ?>" class="btn btn-primary">
                    <i class="fas fa-pen"></i> Edit
                </a>
                <a href="<?php echo appUrl('pages/appointments/add.php?doctor_id=' . $doctorId); ?>" class="btn btn-secondary">
                    <i class="fas fa-calendar-plus"></i> New Appointment
                </a>
            </div>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title">Doctor Details</h3>
            </div>
            <div class="card-body">
                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="detail-label">Doctor ID</div>
                        <div class="detail-value"><?php echo sanitize($doctor['doctor_id']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Specialization</div>
                        <div class="detail-value"><?php echo sanitize($doctor['specialization']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Qualification</div>
                        <div class="detail-value"><?php echo sanitize($doctor['qualification'] ?: '-'); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Consultation Fee</div>
                        <div class="detail-value"><?php echo formatCurrency($doctor['consultation_fee']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Phone</div>
                        <div class="detail-value"><?php echo sanitize($doctor['phone'] ?: '-'); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Email</div>
                        <div class="detail-value"><?php echo sanitize($doctor['email'] ?: '-'); ?></div>
                    </div>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <div class="detail-label">Available Days</div>
                        <div class="detail-value"><?php echo sanitize($doctor['available_days'] ?: 'Not specified'); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Recent Appointments</h3>
                <a href="<?php echo appUrl('pages/appointments/'); ?>" class="btn btn-sm btn-primary">View all</a>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (empty($appointments)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-xmark"></i>
                    <h3>No appointments found</h3>
                    <p>This doctor has no appointment history yet.</p>
                </div>
                <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Appointment</th>
                                <th>Patient</th>
                                <th>Schedule</th>
                                <th>Status</th>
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
                                    <span class="table-title"><?php echo formatDate($appointment['appointment_date']); ?></span>
                                    <span class="table-note"><?php echo formatTimeValue($appointment['appointment_time']); ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo appointmentBadgeClass($appointment['status']); ?>">
                                        <?php echo ucfirst($appointment['status']); ?>
                                    </span>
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
