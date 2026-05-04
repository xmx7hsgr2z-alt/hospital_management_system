<?php
require_once '../../config/database.php';

requireLogin();

$billId = $_GET['id'] ?? '';
if (!ctype_digit($billId)) {
    redirectWithFlash(appUrl('pages/bills/'), 'warning', 'Invalid bill selected.');
}

if (isset($_GET['action']) && $_GET['action'] === 'pay') {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("UPDATE bills SET payment_status = 'paid', payment_date = NOW() WHERE id = ?");
        $stmt->execute([$billId]);
        redirectWithFlash(appUrl('pages/bills/view.php?id=' . $billId), 'success', 'Payment recorded successfully.');
    } catch (PDOException $e) {
        error_log('Bill View Payment Error: ' . $e->getMessage());
        redirectWithFlash(appUrl('pages/bills/view.php?id=' . $billId), 'danger', 'Payment could not be recorded.');
    }
}

$pageTitle = 'Bill Details';
$pageSubtitle = 'Invoice summary and payment information';

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT
            b.*,
            p.patient_id AS patient_code,
            CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
            p.phone AS patient_phone,
            p.email AS patient_email,
            p.address AS patient_address,
            a.appointment_id AS appointment_code,
            a.appointment_date
        FROM bills b
        INNER JOIN patients p ON p.id = b.patient_id
        LEFT JOIN appointments a ON a.id = b.appointment_id
        WHERE b.id = ?
        LIMIT 1
    ");
    $stmt->execute([$billId]);
    $bill = $stmt->fetch();

    if (!$bill) {
        redirectWithFlash(appUrl('pages/bills/'), 'warning', 'Bill record not found.');
    }
} catch (PDOException $e) {
    error_log('Bill View Error: ' . $e->getMessage());
    redirectWithFlash(appUrl('pages/bills/'), 'danger', 'Bill record could not be loaded.');
}

include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<div class="main-content">
    <?php include_once '../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <div>
                <h2 class="page-title"><?php echo sanitize($bill['bill_id']); ?></h2>
                <p class="page-subtitle">Created on <?php echo formatDateTime($bill['created_at']); ?></p>
            </div>
            <div class="btn-group">
                <?php if ($bill['payment_status'] !== 'paid'): ?>
                <a href="<?php echo appUrl('pages/bills/view.php?id=' . $billId . '&action=pay'); ?>" class="btn btn-success">
                    <i class="fas fa-money-bill-wave"></i> Record Payment
                </a>
                <?php endif; ?>
                <a href="<?php echo appUrl('pages/bills/'); ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Billing
                </a>
            </div>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="invoice-header">
            <div>
                <div class="invoice-title">Invoice</div>
                <div class="invoice-subtitle"><?php echo sanitize($bill['bill_id']); ?></div>
                <div class="invoice-subtitle"><?php echo sanitize($bill['appointment_code'] ?: 'Direct billing without appointment'); ?></div>
            </div>
            <div>
                <span class="badge badge-<?php echo paymentBadgeClass($bill['payment_status']); ?>">
                    <?php echo strtoupper(sanitize($bill['payment_status'])); ?>
                </span>
            </div>
        </div>

        <div class="detail-grid mb-3">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Patient Information</h3>
                    <a href="<?php echo appUrl('pages/patients/view.php?id=' . $bill['patient_id']); ?>" class="btn btn-sm btn-primary">Open profile</a>
                </div>
                <div class="card-body">
                    <div class="detail-grid">
                        <div class="detail-item">
                            <div class="detail-label">Patient ID</div>
                            <div class="detail-value"><?php echo sanitize($bill['patient_code']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Name</div>
                            <div class="detail-value"><?php echo sanitize($bill['patient_name']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Phone</div>
                            <div class="detail-value"><?php echo sanitize($bill['patient_phone'] ?: '-'); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Email</div>
                            <div class="detail-value"><?php echo sanitize($bill['patient_email'] ?: '-'); ?></div>
                        </div>
                        <div class="detail-item" style="grid-column: 1 / -1;">
                            <div class="detail-label">Address</div>
                            <div class="detail-value"><?php echo nl2br(sanitize($bill['patient_address'] ?: 'No address recorded.')); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Payment Information</h3>
                </div>
                <div class="card-body">
                    <div class="detail-grid">
                        <div class="detail-item">
                            <div class="detail-label">Status</div>
                            <div class="detail-value">
                                <span class="badge badge-<?php echo paymentBadgeClass($bill['payment_status']); ?>">
                                    <?php echo ucfirst(sanitize($bill['payment_status'])); ?>
                                </span>
                            </div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Payment Date</div>
                            <div class="detail-value"><?php echo formatDateTime($bill['payment_date']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Appointment</div>
                            <div class="detail-value"><?php echo sanitize($bill['appointment_code'] ?: 'Not linked'); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Appointment Date</div>
                            <div class="detail-value"><?php echo formatDate($bill['appointment_date']); ?></div>
                        </div>
                        <div class="detail-item" style="grid-column: 1 / -1;">
                            <div class="detail-label">Notes</div>
                            <div class="detail-value"><?php echo nl2br(sanitize($bill['notes'] ?: 'No notes added.')); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Charge Breakdown</h3>
            </div>
            <div class="card-body">
                <div class="form-group mb-3">
                    <label>Services Provided</label>
                    <div class="detail-item">
                        <div class="detail-value"><?php echo nl2br(sanitize($bill['services'])); ?></div>
                    </div>
                </div>

                <table class="cost-table">
                    <tr>
                        <td>Doctor Fee</td>
                        <td class="text-right"><?php echo formatCurrency($bill['doctor_fee']); ?></td>
                    </tr>
                    <tr>
                        <td>Medicine Cost</td>
                        <td class="text-right"><?php echo formatCurrency($bill['medicine_cost']); ?></td>
                    </tr>
                    <tr>
                        <td>Lab Cost</td>
                        <td class="text-right"><?php echo formatCurrency($bill['lab_cost']); ?></td>
                    </tr>
                    <tr>
                        <td>Other Charges</td>
                        <td class="text-right"><?php echo formatCurrency($bill['other_charges']); ?></td>
                    </tr>
                    <tr class="total-row">
                        <td><strong>Total Amount</strong></td>
                        <td class="text-right"><strong><?php echo formatCurrency($bill['total_amount']); ?></strong></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
