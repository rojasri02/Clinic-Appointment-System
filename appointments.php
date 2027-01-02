
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

require_admin_login();

// Handle appointment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf()) {
        set_flash('danger', 'Your session expired. Please refresh the page and try again.');
    } else {

        $action = $_POST['action'] ?? '';
        $aptId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);

        if (!$aptId || $aptId <= 0) {
            set_flash('danger', 'Invalid appointment ID.');
        } else {

            if ($action === 'confirm') {

                $stmt = $conn->prepare(
                    "UPDATE appointments
                     SET status = 'Confirmed'
                     WHERE id = ? AND status = 'Pending'"
                );

                if ($stmt) {
                    $stmt->bind_param("i", $aptId);
                    $stmt->execute();

                    if ($stmt->affected_rows > 0) {
                        set_flash('success', "Appointment #$aptId marked as Confirmed.");
                    } else {
                        set_flash('danger', 'Appointment not found or already updated.');
                    }

                    $stmt->close();
                } else {
                    set_flash('danger', 'Unable to update appointment.');
                }

            } elseif ($action === 'complete') {

                $stmt = $conn->prepare(
                    "UPDATE appointments
                     SET status = 'Completed'
                     WHERE id = ? AND status IN ('Pending', 'Confirmed')"
                );

                if ($stmt) {
                    $stmt->bind_param("i", $aptId);
                    $stmt->execute();

                    if ($stmt->affected_rows > 0) {
                        set_flash('success', "Appointment #$aptId marked as Completed.");
                    } else {
                        set_flash('danger', 'Appointment not found or already updated.');
                    }

                    $stmt->close();
                } else {
                    set_flash('danger', 'Unable to update appointment.');
                }

            } elseif ($action === 'cancel') {

                $stmt = $conn->prepare(
                    "UPDATE appointments
                     SET status = 'Cancelled'
                     WHERE id = ? AND status IN ('Pending', 'Confirmed')"
                );

                if ($stmt) {
                    $stmt->bind_param("i", $aptId);
                    $stmt->execute();

                    if ($stmt->affected_rows > 0) {
                        set_flash('success', "Appointment #$aptId marked as Cancelled.");
                    } else {
                        set_flash('danger', 'Appointment not found or already updated.');
                    }

                    $stmt->close();
                } else {
                    set_flash('danger', 'Unable to cancel appointment.');
                }

            } elseif ($action === 'delete') {

                $stmt = $conn->prepare(
                    "DELETE FROM appointments WHERE id = ?"
                );

                if ($stmt) {
                    $stmt->bind_param("i", $aptId);
                    $stmt->execute();

                    if ($stmt->affected_rows > 0) {
                        set_flash('success', "Appointment #$aptId deleted successfully.");
                    } else {
                        set_flash('danger', 'Appointment record could not be found.');
                    }

                    $stmt->close();
                } else {
                    set_flash('danger', 'Unable to delete appointment.');
                }

            } else {
                set_flash('danger', 'Invalid action.');
            }
        }
    }

    header('Location: appointments.php');
    exit;
}

// Fetch appointments from database
$appointments = [];

$result = $conn->query(
    "SELECT id, patient_name, email, phone, gender, doctor,
            appointment_date, appointment_time, reason, status
     FROM appointments
     ORDER BY id DESC"
);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
} else {
    die("Unable to fetch appointments: " . $conn->error);
}

// Generate reverse serial numbers
// Cancelled appointments are excluded.
$activeAppointmentCount = 0;

foreach ($appointments as $appointment) {
    $currentStatus = strtolower(trim($appointment['status'] ?? 'pending'));

    if ($currentStatus !== 'cancelled') {
        $activeAppointmentCount++;
    }
}

// Assign numbers from bottom to top
$serialNumber = $activeAppointmentCount;

foreach ($appointments as &$appointment) {
    $currentStatus = strtolower(trim($appointment['status'] ?? 'pending'));

    if ($currentStatus === 'cancelled') {
        $appointment['display_number'] = null;
    } else {
        $appointment['display_number'] = $serialNumber;
        $serialNumber--;
    }
}

unset($appointment);

$flash = get_flash();

$pageTitle = 'Appointments — ROJA Clinic Appointment System';
$pageDescription = 'View, search, filter, sort, and manage clinic appointments.';
$activePage = 'appointments.php';
$breadcrumbName = 'Appointments';

$pageModals = '
<div class="modal fade" id="viewAppointmentModal" tabindex="-1"
     aria-labelledby="viewAppointmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h2 class="modal-title fs-5 fw-semibold" id="viewAppointmentModalLabel">
                    Appointment Details
                </h2>

                <button type="button" class="btn-close"
                        data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="detail-kv-row"><span class="detail-kv-label">Appointment ID</span><span class="detail-kv-value" id="modalAptId">—</span></div>
                <div class="detail-kv-row"><span class="detail-kv-label">Patient</span><span class="detail-kv-value" id="modalAptPatient">—</span></div>
                <div class="detail-kv-row"><span class="detail-kv-label">Email</span><span class="detail-kv-value" id="modalAptEmail">—</span></div>
                <div class="detail-kv-row"><span class="detail-kv-label">Phone</span><span class="detail-kv-value" id="modalAptPhone">—</span></div>
                <div class="detail-kv-row"><span class="detail-kv-label">Gender</span><span class="detail-kv-value" id="modalAptGender">—</span></div>
                <div class="detail-kv-row"><span class="detail-kv-label">Doctor</span><span class="detail-kv-value" id="modalAptDoctor">—</span></div>
                <div class="detail-kv-row"><span class="detail-kv-label">Date</span><span class="detail-kv-value" id="modalAptDate">—</span></div>
                <div class="detail-kv-row"><span class="detail-kv-label">Time</span><span class="detail-kv-value" id="modalAptTime">—</span></div>
                <div class="detail-kv-row"><span class="detail-kv-label">Status</span><span class="detail-kv-value" id="modalAptStatus">—</span></div>
                <div class="detail-kv-row"><span class="detail-kv-label">Reason</span><span class="detail-kv-value" id="modalAptReason">—</span></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary"
                        data-bs-dismiss="modal">Close</button>
                <a href="booking.php" class="btn btn-primary">Book New Slot</a>
            </div>

        </div>
    </div>
</div>';

include __DIR__ . '/header.php';
include __DIR__ . '/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Appointments</h1>
        <p class="page-subtitle">
            Search, filter, sort, and manage scheduled outpatient consultations.
        </p>
    </div>

    <a href="booking.php" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i>
        <span>Book Appointment</span>
    </a>
</div>

<?php if ($flash): ?>
    <div id="appointmentsAlert" class="mb-3" aria-live="polite">
        <?php echo render_alert($flash['type'], $flash['message']); ?>
    </div>
<?php else: ?>
    <div id="appointmentsAlert" class="mb-3 d-none" aria-live="polite"></div>
<?php endif; ?>

<section class="surface-card">

    <div class="surface-card-header">
        <div class="d-flex flex-column gap-3 w-100">

            <div class="d-flex flex-column flex-lg-row
                        align-items-stretch align-items-lg-center
                        gap-3 justify-content-between">

                <div class="search-field flex-grow-1" style="max-width: 420px;">
                    <i class="bi bi-search" aria-hidden="true"></i>

                    <input
                        type="search"
                        id="appointmentSearch"
                        class="form-control"
                        data-search-url="search_appointments.php"
                        placeholder="Search patient, doctor, email, or ID..."
                        aria-label="Search appointments"
                        autocomplete="off"
                    />
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">

                    <select id="appointmentSort" class="form-select"
                            aria-label="Sort appointments" style="min-width: 180px;">
                        <option value="id-desc">Newest First</option>
                        <option value="id-asc">Oldest First</option>
                        <option value="patient-asc">Patient: A to Z</option>
                        <option value="patient-desc">Patient: Z to A</option>
                        <option value="date-asc">Date: Oldest</option>
                        <option value="date-desc">Date: Newest</option>
                    </select>

                    <select id="appointmentStatusSelect" class="form-select"
                            aria-label="Filter by status" style="min-width: 150px;">
                        <option value="all">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>

                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary active"
                        data-status-filter="all">All</button>
                <button type="button" class="btn btn-sm btn-outline-secondary"
                        data-status-filter="pending">Pending</button>
                <button type="button" class="btn btn-sm btn-outline-secondary"
                        data-status-filter="confirmed">Confirmed</button>
                <button type="button" class="btn btn-sm btn-outline-secondary"
                        data-status-filter="completed">Completed</button>
                <button type="button" class="btn btn-sm btn-outline-secondary"
                        data-status-filter="cancelled">Cancelled</button>
            </div>

        </div>
    </div>

    <div class="surface-card-body">

        <div class="d-flex justify-content-between align-items-center mb-3">

            <span id="appointmentResultCount" class="text-secondary small">
                <?php echo count($appointments); ?> appointments found
            </span>

            <div class="d-flex align-items-center gap-2">
                <label for="appointmentPageSize" class="small text-secondary">Show</label>

                <select id="appointmentPageSize"
                        class="form-select form-select-sm" style="width: 75px;">
                    <option value="5">5</option>
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                </select>
            </div>

        </div>

        <div class="table-responsive">
            <table class="table align-middle">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>

                <tbody id="appointmentsTableBody">

                <?php foreach ($appointments as $row): ?>

                    <?php
                    $aptId = $row['id'];
                    $patient = $row['patient_name'];

                    $statusKey = strtolower(trim($row['status'] ?? 'pending'));
                    $badge = status_badge_meta($statusKey);
                    ?>

                    <tr
                        data-id="<?php echo e($aptId); ?>"
                        data-serial="<?php echo e($row['display_number'] ?? ''); ?>"
                        data-patient="<?php echo e($patient); ?>"
                        data-email="<?php echo e($row['email']); ?>"
                        data-phone="<?php echo e($row['phone']); ?>"
                        data-gender="<?php echo e($row['gender']); ?>"
                        data-doctor="<?php echo e($row['doctor']); ?>"
                        data-date="<?php echo e($row['appointment_date']); ?>"
                        data-time="<?php echo e($row['appointment_time']); ?>"
                        data-reason="<?php echo e($row['reason']); ?>"
                        data-status="<?php echo e($statusKey); ?>"
                        data-status-label="<?php echo e($badge['label']); ?>"
                    >

                        <td class="font-mono-num text-secondary text-nowrap appointment-serial">
                            <?php
                            echo $row['display_number'] !== null
                                ? e($row['display_number'])
                                : '—';
                            ?>
                        </td>

                        <td>
                            <span class="table-cell-primary">
                                <?php echo e($patient); ?>
                            </span>
                        </td>

                        <td><?php echo e($row['doctor']); ?></td>

                        <td class="font-mono-num text-nowrap">
                            <?php echo e($row['appointment_date']); ?>
                        </td>

                        <td class="font-mono-num text-nowrap">
                            <?php echo e($row['appointment_time']); ?>
                        </td>

                        <td><?php echo e($row['reason']); ?></td>

                        <td>
                            <span class="status-badge <?php echo e($badge['class']); ?>">
                                <i class="bi <?php echo e($badge['icon']); ?>"></i>
                                <?php echo e($badge['label']); ?>
                            </span>
                        </td>

                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex gap-1 align-items-center">

                                <!-- View button: all statuses -->
                                <button type="button"
                                        class="btn-icon-action"
                                        title="View Details"
                                        aria-label="View appointment details"
                                        data-action="view-appointment"
                                        data-bs-toggle="modal"
                                        data-bs-target="#viewAppointmentModal">
                                    <i class="bi bi-eye"></i>
                                </button>

                                <?php if (in_array($statusKey, ['pending', 'confirmed'], true)): ?>

                                    <!-- Edit -->
                                    <a href="edit_appointment.php?id=<?php echo e($aptId); ?>"
                                       class="btn-icon-action"
                                       title="Edit Appointment"
                                       aria-label="Edit appointment">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                <?php endif; ?>

                                <?php if ($statusKey === 'pending'): ?>

                                    <!-- Confirm -->
                                    <form method="POST" action="appointments.php" class="d-inline">
                                        <?php echo csrf_field(); ?>

                                        <input type="hidden" name="action" value="confirm">
                                        <input type="hidden" name="appointment_id"
                                               value="<?php echo e($aptId); ?>">

                                        <button type="submit"
                                                class="btn-icon-action"
                                                title="Confirm Appointment"
                                                aria-label="Confirm appointment">
                                            <i class="bi bi-check-circle"></i>
                                        </button>
                                    </form>

                                <?php endif; ?>

                                <?php if (in_array($statusKey, ['pending', 'confirmed'], true)): ?>

                                    <!-- Complete -->
                                    <form method="POST" action="appointments.php" class="d-inline">
                                        <?php echo csrf_field(); ?>

                                        <input type="hidden" name="action" value="complete">
                                        <input type="hidden" name="appointment_id"
                                               value="<?php echo e($aptId); ?>">

                                        <button type="submit"
                                                class="btn-icon-action"
                                                title="Mark Completed"
                                                aria-label="Mark appointment completed">
                                            <i class="bi bi-check2"></i>
                                        </button>
                                    </form>

                                    <!-- Cancel -->
                                    <form method="POST"
                                          action="appointments.php"
                                          class="d-inline"
                                          data-confirm="Cancel appointment #<?php echo e($aptId); ?>?">

                                        <?php echo csrf_field(); ?>

                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="appointment_id"
                                               value="<?php echo e($aptId); ?>">

                                        <button type="submit"
                                                class="btn-icon-action btn-delete"
                                                title="Cancel Appointment"
                                                aria-label="Cancel appointment">
                                            <i class="bi bi-x-circle"></i>
                                        </button>
                                    </form>

                                <?php endif; ?>

                                <!-- Delete button: all statuses -->
                                <form method="POST"
                                      action="appointments.php"
                                      class="d-inline"
                                      data-confirm="Permanently delete appointment No. <?php echo $row['display_number'] !== null ? e($row['display_number']) : '—'; ?>?"

                                    <?php echo csrf_field(); ?>

                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="appointment_id"
                                           value="<?php echo e($aptId); ?>">

                                    <button type="submit"
                                            class="btn-icon-action btn-delete"
                                            title="Delete Appointment"
                                            aria-label="Delete appointment">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>

                            </div>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>
            </table>
        </div>

        <div id="appointmentsEmptyState" class="text-center py-4 d-none">
            <i class="bi bi-calendar-x fs-2 text-secondary"></i>
            <p class="mt-2 mb-0 text-secondary">No appointments found.</p>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">

            <span id="appointmentPageInfo" class="small text-secondary">
                Page 1 of 1
            </span>

            <div class="d-flex gap-2">

                <button type="button" id="appointmentPrevPage"
                        class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-chevron-left"></i> Previous
                </button>

                <button type="button" id="appointmentNextPage"
                        class="btn btn-sm btn-outline-secondary">
                    Next <i class="bi bi-chevron-right"></i>
                </button>

            </div>

        </div>

    </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
