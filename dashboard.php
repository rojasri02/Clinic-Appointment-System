
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

require_admin_login();

// Existing session data for dashboard lists
$appointments = $_SESSION['appointments'] ?? [];
$patients = $_SESSION['patients'] ?? [];
$doctors = $_SESSION['doctors'] ?? [];
$admin = $_SESSION['admin'] ?? ['name' => 'Roja Sri'];

// Get total counts directly from MySQL database
function getDashboardCount($conn, $sql)
{
    $result = $conn->query($sql);

    if ($result) {
        $row = $result->fetch_assoc();
        return (int) ($row['total'] ?? 0);
    }

    error_log('Dashboard database query error: ' . $conn->error);
    return 0;
}

$totalPatients = getDashboardCount(
    $conn,
    "SELECT COUNT(*) AS total FROM patients"
);

$totalDoctors = getDashboardCount(
    $conn,
    "SELECT COUNT(*) AS total FROM doctors"
);

$totalAppointments = getDashboardCount(
    $conn,
    "SELECT COUNT(*) AS total FROM appointments"
);

$pendingAppointments = getDashboardCount(
    $conn,
    "SELECT COUNT(*) AS total FROM appointments
     WHERE LOWER(TRIM(status)) = 'pending'"
);

$confirmedAppointments = getDashboardCount(
    $conn,
    "SELECT COUNT(*) AS total FROM appointments
     WHERE LOWER(TRIM(status)) = 'confirmed'"
);

// Existing session-based lists
// Fetch latest appointments directly from MySQL
$recentAppointments = [];

$recentResult = $conn->query(
    "SELECT
        id,
        patient_name AS patient,
        doctor AS doctor_name,
        appointment_date AS date,
        appointment_time AS time,
        reason,
        status,
        '' AS specialization
     FROM appointments
     ORDER BY id DESC
     LIMIT 5"
);

if ($recentResult) {
    while ($row = $recentResult->fetch_assoc()) {
        $recentAppointments[] = $row;
    }
}

// Doctors On Duty
$dutyDoctors = array_slice($doctors, 0, 5);

$flash = get_flash();

$pageTitle = 'Admin Dashboard — ROJA Clinic Appointment System';
$pageDescription = 'Clinic overview dashboard displaying patients, doctors, appointment counts, and recent bookings.';
$activePage = 'dashboard.php';
$breadcrumbName = 'Dashboard';

include __DIR__ . '/header.php';
include __DIR__ . '/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">
            Good day, <?php echo e($admin['name']); ?>
        </h1>

        <p class="page-subtitle">
            <?php echo e(date('l, d F Y')); ?> · Live counts from MySQL database.
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="appointments.php" class="btn btn-outline-secondary">
            <i class="bi bi-calendar2-week"></i>
            <span>View All</span>
        </a>

        <a href="booking.php" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i>
            <span>Book Appointment</span>
        </a>
    </div>
</div>

<?php if ($flash): ?>
    <div class="mb-4">
        <?php echo render_alert($flash['type'], $flash['message']); ?>
    </div>
<?php endif; ?>

<!-- KPI Summary Row -->
<section class="row g-3 mb-4" aria-label="Clinic summary metrics">

    <div class="col-12 col-sm-6 col-xl-3">
        <article class="kpi-card">
            <div class="kpi-label">
                <span>Total Patients</span>
                <span class="kpi-icon kpi-icon-blue">
                    <i class="bi bi-people"></i>
                </span>
            </div>

            <div class="kpi-value">
                <?php echo e($totalPatients); ?>
            </div>

            <div class="kpi-meta">Registered patients in database</div>
        </article>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <article class="kpi-card">
            <div class="kpi-label">
                <span>Total Doctors</span>
                <span class="kpi-icon kpi-icon-navy">
                    <i class="bi bi-person-badge"></i>
                </span>
            </div>

            <div class="kpi-value">
                <?php echo e($totalDoctors); ?>
            </div>

            <div class="kpi-meta">Doctors registered in database</div>
        </article>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <article class="kpi-card">
            <div class="kpi-label">
                <span>Total Appointments</span>
                <span class="kpi-icon kpi-icon-green">
                    <i class="bi bi-calendar-check"></i>
                </span>
            </div>

            <div class="kpi-value">
                <?php echo e($totalAppointments); ?>
            </div>

            <div class="kpi-meta">
                <?php echo e($confirmedAppointments); ?> confirmed bookings
            </div>
        </article>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <article class="kpi-card">
            <div class="kpi-label">
                <span>Pending Appointments</span>
                <span class="kpi-icon kpi-icon-amber">
                    <i class="bi bi-hourglass-split"></i>
                </span>
            </div>

            <div class="kpi-value">
                <?php echo e($pendingAppointments); ?>
            </div>

            <div class="kpi-meta">
                Awaiting front-desk confirmation
            </div>
        </article>
    </div>

</section>

<!-- Main Two-Column Section -->
<div class="row g-4">

    <!-- Recent Appointments -->
    <div class="col-12 col-xl-8">
        <section class="surface-card h-100">

            <div class="surface-card-header">
                <div>
                    <h2 class="surface-card-title">
                        Recent Appointments
                    </h2>

                    <p class="small text-secondary mb-0">
                        Latest outpatient bookings
                    </p>
                </div>

                <a href="appointments.php"
                   class="small fw-semibold text-nowrap">
                    Open appointment list
                    <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table clinic-table align-middle">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Date &amp; Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($recentAppointments)): ?>

                        <tr>
                            <td colspan="5"
                                class="text-center text-secondary py-4">
                                No appointments scheduled yet.
                                <a href="booking.php">
                                    Book the first appointment
                                </a>.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($recentAppointments as $apt): ?>

                            <?php
                            $badge = status_badge_meta(
                                $apt['status'] ?? 'Pending'
                            );
                            ?>

                            <tr>
                                <td class="font-mono-num text-secondary">
                                    <?php echo e($apt['id']); ?>
                                </td>

                                <td>
                                    <span class="table-cell-primary">
                                        <?php echo e($apt['patient']); ?>
                                    </span>

                                    <span class="table-cell-secondary">
                                        <?php echo e($apt['reason']); ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="table-cell-primary">
                                        <?php echo e($apt['doctor_name']); ?>
                                    </span>

                                    <span class="table-cell-secondary">
                                        <?php echo e($apt['specialization']); ?>
                                    </span>
                                </td>

                                <td class="text-nowrap">
                                    <span class="table-cell-primary font-mono-num">
                                        <?php echo e(format_display_date($apt['date'])); ?>
                                    </span>

                                    <span class="table-cell-secondary font-mono-num">
                                        <?php echo e($apt['time']); ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="status-badge <?php echo e($badge['class']); ?>">
                                        <i class="bi <?php echo e($badge['icon']); ?>"></i>
                                        <?php echo e($badge['label']); ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>

        </section>
    </div>

    <!-- Doctors On Duty -->
    <div class="col-12 col-xl-4">
        <section class="surface-card h-100">

            <div class="surface-card-header">
                <div>
                    <h2 class="surface-card-title">
                        Doctors On Duty
                    </h2>

                    <p class="small text-secondary mb-0">
                        Clinic availability
                    </p>
                </div>

                <a href="doctors.php"
                   class="small fw-semibold text-nowrap">
                    Directory
                </a>
            </div>

            <div class="surface-card-body">

                <?php foreach ($dutyDoctors as $doc): ?>

                    <div class="schedule-item">

                        <div class="d-flex align-items-center gap-3 min-w-0">

                            <?php if (!empty($doc['avatar'])): ?>

                                <img
                                    src="<?php echo e($doc['avatar']); ?>"
                                    alt="<?php echo e($doc['name']); ?>"
                                    class="avatar-sm"
                                    referrerpolicy="no-referrer"
                                />

                            <?php else: ?>

                                <div class="avatar-sm" aria-hidden="true">
                                    <?php echo e(doctor_initials($doc['name'])); ?>
                                </div>

                            <?php endif; ?>

                            <div class="min-w-0">

                                <div class="small fw-semibold text-truncate">
                                    <?php echo e($doc['name']); ?>
                                </div>

                                <div class="text-secondary text-truncate"
                                     style="font-size: 0.78rem">

                                    <?php echo e($doc['specialization']); ?>
                                    ·
                                    <?php echo e($doc['short_hours'] ?? $doc['availability']); ?>

                                </div>

                            </div>
                        </div>

                        <a
                            href="booking.php?doctor=<?php echo urlencode($doc['id']); ?>"
                            class="btn btn-outline-secondary btn-sm py-1 px-2"
                            style="min-height: 32px; font-size: 0.78rem"
                        >
                            Book
                        </a>

                    </div>

                <?php endforeach; ?>

                <div class="mt-4 pt-3 border-top">

                    <p class="small text-secondary mb-2">
                        Quick Actions
                    </p>

                    <div class="d-grid gap-2">

                        <a href="patients.php"
                           class="btn btn-outline-secondary btn-sm justify-content-start">
                            <i class="bi bi-person-plus"></i>
                            <span>Manage Patient Records</span>
                        </a>

                        <a href="profile.php"
                           class="btn btn-outline-secondary btn-sm justify-content-start">
                            <i class="bi bi-gear"></i>
                            <span>Admin Account Settings</span>
                        </a>

                    </div>
                </div>

            </div>
        </section>
    </div>

</div>

<?php include __DIR__ . '/footer.php'; ?>
