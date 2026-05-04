<?php
require_once '../../config/database.php';

requireLogin();

$appointmentId = $_GET['id'] ?? '';
if (!ctype_digit($appointmentId)) {
    redirectWithFlash(appUrl('pages/appointments/'), 'warning', 'Invalid appointment selected.');
}

$pageTitle = 'Edit Appointment';
$pageSubtitle = 'Update visit time, doctor, patient, and status';

try {
    $pdo = getDBConnection();
    $appointmentStmt = $pdo->prepare('SELECT * FROM appointments WHERE id = ? LIMIT 1');
    $appointmentStmt->execute([$appointmentId]);
    $appointment = $appointmentStmt->fetch();

    if (!$appointment) {
        redirectWithFlash(appUrl('pages/appointments/'), 'warning', 'Appointment record not found.');
    }

    $patients = $pdo->query('SELECT id, patient_id, first_name, last_name FROM patients ORDER BY first_name, last_name')->fetchAll();
    $doctors = $pdo->query('SELECT id, doctor_id, first_name, last_name, specialization FROM doctors ORDER BY first_name, last_name')->fetchAll();
} catch (PDOException $e) {
    error_log('Appointment Edit Lookup Error: ' . $e->getMessage());
    redirectWithFlash(appUrl('pages/appointments/'), 'danger', 'Appointment data could not be loaded.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patientId = $_POST['patient_id'] ?? '';
    $doctorId = $_POST['doctor_id'] ?? '';
    $appointmentDate = sanitize($_POST['appointment_date'] ?? '');
    $appointmentTime = sanitize($_POST['appointment_time'] ?? '');
    $reason = sanitize($_POST['reason'] ?? '');
    $status = sanitize($_POST['status'] ?? 'scheduled');

    if (!ctype_digit((string) $patientId) || !ctype_digit((string) $doctorId) || $appointmentDate === '' || $appointmentTime === '' || !in_array($status, ['scheduled', 'completed', 'cancelled'], true)) {
        $error = 'Please complete all required appointment fields.';
    } else {
        try {
            $conflict = $pdo->prepare('
                SELECT id
                FROM appointments
                WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status <> "cancelled" AND id <> ?
                LIMIT 1
            ');
            $conflict->execute([$doctorId, $appointmentDate, $appointmentTime, $appointmentId]);

            if ($conflict->fetch()) {
                $error = 'That doctor already has another appointment at the selected date and time.';
            } else {
                $update = $pdo->prepare('
                    UPDATE appointments
                    SET patient_id = ?, doctor_id = ?, appointment_date = ?, appointment_time = ?, reason = ?, status = ?
                    WHERE id = ?
                ');
                $update->execute([$patientId, $doctorId, $appointmentDate, $appointmentTime, $reason, $status, $appointmentId]);

                redirectWithFlash(appUrl('pages/appointments/view.php?id=' . $appointmentId), 'success', 'Appointment updated successfully.');
            }
        } catch (PDOException $e) {
            error_log('Appointment Update Error: ' . $e->getMessage());
            $error = 'Appointment could not be updated.';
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
                <h2 class="page-title">Edit Appointment</h2>
                <p class="page-subtitle">Reschedule or update visit status safely.</p>
            </div>
            <a href="<?php echo appUrl('pages/appointments/view.php?id=' . $appointmentId); ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Details
            </a>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="appointment_code">Appointment ID</label>
                            <input type="text" id="appointment_code" value="<?php echo sanitize($appointment['appointment_id']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="patient_id">Patient *</label>
                            <select id="patient_id" name="patient_id" required>
                                <?php foreach ($patients as $patient): ?>
                                <option value="<?php echo $patient['id']; ?>" <?php echo selected($_POST['patient_id'] ?? $appointment['patient_id'], $patient['id']); ?>>
                                    <?php echo sanitize($patient['first_name'] . ' ' . $patient['last_name'] . ' (' . $patient['patient_id'] . ')'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="doctor_id">Doctor *</label>
                            <select id="doctor_id" name="doctor_id" required>
                                <?php foreach ($doctors as $doctor): ?>
                                <option value="<?php echo $doctor['id']; ?>" <?php echo selected($_POST['doctor_id'] ?? $appointment['doctor_id'], $doctor['id']); ?>>
                                    <?php echo sanitize('Dr. ' . $doctor['first_name'] . ' ' . $doctor['last_name'] . ' - ' . $doctor['specialization']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="appointment_date">Date *</label>
                            <input type="date" id="appointment_date" name="appointment_date" value="<?php echo old('appointment_date', $appointment['appointment_date']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="appointment_time">Time *</label>
                            <input type="time" id="appointment_time" name="appointment_time" value="<?php echo old('appointment_time', $appointment['appointment_time']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="status">Status *</label>
                            <select id="status" name="status" required>
                                <option value="scheduled" <?php echo selected($_POST['status'] ?? $appointment['status'], 'scheduled'); ?>>Scheduled</option>
                                <option value="completed" <?php echo selected($_POST['status'] ?? $appointment['status'], 'completed'); ?>>Completed</option>
                                <option value="cancelled" <?php echo selected($_POST['status'] ?? $appointment['status'], 'cancelled'); ?>>Cancelled</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="reason">Reason for Visit</label>
                        <textarea id="reason" name="reason"><?php echo old('reason', $appointment['reason']); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Appointment
                        </button>
                        <a href="<?php echo appUrl('pages/appointments/view.php?id=' . $appointmentId); ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
