<?php
require_once '../../config/database.php';

requireLogin();

$pageTitle = 'Create Bill';
$pageSubtitle = 'Generate an invoice for consultation or treatment';
$billCode = generateID('BILL');

$prefillPatientId = $_GET['patient_id'] ?? '';
$prefillAppointmentId = $_GET['appointment_id'] ?? '';
$patients = [];
$appointments = [];

try {
    $pdo = getDBConnection();
    $patients = $pdo->query('SELECT id, patient_id, first_name, last_name FROM patients ORDER BY first_name, last_name')->fetchAll();
    $appointments = $pdo->query("
        SELECT
            a.id,
            a.appointment_id,
            a.patient_id,
            a.appointment_date,
            CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
            p.patient_id AS patient_code,
            CONCAT(d.first_name, ' ', d.last_name) AS doctor_name,
            d.consultation_fee
        FROM appointments a
        INNER JOIN patients p ON p.id = a.patient_id
        INNER JOIN doctors d ON d.id = a.doctor_id
        LEFT JOIN bills b ON b.appointment_id = a.id
        WHERE a.status = 'completed' AND b.id IS NULL
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
    ")->fetchAll();
} catch (PDOException $e) {
    error_log('Bill Add Lookup Error: ' . $e->getMessage());
    $error = 'Patient and appointment lists could not be loaded.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $billCode = sanitize($_POST['bill_id'] ?? $billCode);
    $patientId = $_POST['patient_id'] ?? '';
    $appointmentId = $_POST['appointment_id'] ?? '';
    $services = sanitize($_POST['services'] ?? '');
    $doctorFee = (float) ($_POST['doctor_fee'] ?? 0);
    $medicineCost = (float) ($_POST['medicine_cost'] ?? 0);
    $labCost = (float) ($_POST['lab_cost'] ?? 0);
    $otherCharges = (float) ($_POST['other_charges'] ?? 0);
    $paymentStatus = sanitize($_POST['payment_status'] ?? 'pending');
    $notes = sanitize($_POST['notes'] ?? '');
    $totalAmount = $doctorFee + $medicineCost + $labCost + $otherCharges;

    if (!ctype_digit((string) $patientId) || $services === '') {
        $error = 'Please complete all required billing fields.';
    } elseif ($totalAmount <= 0) {
        $error = 'Bill total must be greater than zero.';
    } elseif (!in_array($paymentStatus, ['pending', 'partial', 'paid'], true)) {
        $error = 'Invalid payment status selected.';
    } else {
        try {
            $pdo = getDBConnection();

            $duplicate = $pdo->prepare('SELECT id FROM bills WHERE bill_id = ? LIMIT 1');
            $duplicate->execute([$billCode]);
            if ($duplicate->fetch()) {
                $error = 'Generated bill ID already exists. Please submit again.';
            } else {
                $insert = $pdo->prepare('
                    INSERT INTO bills (
                        bill_id, patient_id, appointment_id, services, doctor_fee, medicine_cost, lab_cost,
                        other_charges, total_amount, payment_status, payment_date, notes
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $insert->execute([
                    $billCode,
                    $patientId,
                    ctype_digit((string) $appointmentId) ? $appointmentId : null,
                    $services,
                    $doctorFee,
                    $medicineCost,
                    $labCost,
                    $otherCharges,
                    $totalAmount,
                    $paymentStatus,
                    $paymentStatus === 'paid' ? date('Y-m-d H:i:s') : null,
                    $notes,
                ]);

                redirectWithFlash(appUrl('pages/bills/view.php?id=' . $pdo->lastInsertId()), 'success', 'Bill created successfully.');
            }
        } catch (PDOException $e) {
            error_log('Bill Add Error: ' . $e->getMessage());
            $error = 'Bill could not be created.';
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
                <h2 class="page-title">New Bill</h2>
                <p class="page-subtitle">Create a structured invoice with payment status and notes.</p>
            </div>
            <a href="<?php echo appUrl('pages/bills/'); ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Billing
            </a>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="bill_id">Bill ID</label>
                            <input type="text" id="bill_id" name="bill_id" value="<?php echo sanitize($billCode); ?>" readonly>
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
                            <label for="appointment_id">Completed Appointment</label>
                            <select id="appointment_id" name="appointment_id" data-filter-by-patient data-sync-fee>
                                <option value="">Select appointment</option>
                                <?php foreach ($appointments as $appointment): ?>
                                <option
                                    value="<?php echo $appointment['id']; ?>"
                                    data-patient="<?php echo $appointment['patient_id']; ?>"
                                    data-fee="<?php echo $appointment['consultation_fee']; ?>"
                                    <?php echo selected($_POST['appointment_id'] ?? $prefillAppointmentId, $appointment['id']); ?>
                                >
                                    <?php echo sanitize($appointment['appointment_id'] . ' - ' . $appointment['patient_name'] . ' with Dr. ' . $appointment['doctor_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="form-note">Only completed appointments without an existing bill are listed.</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="services">Services Provided *</label>
                        <textarea id="services" name="services" placeholder="Consultation, treatment, tests, consumables"><?php echo old('services'); ?></textarea>
                    </div>

                    <h3 class="section-title">Charge Breakdown</h3>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="doctor_fee">Doctor Fee</label>
                            <div class="input-group">
                                <span class="input-prefix"><?php echo CURRENCY_SYMBOL; ?></span>
                                <input type="number" id="doctor_fee" name="doctor_fee" value="<?php echo old('doctor_fee', '0'); ?>" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="medicine_cost">Medicine Cost</label>
                            <div class="input-group">
                                <span class="input-prefix"><?php echo CURRENCY_SYMBOL; ?></span>
                                <input type="number" id="medicine_cost" name="medicine_cost" value="<?php echo old('medicine_cost', '0'); ?>" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="lab_cost">Lab Cost</label>
                            <div class="input-group">
                                <span class="input-prefix"><?php echo CURRENCY_SYMBOL; ?></span>
                                <input type="number" id="lab_cost" name="lab_cost" value="<?php echo old('lab_cost', '0'); ?>" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="other_charges">Other Charges</label>
                            <div class="input-group">
                                <span class="input-prefix"><?php echo CURRENCY_SYMBOL; ?></span>
                                <input type="number" id="other_charges" name="other_charges" value="<?php echo old('other_charges', '0'); ?>" min="0" step="0.01">
                            </div>
                        </div>
                    </div>

                    <div class="total-display">
                        <span class="total-label">Total Amount</span>
                        <span class="total-value" id="totalAmount"><?php echo formatCurrency((float) old('doctor_fee', 0) + (float) old('medicine_cost', 0) + (float) old('lab_cost', 0) + (float) old('other_charges', 0)); ?></span>
                    </div>

                    <input type="hidden" id="total_amount" name="total_amount" value="0">

                    <div class="form-row">
                        <div class="form-group">
                            <label for="payment_status">Payment Status *</label>
                            <select id="payment_status" name="payment_status" required>
                                <option value="pending" <?php echo selected($_POST['payment_status'] ?? 'pending', 'pending'); ?>>Pending</option>
                                <option value="partial" <?php echo selected($_POST['payment_status'] ?? '', 'partial'); ?>>Partial</option>
                                <option value="paid" <?php echo selected($_POST['payment_status'] ?? '', 'paid'); ?>>Paid</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" placeholder="Optional internal billing notes"><?php echo old('notes'); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Bill
                        </button>
                        <a href="<?php echo appUrl('pages/bills/'); ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    HMS.calculateBillTotal();
    if (document.getElementById('patient_id')?.value) {
        HMS.filterSelectOptions('appointment_id', document.getElementById('patient_id').value);
    }
});
</script>

<?php include_once '../../includes/footer.php'; ?>
