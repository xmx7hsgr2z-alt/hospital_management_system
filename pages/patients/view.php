<?php
require_once '../../config/database.php';

requireLogin();

$patientId = $_GET['id'] ?? '';
if (!ctype_digit($patientId)) {
    redirectWithFlash(appUrl('pages/patients/'), 'warning', 'Invalid patient selected.');
}

$pageTitle = 'Patient Profile';
$pageSubtitle = 'Overview of history, appointments, and billing';

try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare('SELECT * FROM patients WHERE id = ? LIMIT 1');
    $stmt->execute([$patientId]);
    $patient = $stmt->fetch();

    if (!$patient) {
        redirectWithFlash(appUrl('pages/patients/'), 'warning', 'Patient record not found.');
    }

    $appointmentsStmt = $pdo->prepare("
        SELECT
            a.id,
            a.appointment_id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            CONCAT(d.first_name, ' ', d.last_name) AS doctor_name,
            d.specialization
        FROM appointments a
        INNER JOIN doctors d ON d.id = a.doctor_id
        WHERE a.patient_id = ?
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
        LIMIT 10
    ");
    $appointmentsStmt->execute([$patientId]);
    $appointments = $appointmentsStmt->fetchAll();

    $billsStmt = $pdo->prepare("
        SELECT id, bill_id, total_amount, payment_status, created_at
        FROM bills
        WHERE patient_id = ?
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $billsStmt->execute([$patientId]);
    $bills = $billsStmt->fetchAll();
} catch (PDOException $e) {
    error_log('Patient View Error: ' . $e->getMessage());
    redirectWithFlash(appUrl('pages/patients/'), 'danger', 'Patient record could not be loaded.');
}

include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<div class="main-content">
    <?php include_once '../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <div>
                <h2 class="page-title"><?php echo sanitize($patient['first_name'] . ' ' . $patient['last_name']); ?></h2>
                <p class="page-subtitle"><?php echo sanitize($patient['patient_id']); ?> • <?php echo calculateAge($patient['date_of_birth']); ?> years old</p>
            </div>
            <div class="btn-group">
                <a href="<?php echo appUrl('pages/patients/edit.php?id=' . $patientId); ?>" class="btn btn-primary">
                    <i class="fas fa-pen"></i> Edit
                </a>
                <a href="<?php echo appUrl('pages/appointments/add.php?patient_id=' . $patientId); ?>" class="btn btn-secondary">
                    <i class="fas fa-calendar-plus"></i> New Appointment
                </a>
            </div>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title">Patient Details</h3>
            </div>
            <div class="card-body">
                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="detail-label">Patient ID</div>
                        <div class="detail-value"><?php echo sanitize($patient['patient_id']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Gender</div>
                        <div class="detail-value"><?php echo ucfirst(sanitize($patient['gender'])); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Date of Birth</div>
                        <div class="detail-value"><?php echo formatDate($patient['date_of_birth']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Blood Group</div>
                        <div class="detail-value"><?php echo sanitize($patient['blood_group'] ?: '-'); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Phone</div>
                        <div class="detail-value"><?php echo sanitize($patient['phone'] ?: '-'); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Email</div>
                        <div class="detail-value"><?php echo sanitize($patient['email'] ?: '-'); ?></div>
                    </div>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <div class="detail-label">Address</div>
                        <div class="detail-value"><?php echo nl2br(sanitize($patient['address'] ?: 'No address recorded.')); ?></div>
                    </div>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <div class="detail-label">Medical History</div>
                        <div class="detail-value"><?php echo nl2br(sanitize($patient['medical_history'] ?: 'No medical history recorded.')); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="detail-grid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Recent Appointments</h3>
                    <a href="<?php echo appUrl('pages/appointments/add.php?patient_id=' . $patientId); ?>" class="btn btn-sm btn-primary">Schedule</a>
                </div>
                <div class="card-body" style="padding: 0;">
                    <?php if (empty($appointments)): ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-xmark"></i>
                        <h3>No appointments found</h3>
                        <p>This patient has not been scheduled yet.</p>
                    </div>
                    <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Appointment</th>
                                    <th>Doctor</th>
                                    <th>Schedule</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $appointment): ?>
                                <tr>
                                    <td><?php echo sanitize($appointment['appointment_id']); ?></td>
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
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Recent Bills</h3>
                    <a href="<?php echo appUrl('pages/bills/add.php?patient_id=' . $patientId); ?>" class="btn btn-sm btn-primary">Create Bill</a>
                </div>
                <div class="card-body" style="padding: 0;">
                    <?php if (empty($bills)): ?>
                    <div class="empty-state">
                        <i class="fas fa-file-invoice-dollar"></i>
                        <h3>No bills found</h3>
                        <p>Generate a bill when services are completed.</p>
                    </div>
                    <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Bill</th>
                                    <th>Amount</th>
                                    <th>Created</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bills as $bill): ?>
                                <tr>
                                    <td><?php echo sanitize($bill['bill_id']); ?></td>
                                    <td><?php echo formatCurrency($bill['total_amount']); ?></td>
                                    <td><?php echo formatDateTime($bill['created_at']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo paymentBadgeClass($bill['payment_status']); ?>">
                                            <?php echo ucfirst($bill['payment_status']); ?>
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
</div>

<?php include_once '../../includes/footer.php'; ?>
