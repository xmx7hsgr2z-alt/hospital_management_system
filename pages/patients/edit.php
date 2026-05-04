<?php
require_once '../../config/database.php';

requireLogin();

$patientId = $_GET['id'] ?? '';
if (!ctype_digit($patientId)) {
    redirectWithFlash(appUrl('pages/patients/'), 'warning', 'Invalid patient selected.');
}

$pageTitle = 'Edit Patient';
$pageSubtitle = 'Update patient profile details';

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare('SELECT * FROM patients WHERE id = ? LIMIT 1');
    $stmt->execute([$patientId]);
    $patient = $stmt->fetch();

    if (!$patient) {
        redirectWithFlash(appUrl('pages/patients/'), 'warning', 'Patient record not found.');
    }
} catch (PDOException $e) {
    error_log('Patient Fetch Error: ' . $e->getMessage());
    redirectWithFlash(appUrl('pages/patients/'), 'danger', 'Patient record could not be loaded.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = sanitize($_POST['first_name'] ?? '');
    $lastName = sanitize($_POST['last_name'] ?? '');
    $gender = sanitize($_POST['gender'] ?? '');
    $dateOfBirth = sanitize($_POST['date_of_birth'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $bloodGroup = sanitize($_POST['blood_group'] ?? '');
    $medicalHistory = sanitize($_POST['medical_history'] ?? '');

    if ($firstName === '' || $lastName === '' || $gender === '' || $dateOfBirth === '') {
        $error = 'Please complete all required patient details.';
    } else {
        try {
            $update = $pdo->prepare('
                UPDATE patients
                SET first_name = ?, last_name = ?, gender = ?, date_of_birth = ?, phone = ?, email = ?, address = ?, blood_group = ?, medical_history = ?
                WHERE id = ?
            ');
            $update->execute([$firstName, $lastName, $gender, $dateOfBirth, $phone, $email, $address, $bloodGroup, $medicalHistory, $patientId]);

            redirectWithFlash(appUrl('pages/patients/view.php?id=' . $patientId), 'success', 'Patient profile updated successfully.');
        } catch (PDOException $e) {
            error_log('Patient Update Error: ' . $e->getMessage());
            $error = 'Patient details could not be updated.';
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
                <h2 class="page-title">Edit Patient</h2>
                <p class="page-subtitle">Maintain accurate demographics and medical notes.</p>
            </div>
            <a href="<?php echo appUrl('pages/patients/view.php?id=' . $patientId); ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Profile
            </a>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="patient_code">Patient ID</label>
                            <input type="text" id="patient_code" value="<?php echo sanitize($patient['patient_id']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="first_name">First Name *</label>
                            <input type="text" id="first_name" name="first_name" value="<?php echo old('first_name', $patient['first_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last Name *</label>
                            <input type="text" id="last_name" name="last_name" value="<?php echo old('last_name', $patient['last_name']); ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="gender">Gender *</label>
                            <select id="gender" name="gender" required>
                                <option value="male" <?php echo selected($_POST['gender'] ?? $patient['gender'], 'male'); ?>>Male</option>
                                <option value="female" <?php echo selected($_POST['gender'] ?? $patient['gender'], 'female'); ?>>Female</option>
                                <option value="other" <?php echo selected($_POST['gender'] ?? $patient['gender'], 'other'); ?>>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="date_of_birth">Date of Birth *</label>
                            <input type="date" id="date_of_birth" name="date_of_birth" value="<?php echo old('date_of_birth', $patient['date_of_birth']); ?>" max="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="blood_group">Blood Group</label>
                            <select id="blood_group" name="blood_group">
                                <option value="">Select blood group</option>
                                <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $group): ?>
                                <option value="<?php echo $group; ?>" <?php echo selected($_POST['blood_group'] ?? $patient['blood_group'], $group); ?>><?php echo $group; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="text" id="phone" name="phone" value="<?php echo old('phone', $patient['phone']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo old('email', $patient['email']); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address"><?php echo old('address', $patient['address']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="medical_history">Medical History</label>
                        <textarea id="medical_history" name="medical_history"><?php echo old('medical_history', $patient['medical_history']); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Patient
                        </button>
                        <a href="<?php echo appUrl('pages/patients/view.php?id=' . $patientId); ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
