<?php
require_once '../../config/database.php';

requireLogin();

$pageTitle = 'Add Appointment';
$pageSubtitle = 'Schedule a new patient visit';
$appointmentCode = generateID('APT');

$prefillPatientId = $_GET['patient_id'] ?? '';
$prefillDoctorId = $_GET['doctor_id'] ?? '';

try {
    $pdo = getDBConnection();
    $patients = $pdo->query('SELECT id, patient_id, first_name, last_name FROM patients ORDER BY first_name, last_name')->fetchAll();
    $doctors = $pdo->query('SELECT id, doctor_id, first_name, last_name, specialization, consultation_fee FROM doctors ORDER BY first_name, last_name')->fetchAll();
} catch (PDOException $e) {
    error_log('Appointment Add Lookup Error: ' . $e->getMessage());
    $patients = [];
    $doctors = [];
    $error = 'Patient and doctor lists could not be loaded.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointmentCode = sanitize($_POST['appointment_id'] ?? $appointmentCode);
    $patientId = $_POST['patient_id'] ?? '';
    $doctorId = $_POST['doctor_id'] ?? '';
    $appointmentDate = sanitize($_POST['appointment_date'] ?? '');
    $appointmentTime = sanitize($_POST['appointment_time'] ?? '');
    $reason = sanitize($_POST['reason'] ?? '');

    if (!ctype_digit((string) $patientId) || !ctype_digit((string) $doctorId) || $appointmentDate === '' || $appointmentTime === '') {
        $error = 'Please complete all required appointment fields.';
    } elseif ($appointmentDate < date('Y-m-d')) {
        $error = 'Appointments cannot be scheduled in the past.';
    } else {
        try {
            $pdo = getDBConnection();

            $stmt = $pdo->prepare('SELECT id FROM appointments WHERE appointment_id = ? LIMIT 1');
            $stmt->execute([$appointmentCode]);
            if ($stmt->fetch()) {
                $error = 'Generated appointment ID already exists. Please submit again.';
            } else {
                $conflict = $pdo->prepare('
                    SELECT id
                    FROM appointments
                    WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status <> "cancelled"
                    LIMIT 1
                ');
                $conflict->execute([$doctorId, $appointmentDate, $appointmentTime]);

                if ($conflict->fetch()) {
                    $error = 'That doctor already has an appointment at the selected date and time.';
                } else {
                    $insert = $pdo->prepare('
                        INSERT INTO appointments (appointment_id, patient_id, doctor_id, appointment_date, appointment_time, reason, status)
                        VALUES (?, ?, ?, ?, ?, ?, "scheduled")
                    ');
                    $insert->execute([$appointmentCode, $patientId, $doctorId, $appointmentDate, $appointmentTime, $reason]);

                    redirectWithFlash(appUrl('pages/appointments/view.php?id=' . $pdo->lastInsertId()), 'success', 'Appointment created successfully.');
                }
            }
        } catch (PDOException $e) {
            error_log('Appointment Add Error: ' . $e->getMessage());
            $error = 'Appointment could not be created.';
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
                <h2 class="page-title">Schedule Appointment</h2>
                <p class="page-subtitle">Assign a patient, doctor, date, and visit reason.</p>
            </div>
            <a href="<?php echo appUrl('pages/appointments/'); ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Appointments
            </a>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="appointment_id">Appointment ID</label>
                            <input type="text" id="appointment_id" name="appointment_id" value="<?php echo sanitize($appointmentCode); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="patient_id">Patient *</label>
                            <select id="patient_id" name="patient_id" required>
                                <option value="">Select patient</option>
                                <?php foreach ($patients as $patient): ?>
                                <option value="<?php echo $patient['id']; ?>" <?php echo selected($_POST['patient_id'] ?? $prefillPatientId, $patient['id']); ?>>
                                    <?php echo sanitize($patient['first_name'] . ' ' . $patient['last_name'] . ' (' . $patient['patient_id'] . ')'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="doctor_id">Doctor *</label>
                            <select id="doctor_id" name="doctor_id" required>
                                <option value="">Select doctor</option>
                                <?php foreach ($doctors as $doctor): ?>
                                <option value="<?php echo $doctor['id']; ?>" <?php echo selected($_POST['doctor_id'] ?? $prefillDoctorId, $doctor['id']); ?>>
                                    <?php echo sanitize('Dr. ' . $doctor['first_name'] . ' ' . $doctor['last_name'] . ' - ' . $doctor['specialization']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="appointment_date">Date *</label>
                            <input type="date" id="appointment_date" name="appointment_date" value="<?php echo old('appointment_date'); ?>" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="appointment_time">Time *</label>
                            <input type="time" id="appointment_time" name="appointment_time" value="<?php echo old('appointment_time'); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="reason">Reason for Visit</label>
                        <textarea id="reason" name="reason" placeholder="Brief reason for consultation"><?php echo old('reason'); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Create Appointment
                        </button>
                        <a href="<?php echo appUrl('pages/appointments/'); ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
