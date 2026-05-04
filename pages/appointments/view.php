<?php
require_once '../../config/database.php';

requireLogin();

$appointmentId = $_GET['id'] ?? '';
if (!ctype_digit($appointmentId)) {
    redirectWithFlash(appUrl('pages/appointments/'), 'warning', 'Invalid appointment selected.');
}

if (isset($_GET['set_status']) && in_array($_GET['set_status'], ['scheduled', 'completed', 'cancelled'], true)) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('UPDATE appointments SET status = ? WHERE id = ?');
        $stmt->execute([$_GET['set_status'], $appointmentId]);
        redirectWithFlash(appUrl('pages/appointments/view.php?id=' . $appointmentId), 'success', 'Appointment status updated.');
    } catch (PDOException $e) {
        error_log('Appointment View Status Error: ' . $e->getMessage());
        redirectWithFlash(appUrl('pages/appointments/view.php?id=' . $appointmentId), 'danger', 'Appointment status could not be updated.');
    }
}

$pageTitle = 'Appointment Details';
$pageSubtitle = 'Patient, doctor, and visit information';

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT
            a.*,
            p.patient_id AS patient_code,
            CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
            p.phone AS patient_phone,
            p.email AS patient_email,
            d.doctor_id AS doctor_code,
            CONCAT(d.first_name, ' ', d.last_name) AS doctor_name,
            d.specialization,
            d.consultation_fee
        FROM appointments a
        INNER JOIN patients p ON p.id = a.patient_id
        INNER JOIN doctors d ON d.id = a.doctor_id
        WHERE a.id = ?
        LIMIT 1
    ");
    $stmt->execute([$appointmentId]);
    $appointment = $stmt->fetch();

    if (!$appointment) {
        redirectWithFlash(appUrl('pages/appointments/'), 'warning', 'Appointment record not found.');
    }
} catch (PDOException $e) {
    error_log('Appointment View Error: ' . $e->getMessage());
    redirectWithFlash(appUrl('pages/appointments/'), 'danger', 'Appointment record could not be loaded.');
}

include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<div class="main-content">
    <?php include_once '../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <div>
                <h2 class="page-title"><?php echo sanitize($appointment['appointment_id']); ?></h2>
                <p class="page-subtitle"><?php echo formatDate($appointment['appointment_date']); ?> at <?php echo formatTimeValue($appointment['appointment_time']); ?></p>
            </div>
            <div class="btn-group">
                <a href="<?php echo appUrl('pages/appointments/edit.php?id=' . $appointmentId); ?>" class="btn btn-primary">
                    <i class="fas fa-pen"></i> Edit
                </a>
                <?php if ($appointment['status'] === 'completed'): ?>
                <a href="<?php echo appUrl('pages/bills/add.php?appointment_id=' . $appointmentId . '&patient_id=' . $appointment['patient_id']); ?>" class="btn btn-secondary">
                    <i class="fas fa-file-invoice-dollar"></i> Create Bill
                </a>
                <?php endif; ?>
            </div>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title">Appointment Status</h3>
                <span class="badge badge-<?php echo appointmentBadgeClass($appointment['status']); ?>">
                    <?php echo ucfirst($appointment['status']); ?>
                </span>
            </div>
            <div class="card-body">
                <div class="btn-group">
                    <?php foreach (['scheduled', 'completed', 'cancelled'] as $status): ?>
                    <a href="<?php echo appUrl('pages/appointments/view.php?id=' . $appointmentId . '&set_status=' . $status); ?>" class="btn <?php echo $appointment['status'] === $status ? 'btn-primary' : 'btn-secondary'; ?>">
                        <?php echo ucfirst($status); ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title">Visit Details</h3>
            </div>
            <div class="card-body">
                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="detail-label">Appointment ID</div>
                        <div class="detail-value"><?php echo sanitize($appointment['appointment_id']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Date</div>
                        <div class="detail-value"><?php echo formatDate($appointment['appointment_date']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Time</div>
                        <div class="detail-value"><?php echo formatTimeValue($appointment['appointment_time']); ?></div>
                    </div>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <div class="detail-label">Reason</div>
                        <div class="detail-value"><?php echo nl2br(sanitize($appointment['reason'] ?: 'No reason recorded.')); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="detail-grid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Patient Information</h3>
                    <a href="<?php echo appUrl('pages/patients/view.php?id=' . $appointment['patient_id']); ?>" class="btn btn-sm btn-primary">Open profile</a>
                </div>
                <div class="card-body">
                    <div class="detail-grid">
                        <div class="detail-item">
                            <div class="detail-label">Patient ID</div>
                            <div class="detail-value"><?php echo sanitize($appointment['patient_code']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Name</div>
                            <div class="detail-value"><?php echo sanitize($appointment['patient_name']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Phone</div>
                            <div class="detail-value"><?php echo sanitize($appointment['patient_phone'] ?: '-'); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Email</div>
                            <div class="detail-value"><?php echo sanitize($appointment['patient_email'] ?: '-'); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Doctor Information</h3>
                    <a href="<?php echo appUrl('pages/doctors/view.php?id=' . $appointment['doctor_id']); ?>" class="btn btn-sm btn-primary">Open profile</a>
                </div>
                <div class="card-body">
                    <div class="detail-grid">
                        <div class="detail-item">
                            <div class="detail-label">Doctor ID</div>
                            <div class="detail-value"><?php echo sanitize($appointment['doctor_code']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Doctor</div>
                            <div class="detail-value">Dr. <?php echo sanitize($appointment['doctor_name']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Specialization</div>
                            <div class="detail-value"><?php echo sanitize($appointment['specialization']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Consultation Fee</div>
                            <div class="detail-value"><?php echo formatCurrency($appointment['consultation_fee']); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
