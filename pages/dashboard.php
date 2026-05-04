<?php
require_once '../config/database.php';

requireLogin();

$pageTitle = 'Dashboard';
$pageSubtitle = 'Operations overview';

$stats = [
    'patients' => 0,
    'doctors' => 0,
    'today_appointments' => 0,
    'paid_revenue' => 0,
    'pending_bills' => 0,
    'month_appointments' => 0,
];
$upcomingAppointments = [];
$recentPatients = [];
$pendingBills = [];

try {
    $pdo = getDBConnection();
    $today = date('Y-m-d');
    $monthStart = date('Y-m-01');
    $nextWeek = date('Y-m-d', strtotime('+7 days'));

    $stats['patients'] = (int) $pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn();
    $stats['doctors'] = (int) $pdo->query('SELECT COUNT(*) FROM doctors')->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE appointment_date = ?');
    $stmt->execute([$today]);
    $stats['today_appointments'] = (int) $stmt->fetchColumn();

    $stats['paid_revenue'] = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM bills WHERE payment_status = 'paid'")->fetchColumn();
    $stats['pending_bills'] = (int) $pdo->query("SELECT COUNT(*) FROM bills WHERE payment_status IN ('pending', 'partial')")->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE appointment_date BETWEEN ? AND ?');
    $stmt->execute([$monthStart, date('Y-m-t')]);
    $stats['month_appointments'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT
            a.id,
            a.appointment_id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            p.patient_id AS patient_code,
            CONCAT(p.first_name, ' ', p.last_name) AS patient_name,
            CONCAT(d.first_name, ' ', d.last_name) AS doctor_name,
            d.specialization
        FROM appointments a
        INNER JOIN patients p ON p.id = a.patient_id
        INNER JOIN doctors d ON d.id = a.doctor_id
        WHERE a.appointment_date BETWEEN ? AND ?
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
        LIMIT 6
    ");
    $stmt->execute([$today, $nextWeek]);
    $upcomingAppointments = $stmt->fetchAll();

    $recentPatients = $pdo->query("
        SELECT id, patient_id, first_name, last_name, gender, created_at
        FROM patients
        ORDER BY created_at DESC
        LIMIT 5
    ")->fetchAll();

    $pendingBills = $pdo->query("
        SELECT
            b.id,
            b.bill_id,
            b.total_amount,
            b.payment_status,
            p.patient_id AS patient_code,
            CONCAT(p.first_name, ' ', p.last_name) AS patient_name
        FROM bills b
        INNER JOIN patients p ON p.id = b.patient_id
        WHERE b.payment_status IN ('pending', 'partial')
        ORDER BY b.created_at DESC
        LIMIT 5
    ")->fetchAll();
} catch (PDOException $e) {
    error_log('Dashboard Error: ' . $e->getMessage());
    $error = 'Dashboard data could not be loaded. Please confirm that the database has been imported correctly.';
}

include_once '../includes/header.php';
include_once '../includes/sidebar.php';
?>

<div class="main-content">
    <?php include_once '../includes/topbar.php'; ?>

    <div class="page-content">
        <?php include_once '../includes/flash.php'; ?>

        <div class="hero-panel">
            <div class="hero-card">
                <h2>Welcome back, <?php echo sanitize($_SESSION['full_name'] ?? 'Team'); ?>.</h2>
                <p>Track appointments, manage patient records, monitor collections, and keep the hospital front desk running smoothly from one workspace.</p>

                <div class="hero-actions">
                    <a href="<?php echo appUrl('pages/patients/add.php'); ?>" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Register Patient
                    </a>
                    <a href="<?php echo appUrl('pages/appointments/add.php'); ?>" class="btn btn-secondary">
                        <i class="fas fa-calendar-plus"></i> Schedule Visit
                    </a>
                </div>
            </div>

            <div class="hero-meta">
                <div class="mini-stat">
                    <span>Today</span>
                    <strong><?php echo number_format($stats['today_appointments']); ?> appointments</strong>
                </div>
                <div class="mini-stat">
                    <span>This month</span>
                    <strong><?php echo number_format($stats['month_appointments']); ?> visits planned</strong>
                </div>
                <div class="mini-stat">
                    <span>Billing</span>
                    <strong><?php echo number_format($stats['pending_bills']); ?> bills need follow-up</strong>
                </div>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['patients']); ?></h3>
                    <p>Total patients</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fas fa-user-md"></i></div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['doctors']); ?></h3>
                    <p>Doctors on record</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fas fa-calendar-check"></i></div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['today_appointments']); ?></h3>
                    <p>Appointments today</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red"><i class="fas fa-wallet"></i></div>
                <div class="stat-info">
                    <h3><?php echo formatCurrency($stats['paid_revenue']); ?></h3>
                    <p>Total paid revenue</p>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title">Quick Actions</h3>
            </div>
            <div class="card-body">
                <div class="quick-grid">
                    <a href="<?php echo appUrl('pages/patients/'); ?>" class="quick-action">
                        <strong>Patients</strong>
                        <span>Search, update, and review full patient records.</span>
                    </a>
                    <a href="<?php echo appUrl('pages/doctors/'); ?>" class="quick-action">
                        <strong>Doctors</strong>
                        <span>Manage specialists, fees, and doctor availability.</span>
                    </a>
                    <a href="<?php echo appUrl('pages/appointments/'); ?>" class="quick-action">
                        <strong>Appointments</strong>
                        <span>Handle scheduling, status updates, and conflicts.</span>
                    </a>
                    <a href="<?php echo appUrl('pages/bills/'); ?>" class="quick-action">
                        <strong>Billing</strong>
                        <span>Create invoices and follow outstanding payments.</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="detail-grid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Upcoming Appointments</h3>
                    <a href="<?php echo appUrl('pages/appointments/'); ?>" class="btn btn-sm btn-primary">View all</a>
                </div>
                <div class="card-body" style="padding: 0;">
                    <?php if (empty($upcomingAppointments)): ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-xmark"></i>
                        <h3>No upcoming appointments</h3>
                        <p>Create a new appointment to populate this queue.</p>
                    </div>
                    <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Schedule</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcomingAppointments as $appointment): ?>
                                <tr>
                                    <td>
                                        <span class="table-title"><?php echo sanitize($appointment['patient_name']); ?></span>
                                        <span class="table-note"><?php echo sanitize($appointment['patient_code']); ?></span>
                                    </td>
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
                    <h3 class="card-title">Recent Patients</h3>
                    <a href="<?php echo appUrl('pages/patients/'); ?>" class="btn btn-sm btn-primary">View all</a>
                </div>
                <div class="card-body" style="padding: 0;">
                    <?php if (empty($recentPatients)): ?>
                    <div class="empty-state">
                        <i class="fas fa-user-plus"></i>
                        <h3>No patient records yet</h3>
                        <p>New registrations will appear here.</p>
                    </div>
                    <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Gender</th>
                                    <th>Registered</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentPatients as $patient): ?>
                                <tr>
                                    <td>
                                        <span class="table-title"><?php echo sanitize($patient['first_name'] . ' ' . $patient['last_name']); ?></span>
                                        <span class="table-note"><?php echo sanitize($patient['patient_id']); ?></span>
                                    </td>
                                    <td><?php echo ucfirst(sanitize($patient['gender'])); ?></td>
                                    <td><?php echo formatDateTime($patient['created_at']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <h3 class="card-title">Pending Collections</h3>
                <a href="<?php echo appUrl('pages/bills/'); ?>" class="btn btn-sm btn-primary">Open billing</a>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (empty($pendingBills)): ?>
                <div class="empty-state">
                    <i class="fas fa-circle-check"></i>
                    <h3>No pending dues</h3>
                    <p>All current bills are cleared.</p>
                </div>
                <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Bill</th>
                                <th>Patient</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingBills as $bill): ?>
                            <tr>
                                <td><?php echo sanitize($bill['bill_id']); ?></td>
                                <td>
                                    <span class="table-title"><?php echo sanitize($bill['patient_name']); ?></span>
                                    <span class="table-note"><?php echo sanitize($bill['patient_code']); ?></span>
                                </td>
                                <td><?php echo formatCurrency($bill['total_amount']); ?></td>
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

<?php include_once '../includes/footer.php'; ?>
