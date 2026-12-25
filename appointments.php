
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

require_admin_login();

// Handle Confirm, Complete and Delete actions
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
                    "UPDATE appointments SET status = 'Confirmed' WHERE id = ? AND status = 'Pending'"
                );
                $stmt->bind_param("i", $aptId);
                $stmt->execute();

                if ($stmt->affected_rows > 0) {
                    set_flash('success', "Appointment #$aptId marked as Confirmed.");
                } else {
                    set_flash('danger', 'Appointment not found or already updated.');
                }
                $stmt->close();

            } elseif ($action === 'complete') {

                $stmt = $conn->prepare(
                    "UPDATE appointments SET status = 'Completed' WHERE id = ?"
                );
                $stmt->bind_param("i", $aptId);
                $stmt->execute();

                if ($stmt->affected_rows > 0) {
                    set_flash('success', "Appointment #$aptId marked as Completed.");
                } else {
                    set_flash('danger', 'Appointment not found or already completed.');
                }
                $stmt->close();

            } elseif ($action === 'delete') {

                $stmt = $conn->prepare(
                    "DELETE FROM appointments WHERE id = ?"
                );
                $stmt->bind_param("i", $aptId);
                $stmt->execute();

                if ($stmt->affected_rows > 0) {
                    set_flash('success', "Appointment #$aptId deleted successfully.");
                } else {
                    set_flash('danger', 'Appointment record could not be found.');
                }
                $stmt->close();

            } else {
                set_flash('danger', 'Invalid action.');
            }
        }
    }

    header('Location: appointments.php');
    exit;
}

// Fetch appointments from MySQL database
$appointments = [];

$result = $conn->query(
    "SELECT id, patient_name, email, phone, gender, doctor,
            appointment_date, appointment_time, reason, status, created_at
     FROM appointments
     ORDER BY id DESC"
);

if ($result) {
    while ($row = $result->fetch_assoc()) {

        $appointments[] = [
            'id' => $row['id'],
            'patient' => $row['patient_name'],
            'email' => $row['email'],
            'phone' => $row['phone'],
            'gender' => $row['gender'],
            'doctor_name' => $row['doctor'],
            'date' => $row['appointment_date'],
            'time' => $row['appointment_time'],
            'reason' => $row['reason'],
            'status' => $row['status'] ?: 'Pending'
        ];
    }
}

$flash = get_flash();
$totalCount = count($appointments);

$pageTitle = 'Appointments — ROJA Clinic Appointment System';
$pageDescription = 'View, search, filter, and manage clinic appointments with Confirmed, Pending, and Completed statuses.';
$activePage = 'appointments.php';
$breadcrumbName = 'Appointments';

$pageModals = '
    <!-- View Appointment Modal -->
    <div
      class="modal fade"
      id="viewAppointmentModal"
      tabindex="-1"
      aria-labelledby="viewAppointmentModalLabel"
      aria-hidden="true"
    >
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title fs-5 fw-semibold" id="viewAppointmentModalLabel">
              Appointment Details
            </h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>

          <div class="modal-body">

            <div class="detail-kv-row">
              <span class="detail-kv-label">Appointment ID</span>
              <span class="detail-kv-value font-mono-num" id="modalAptId">—</span>
            </div>

            <div class="detail-kv-row">
              <span class="detail-kv-label">Patient</span>
              <span class="detail-kv-value" id="modalAptPatient">—</span>
            </div>

            <div class="detail-kv-row">
              <span class="detail-kv-label">Email</span>
              <span class="detail-kv-value" id="modalAptEmail">—</span>
            </div>

            <div class="detail-kv-row">
              <span class="detail-kv-label">Phone</span>
              <span class="detail-kv-value" id="modalAptPhone">—</span>
            </div>

            <div class="detail-kv-row">
              <span class="detail-kv-label">Gender</span>
              <span class="detail-kv-value" id="modalAptGender">—</span>
            </div>

            <div class="detail-kv-row">
              <span class="detail-kv-label">Doctor</span>
              <span class="detail-kv-value" id="modalAptDoctor">—</span>
            </div>

            <div class="detail-kv-row">
              <span class="detail-kv-label">Date</span>
              <span class="detail-kv-value font-mono-num" id="modalAptDate">—</span>
            </div>

            <div class="detail-kv-row">
              <span class="detail-kv-label">Time</span>
              <span class="detail-kv-value font-mono-num" id="modalAptTime">—</span>
            </div>

            <div class="detail-kv-row">
              <span class="detail-kv-label">Status</span>
              <span class="detail-kv-value" id="modalAptStatus">—</span>
            </div>

            <div class="detail-kv-row">
              <span class="detail-kv-label">Reason</span>
              <span class="detail-kv-value" id="modalAptReason">—</span>
            </div>

          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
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
            Search, filter by status, and review scheduled outpatient consultations.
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
        <div class="d-flex flex-column flex-md-row align-items-stretch align-items-md-center gap-3 w-100 justify-content-between">

            <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2">

                <div class="search-field">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input
                        type="search"
                        id="appointmentSearch"
                        class="form-control"
                        placeholder="Search patient, doctor, or ID..."
                        aria-label="Search appointments"
                    />
                </div>

                <select
                    id="appointmentStatusSelect"
                    class="form-select d-md-none"
                    aria-label="Filter appointments by status"
                >
                    <option value="all" selected>All Statuses</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="pending">Pending</option>
                    <option value="completed">Completed</option>
                </select>

            </div>

            <div class="d-flex flex-wrap align-items-center gap-3">

                <div class="filter-tabs d-none d-md-inline-flex" role="group" aria-label="Status filter">
                    <button type="button" class="filter-tab-btn active" data-status-filter="all">All</button>
                    <button type="button" class="filter-tab-btn" data-status-filter="confirmed">Confirmed</button>
                    <button type="button" class="filter-tab-btn" data-status-filter="pending">Pending</button>
                    <button type="button" class="filter-tab-btn" data-status-filter="completed">Completed</button>
                </div>

                <span id="appointmentResultCount" class="small text-secondary text-nowrap">
                    <?php echo e($totalCount); ?>
                    <?php echo $totalCount === 1 ? 'appointment' : 'appointments'; ?> shown
                </span>

            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table clinic-table align-middle">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Patient Name</th>
                    <th>Doctor Name</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>

            <tbody id="appointmentsTableBody">

<?php foreach ($appointments as $apt): ?>
<?php
    $statusKey = strtolower($apt['status'] ?? 'pending');
    $badge = status_badge_meta($statusKey);
?>

                <tr
                    data-id="<?php echo e($apt['id']); ?>"
                    data-patient="<?php echo e($apt['patient']); ?>"
                    data-email="<?php echo e($apt['email']); ?>"
                    data-phone="<?php echo e($apt['phone']); ?>"
                    data-gender="<?php echo e($apt['gender']); ?>"
                    data-doctor="<?php echo e($apt['doctor_name']); ?>"
                    data-date="<?php echo e($apt['date']); ?>"
                    data-time="<?php echo e($apt['time']); ?>"
                    data-reason="<?php echo e($apt['reason']); ?>"
                    data-status="<?php echo e($statusKey); ?>"
                    data-status-label="<?php echo e($badge['label']); ?>"
                >

                    <td class="font-mono-num text-secondary text-nowrap">
                        <?php echo e($apt['id']); ?>
                    </td>

                    <td>
                        <span class="table-cell-primary">
                            <?php echo e($apt['patient']); ?>
                        </span>
                    </td>

                    <td><?php echo e($apt['doctor_name']); ?></td>

                    <td class="font-mono-num text-nowrap">
                        <?php echo e($apt['date']); ?>
                    </td>

                    <td class="font-mono-num text-nowrap">
                        <?php echo e($apt['time']); ?>
                    </td>

                    <td><?php echo e($apt['reason']); ?></td>

                    <td>
                        <span class="status-badge <?php echo e($badge['class']); ?>">
                            <i class="bi <?php echo e($badge['icon']); ?>"></i>
                            <?php echo e($badge['label']); ?>
                        </span>
                    </td>

                    <td class="text-end text-nowrap">
                        <div class="d-inline-flex gap-1 align-items-center">

                            <!-- View Appointment -->
                            <button
                                type="button"
                                class="btn-icon-action"
                                title="View Details"
                                aria-label="View <?php echo e($apt['id']); ?> details"
                                data-action="view-appointment"
                                data-bs-toggle="modal"
                                data-bs-target="#viewAppointmentModal"
                            >
                                <i class="bi bi-eye"></i>
                            </button>

                            <!-- Edit Appointment -->
                            <a
                                href="edit_appointment.php?id=<?php echo e($apt['id']); ?>"
                                class="btn-icon-action"
                                title="Edit Appointment"
                                aria-label="Edit appointment <?php echo e($apt['id']); ?>"
                            >
                                <i class="bi bi-pencil-square"></i>
                            </a>

<?php if ($statusKey === 'pending'): ?>
                            <!-- Confirm Appointment -->
                            <form method="POST" action="appointments.php" class="d-inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="confirm">
                                <input type="hidden" name="appointment_id" value="<?php echo e($apt['id']); ?>">

                                <button
                                    type="submit"
                                    class="btn-icon-action"
                                    title="Confirm Appointment"
                                    aria-label="Confirm <?php echo e($apt['id']); ?>"
                                >
                                    <i class="bi bi-check-circle"></i>
                                </button>
                            </form>
<?php endif; ?>

<?php if ($statusKey !== 'completed'): ?>
                            <!-- Complete Appointment -->
                            <form method="POST" action="appointments.php" class="d-inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="complete">
                                <input type="hidden" name="appointment_id" value="<?php echo e($apt['id']); ?>">

                                <button
                                    type="submit"
                                    class="btn-icon-action"
                                    title="Mark Completed"
                                    aria-label="Mark <?php echo e($apt['id']); ?> completed"
                                >
                                    <i class="bi bi-check2"></i>
                                </button>
                            </form>
<?php endif; ?>

                            <!-- Delete Appointment -->
                            <form
                                method="POST"
                                action="appointments.php"
                                class="d-inline"
                                data-confirm="Remove appointment <?php echo e($apt['id']); ?>?"
                            >
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="appointment_id" value="<?php echo e($apt['id']); ?>">

                                <button
                                    type="submit"
                                    class="btn-icon-action btn-delete"
                                    title="Delete Appointment"
                                    aria-label="Delete <?php echo e($apt['id']); ?>"
                                >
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

    <div
        id="appointmentsEmptyState"
        class="empty-state<?php echo empty($appointments) ? '' : ' d-none'; ?>"
    >
        <i class="bi bi-calendar-x" aria-hidden="true"></i>
        <p class="fw-semibold text-dark mb-1">No matching appointments</p>
        <p class="small mb-0">
            Try clearing your search term, changing the status filter, or booking a new slot.
        </p>
    </div>

</section>

<?php include __DIR__ . '/footer.php'; ?>
