<?php
require_once '../../config/database.php';

requireLogin();

$pageTitle = 'Add Doctor';
$pageSubtitle = 'Create a doctor profile and fee setup';
$doctorCode = generateID('DOC');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctorCode = sanitize($_POST['doctor_id'] ?? $doctorCode);
    $firstName = sanitize($_POST['first_name'] ?? '');
    $lastName = sanitize($_POST['last_name'] ?? '');
    $specialization = sanitize($_POST['specialization'] ?? '');
    $qualification = sanitize($_POST['qualification'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $consultationFee = (float) ($_POST['consultation_fee'] ?? 0);
    $availableDays = sanitize($_POST['available_days'] ?? '');

    if ($firstName === '' || $lastName === '' || $specialization === '') {
        $error = 'Please complete all required doctor details.';
    } else {
        try {
            $pdo = getDBConnection();

            $stmt = $pdo->prepare('SELECT id FROM doctors WHERE doctor_id = ? LIMIT 1');
            $stmt->execute([$doctorCode]);

            if ($stmt->fetch()) {
                $error = 'Generated doctor ID already exists. Please submit again.';
            } else {
                $insert = $pdo->prepare('
                    INSERT INTO doctors (doctor_id, first_name, last_name, specialization, qualification, phone, email, consultation_fee, available_days)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $insert->execute([$doctorCode, $firstName, $lastName, $specialization, $qualification, $phone, $email, $consultationFee, $availableDays]);

                redirectWithFlash(appUrl('pages/doctors/view.php?id=' . $pdo->lastInsertId()), 'success', 'Doctor added successfully.');
            }
        } catch (PDOException $e) {
            error_log('Doctor Add Error: ' . $e->getMessage());
            $error = 'Doctor could not be added.';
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
                <h2 class="page-title">New Doctor Profile</h2>
                <p class="page-subtitle">Maintain professional details, fees, and availability notes.</p>
            </div>
            <a href="<?php echo appUrl('pages/doctors/'); ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Doctors
            </a>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="doctor_id">Doctor ID</label>
                            <input type="text" id="doctor_id" name="doctor_id" value="<?php echo sanitize($doctorCode); ?>" readonly>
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
                            <label for="specialization">Specialization *</label>
                            <input type="text" id="specialization" name="specialization" value="<?php echo old('specialization'); ?>" placeholder="Cardiology, Pediatrics, Orthopedics" required>
                        </div>
                        <div class="form-group">
                            <label for="qualification">Qualification</label>
                            <input type="text" id="qualification" name="qualification" value="<?php echo old('qualification'); ?>" placeholder="MBBS, MD, MS">
                        </div>
                        <div class="form-group">
                            <label for="consultation_fee">Consultation Fee</label>
                            <input type="number" id="consultation_fee" name="consultation_fee" value="<?php echo old('consultation_fee', '0'); ?>" min="0" step="0.01">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="text" id="phone" name="phone" value="<?php echo old('phone'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo old('email'); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="available_days">Available Days</label>
                        <input type="text" id="available_days" name="available_days" value="<?php echo old('available_days'); ?>" placeholder="Mon, Tue, Wed, Thu, Fri">
                        <span class="form-note">Use short day names separated by commas.</span>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Doctor
                        </button>
                        <a href="<?php echo appUrl('pages/doctors/'); ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
