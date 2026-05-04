<?php
require_once '../../config/database.php';

requireLogin();

$pageTitle = 'Bills';
$pageSubtitle = 'Invoices, collections, and payment tracking';

$search = sanitize($_GET['search'] ?? '');
$statusFilter = sanitize($_GET['status'] ?? '');
$bills = [];

if (isset($_GET['delete']) && ctype_digit($_GET['delete'])) {
    requireLogin('admin');

    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('DELETE FROM bills WHERE id = ?');
        $stmt->execute([$_GET['delete']]);
        redirectWithFlash(appUrl('pages/bills/'), 'success', 'Bill deleted successfully.');
    } catch (PDOException $e) {
        error_log('Bill Delete Error: ' . $e->getMessage());
        redirectWithFlash(appUrl('pages/bills/'), 'danger', 'Bill could not be deleted.');
    }
}

if (isset($_GET['pay']) && ctype_digit($_GET['pay'])) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("UPDATE bills SET payment_status = 'paid', payment_date = NOW() WHERE id = ?");
        $stmt->execute([$_GET['pay']]);
        redirectWithFlash(appUrl('pages/bills/'), 'success', 'Payment recorded successfully.');
    } catch (PDOException $e) {
        error_log('Bill Payment Error: ' . $e->getMessage());
        redirectWithFlash(appUrl('pages/bills/'), 'danger', 'Payment could not be recorded.');
    }
}

$summary = [
    'total_amount' => 0,
    'paid_amount' => 0,
    'pending_amount' => 0,
    'count' => 0,
];

try {
    $pdo = getDBConnection();
    $sql = "
        SELECT
            b.*,
            p.patient_id AS patient_code,
            CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
            a.appointment_id AS appointment_code
        FROM bills b
        INNER JOIN patients p ON p.id = b.patient_id
        LEFT JOIN appointments a ON a.id = b.appointment_id
        WHERE 1 = 1
    ";
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (b.bill_id LIKE ? OR p.patient_id LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ?)';
        $searchTerm = '%' . $search . '%';
        $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
    }

    if ($statusFilter !== '') {
        $sql .= ' AND b.payment_status = ?';
        $params[] = $statusFilter;
    }

    $sql .= ' ORDER BY b.created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bills = $stmt->fetchAll();

    foreach ($bills as $bill) {
        $summary['count']++;
        $summary['total_amount'] += (float) $bill['total_amount'];
        if ($bill['payment_status'] === 'paid') {
            $summary['paid_amount'] += (float) $bill['total_amount'];
        } else {
            $summary['pending_amount'] += (float) $bill['total_amount'];
        }
    }
} catch (PDOException $e) {
    error_log('Bill List Error: ' . $e->getMessage());
    $error = 'Bills could not be loaded.';
}

include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';
?>

<div class="main-content">
    <?php include_once '../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <div>
                <h2 class="page-title">Billing Console</h2>
                <p class="page-subtitle">Create invoices and keep track of outstanding collections.</p>
            </div>
            <a href="<?php echo appUrl('pages/bills/add.php'); ?>" class="btn btn-primary">
                <i class="fas fa-file-circle-plus"></i> Create Bill
            </a>
        </div>

        <?php include_once '../../includes/flash.php'; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fas fa-file-invoice"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo formatCurrency($summary['total_amount']); ?></div>
                    <div class="stat-label">Total invoiced</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fas fa-circle-check"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo formatCurrency($summary['paid_amount']); ?></div>
                    <div class="stat-label">Collected</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo formatCurrency($summary['pending_amount']); ?></div>
                    <div class="stat-label">Outstanding</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red"><i class="fas fa-receipt"></i></div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($summary['count']); ?></div>
                    <div class="stat-label">Bills</div>
                </div>
            </div>
        </div>

        <div class="search-bar">
            <form method="GET" class="search-form">
                <input type="text" name="search" class="search-input" value="<?php echo $search; ?>" placeholder="Search by bill ID or patient details">
                <select name="status" class="filter-select">
                    <option value="">All payment statuses</option>
                    <option value="pending" <?php echo selected($statusFilter, 'pending'); ?>>Pending</option>
                    <option value="partial" <?php echo selected($statusFilter, 'partial'); ?>>Partial</option>
                    <option value="paid" <?php echo selected($statusFilter, 'paid'); ?>>Paid</option>
                </select>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <a href="<?php echo appUrl('pages/bills/'); ?>" class="btn btn-secondary">Clear</a>
            </form>
        </div>

        <div class="card">
            <div class="card-body" style="padding: 0;">
                <?php if (empty($bills)): ?>
                <div class="empty-state">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <h3>No bills found</h3>
                    <p>Create a bill to start recording consultation and treatment charges.</p>
                    <a href="<?php echo appUrl('pages/bills/add.php'); ?>" class="btn btn-primary">Create Bill</a>
                </div>
                <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Bill</th>
                                <th>Patient</th>
                                <th>Appointment</th>
                                <th>Amount</th>
                                <th>Created</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bills as $bill): ?>
                            <tr>
                                <td><?php echo sanitize($bill['bill_id']); ?></td>
                                <td>
                                    <span class="table-title"><?php echo sanitize($bill['patient_name']); ?></span>
                                    <span class="table-note"><?php echo sanitize($bill['patient_code']); ?></span>
                                </td>
                                <td><?php echo sanitize($bill['appointment_code'] ?: 'Walk-in / Direct'); ?></td>
                                <td><?php echo formatCurrency($bill['total_amount']); ?></td>
                                <td><?php echo formatDateTime($bill['created_at']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo paymentBadgeClass($bill['payment_status']); ?>">
                                        <?php echo ucfirst($bill['payment_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <a href="<?php echo appUrl('pages/bills/view.php?id=' . $bill['id']); ?>" class="action-btn view" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if ($bill['payment_status'] !== 'paid'): ?>
                                        <a href="<?php echo appUrl('pages/bills/?pay=' . $bill['id']); ?>" class="action-btn edit" title="Mark paid">
                                            <i class="fas fa-money-bill-wave"></i>
                                        </a>
                                        <?php endif; ?>
                                        <?php if (hasPermission('admin')): ?>
                                        <a href="<?php echo appUrl('pages/bills/?delete=' . $bill['id']); ?>" class="action-btn delete delete-btn" title="Delete" data-message="Delete this bill?">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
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

<?php include_once '../../includes/footer.php'; ?>
