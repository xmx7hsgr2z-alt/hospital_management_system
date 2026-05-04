<?php
require_once '../../config/database.php';

requireLogin();

$doctorId = $_GET['id'] ?? '';
if (!ctype_digit($doctorId)) {
    redirectWithFlash(appUrl('pages/doctors/'), 'warning', 'Invalid doctor selected.');
}

$pageTitle = 'Edit Doctor';
$pageSubtitle = 'Update doctor details and fee information';

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare('SELECT * FROM doctors WHERE id = ? LIMIT 1');
    $stmt->execute([$doctorId]);
    $doctor = $stmt->fetch();

    if (!$doctor) {
        redirectWithFlash(appUrl('pages/doctors/'), 'warning', 'Doctor profile not found.');
    }
} catch (PDOException $e) {
    error_log('Doctor Fetch Error: ' . $e->getMessage());
    redirectWithFlash(appUrl('pages/doctors/'), 'danger', 'Doctor profile could not be loaded.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
            $update = $pdo->prepare('
                UPDATE doctors
                SET first_name = ?, last_name = ?, specialization = ?, qualification = ?, phone = ?, email = ?, consultation_fee = ?, available_days = ?
                WHERE id = ?
            ');
            $update->execute([$firstName, $lastName, $specialization, $qualification, $phone, $email, $consultationFee, $availableDays, $doctorId]);

            redirectWithFlash(appUrl('pages/doctors/view.php?id=' . $doctorId), 'success', 'Doctor profile updated successfully.');
        } catch (PDOException $e) {
            error_log('Doctor Update Error: ' . $e->getMessage());
            $error = 'Doctor details could not be updated.';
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
                <h2 class="page-title">Edit Doctor</h2>
                <p class="page-subtitle">Keep consultation fees and availability current.</p>
            </div>
            <a href="<?php echo appUrl('pages/doctors/view.php?id=' . $doctorId); ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Profile
            </a>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="doctor_code">Doctor ID</label>
                            <input type="text" id="doctor_code" value="<?php echo sanitize($doctor['doctor_id']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="first_name">First Name *</label>
                            <input type="text" id="first_name" name="first_name" value="<?php echo old('first_name', $doctor['first_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last Name *</label>
                            <input type="text" id="last_name" name="last_name" value="<?php echo old('last_name', $doctor['last_name']); ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="specialization">Specialization *</label>
                            <input type="text" id="specialization" name="specialization" value="<?php echo old('specialization', $doctor['specialization']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="qualification">Qualification</label>
                            <input type="text" id="qualification" name="qualification" value="<?php echo old('qualification', $doctor['qualification']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="consultation_fee">Consultation Fee</label>
                            <input type="number" id="consultation_fee" name="consultation_fee" value="<?php echo old('consultation_fee', $doctor['consultation_fee']); ?>" min="0" step="0.01">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="text" id="phone" name="phone" value="<?php echo old('phone', $doctor['phone']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo old('email', $doctor['email']); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="available_days">Available Days</label>
                        <input type="text" id="available_days" name="available_days" value="<?php echo old('available_days', $doctor['available_days']); ?>" placeholder="Mon, Tue, Wed, Thu, Fri">
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Doctor
                        </button>
                        <a href="<?php echo appUrl('pages/doctors/view.php?id=' . $doctorId); ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
