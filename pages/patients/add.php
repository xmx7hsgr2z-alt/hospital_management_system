<?php
require_once '../../config/database.php';

requireLogin();

$pageTitle = 'Add Patient';
$pageSubtitle = 'Register a new patient profile';
$patientCode = generateID('PAT');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patientCode = sanitize($_POST['patient_id'] ?? $patientCode);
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
            $pdo = getDBConnection();

            $stmt = $pdo->prepare('SELECT id FROM patients WHERE patient_id = ? LIMIT 1');
            $stmt->execute([$patientCode]);

            if ($stmt->fetch()) {
                $error = 'Generated patient ID already exists. Please submit again.';
            } else {
                $insert = $pdo->prepare('
                    INSERT INTO patients (patient_id, first_name, last_name, gender, date_of_birth, phone, email, address, blood_group, medical_history)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $insert->execute([$patientCode, $firstName, $lastName, $gender, $dateOfBirth, $phone, $email, $address, $bloodGroup, $medicalHistory]);

                redirectWithFlash(appUrl('pages/patients/view.php?id=' . $pdo->lastInsertId()), 'success', 'Patient registered successfully.');
            }
        } catch (PDOException $e) {
            error_log('Patient Add Error: ' . $e->getMessage());
            $error = 'Patient could not be added.';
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
                <h2 class="page-title">New Patient Registration</h2>
                <p class="page-subtitle">Capture identity, contact, and medical background information.</p>
            </div>
            <a href="<?php echo appUrl('pages/patients/'); ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Patients
            </a>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="patient_id">Patient ID</label>
                            <input type="text" id="patient_id" name="patient_id" value="<?php echo sanitize($patientCode); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="first_name">First Name *</label>
                            <input type="text" id="first_name" name="first_name" value="<?php echo old('first_name'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last Name *</label>
                            <input type="text" id="last_name" name="last_name" value="<?php echo old('last_name'); ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="gender">Gender *</label>
                            <select id="gender" name="gender" required>
                                <option value="">Select gender</option>
                                <option value="male" <?php echo selected($_POST['gender'] ?? '', 'male'); ?>>Male</option>
                                <option value="female" <?php echo selected($_POST['gender'] ?? '', 'female'); ?>>Female</option>
                                <option value="other" <?php echo selected($_POST['gender'] ?? '', 'other'); ?>>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="date_of_birth">Date of Birth *</label>
                            <input type="date" id="date_of_birth" name="date_of_birth" value="<?php echo old('date_of_birth'); ?>" max="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="blood_group">Blood Group</label>
                            <select id="blood_group" name="blood_group">
                                <option value="">Select blood group</option>
                                <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $group): ?>
                                <option value="<?php echo $group; ?>" <?php echo selected($_POST['blood_group'] ?? '', $group); ?>><?php echo $group; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="text" id="phone" name="phone" value="<?php echo old('phone'); ?>" placeholder="Patient phone number">
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo old('email'); ?>" placeholder="Patient email address">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" placeholder="Residential address"><?php echo old('address'); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="medical_history">Medical History</label>
                        <textarea id="medical_history" name="medical_history" placeholder="Known allergies, chronic issues, medication notes"><?php echo old('medical_history'); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Patient
                        </button>
                        <a href="<?php echo appUrl('pages/patients/'); ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
