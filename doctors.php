<?php
require_once __DIR__ . '/config.php';
require_admin_login();

$errors = [];
$openModalOnError = false;
$modalMode = 'add';
$modalForm = [
    'doctor_id' => '',
    'name' => '',
    'specialization' => '',
    'email' => '',
    'phone' => '',
    'availability' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Your session expired. Please refresh the page and try again.');
        header('Location: doctors.php');
        exit;
    }

    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete') {
        $deleteId = trim($_POST['doctor_id'] ?? '');
        $removed = false;
        foreach ($_SESSION['doctors'] as $index => $doc) {
            if ($doc['id'] === $deleteId) {
                $name = $doc['name'];
                array_splice($_SESSION['doctors'], $index, 1);
                set_flash('info', 'Doctor profile for ' . $name . ' (' . $deleteId . ') removed from session.');
                $removed = true;
                break;
            }
        }
        if (!$removed) {
            set_flash('danger', 'Doctor profile could not be found.');
        }
        header('Location: doctors.php');
        exit;
    }

    // Add or Edit doctor
    $modalForm['doctor_id'] = trim($_POST['doctor_id'] ?? '');
    $modalForm['name'] = trim($_POST['name'] ?? '');
    $modalForm['specialization'] = trim($_POST['specialization'] ?? '');
    $modalForm['email'] = trim($_POST['email'] ?? '');
    $modalForm['phone'] = trim($_POST['phone'] ?? '');
    $modalForm['availability'] = trim($_POST['availability'] ?? '');
    $modalMode = $modalForm['doctor_id'] !== '' ? 'edit' : 'add';

    if ($modalForm['name'] === '') {
        $errors[] = 'Doctor name is required.';
    }
    if ($modalForm['specialization'] === '') {
        $errors[] = 'Specialization is required.';
    }
    if ($modalForm['email'] === '' || !filter_var($modalForm['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if ($modalForm['phone'] === '' || !is_valid_phone($modalForm['phone'])) {
        $errors[] = 'A valid phone number (10 to 15 digits) is required.';
    }
    if ($modalForm['availability'] === '') {
        $errors[] = 'Availability schedule is required.';
    }

    if (empty($errors)) {
        if ($modalMode === 'edit') {
            $updated = false;
            foreach ($_SESSION['doctors'] as $index => $doc) {
                if ($doc['id'] === $modalForm['doctor_id']) {
                    $_SESSION['doctors'][$index] = [
                        'id' => $doc['id'],
                        'name' => $modalForm['name'],
                        'specialization' => $modalForm['specialization'],
                        'email' => $modalForm['email'],
                        'phone' => $modalForm['phone'],
                        'availability' => $modalForm['availability'],
                        'short_hours' => $modalForm['availability'],
                        'avatar' => $doc['avatar'] ?? '',
                    ];
                    $updated = true;
                    break;
                }
            }
            if ($updated) {
                set_flash('success', 'Updated ' . $modalForm['name'] . ' (' . $modalForm['doctor_id'] . ') in session.');
            } else {
                set_flash('danger', 'Unable to locate doctor profile to update.');
            }
        } else {
            $newId = next_record_id($_SESSION['doctors'] ?? [], 'DR', 201);
            array_unshift($_SESSION['doctors'], [
                'id' => $newId,
                'name' => $modalForm['name'],
                'specialization' => $modalForm['specialization'],
                'email' => $modalForm['email'],
                'phone' => $modalForm['phone'],
                'availability' => $modalForm['availability'],
                'short_hours' => $modalForm['availability'],
                'avatar' => '',
            ]);
            set_flash('success', 'Added ' . $modalForm['name'] . ' (' . $newId . ') to session directory.');
        }

        header('Location: doctors.php');
        exit;
    }

    $openModalOnError = true;
}

$doctors = $_SESSION['doctors'] ?? [];
$doctorCount = count($doctors);
$flash = get_flash();

$pageTitle = 'Doctors — ROJA Clinic Appointment System';
$pageDescription = 'Browse and manage clinic physicians, specializations, contact details, and schedules.';
$activePage = 'doctors.php';
$breadcrumbName = 'Doctors';

ob_start();
?>
    <!-- View Doctor Modal -->
    <div
      class="modal fade"
      id="viewDoctorModal"
      tabindex="-1"
      aria-labelledby="viewDoctorModalLabel"
      aria-hidden="true"
    >
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title fs-5 fw-semibold" id="viewDoctorModalLabel">Doctor Details</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="detail-kv-row">
              <span class="detail-kv-label">Doctor ID</span>
              <span class="detail-kv-value font-mono-num" id="viewDoctorId">—</span>
            </div>
            <div class="detail-kv-row">
              <span class="detail-kv-label">Name</span>
              <span class="detail-kv-value" id="viewDoctorName">—</span>
            </div>
            <div class="detail-kv-row">
              <span class="detail-kv-label">Specialization</span>
              <span class="detail-kv-value" id="viewDoctorSpec">—</span>
            </div>
            <div class="detail-kv-row">
              <span class="detail-kv-label">Email</span>
              <span class="detail-kv-value" id="viewDoctorEmail">—</span>
            </div>
            <div class="detail-kv-row">
              <span class="detail-kv-label">Phone</span>
              <span class="detail-kv-value font-mono-num" id="viewDoctorPhone">—</span>
            </div>
            <div class="detail-kv-row">
              <span class="detail-kv-label">Availability</span>
              <span class="detail-kv-value" id="viewDoctorAvail">—</span>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            <a href="booking.php" class="btn btn-primary">Book Appointment</a>
          </div>
        </div>
      </div>
    </div>

    <!-- Add / Edit Doctor Modal -->
    <div
      class="modal fade"
      id="doctorFormModal"
      tabindex="-1"
      aria-labelledby="doctorFormModalLabel"
      aria-hidden="true"
      <?php echo $openModalOnError ? 'data-auto-open="true"' : ''; ?>
    >
      <div class="modal-dialog modal-dialog-centered">
        <form id="doctorForm" method="POST" action="doctors.php" class="modal-content" novalidate>
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="save" />
          <input type="hidden" name="doctor_id" id="dfId" value="<?php echo e($modalForm['doctor_id']); ?>" />

          <div class="modal-header">
            <h2 class="modal-title fs-5 fw-semibold" id="doctorFormModalLabel">
              <?php echo $modalMode === 'edit' ? 'Edit Doctor (' . e($modalForm['doctor_id']) . ')' : 'Add New Doctor'; ?>
            </h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
<?php if ($openModalOnError && !empty($errors)): ?>
            <div class="mb-3"><?php echo render_error_list($errors); ?></div>
<?php endif; ?>
            <div class="row g-3">
              <div class="col-12">
                <label for="dfName" class="form-label">Doctor Name *</label>
                <input type="text" class="form-control" id="dfName" name="name" value="<?php echo e($modalForm['name']); ?>" placeholder="Dr. Full Name" required />
              </div>
              <div class="col-12">
                <label for="dfSpec" class="form-label">Specialization *</label>
                <input type="text" class="form-control" id="dfSpec" name="specialization" value="<?php echo e($modalForm['specialization']); ?>" placeholder="e.g., Cardiology" required />
              </div>
              <div class="col-12 col-sm-6">
                <label for="dfEmail" class="form-label">Email *</label>
                <input type="email" class="form-control" id="dfEmail" name="email" value="<?php echo e($modalForm['email']); ?>" placeholder="name@rojaclinic.com" required />
              </div>
              <div class="col-12 col-sm-6">
                <label for="dfPhone" class="form-label">Phone *</label>
                <input type="tel" class="form-control" id="dfPhone" name="phone" value="<?php echo e($modalForm['phone']); ?>" placeholder="+91 98410 00000" required />
              </div>
              <div class="col-12">
                <label for="dfAvail" class="form-label">Availability *</label>
                <input type="text" class="form-control" id="dfAvail" name="availability" value="<?php echo e($modalForm['availability']); ?>" placeholder="Mon – Fri, 09:00 AM – 01:00 PM" required />
              </div>
            </div>
            <p class="small text-secondary mt-3 mb-0">
              Submitted via PHP POST and stored temporarily in <code>$_SESSION</code>.
            </p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" id="doctorFormSubmitBtn" class="btn btn-primary">
              <?php echo $modalMode === 'edit' ? 'Save Changes' : 'Add Doctor'; ?>
            </button>
          </div>
        </form>
      </div>
    </div>
<?php
$pageModals = ob_get_clean();

include __DIR__ . '/header.php';
include __DIR__ . '/navbar.php';
?>
          <div class="page-header">
            <div>
              <h1 class="page-title">Doctors</h1>
              <p class="page-subtitle">
                Manage clinic physicians, specialties, and consultation schedules.
              </p>
            </div>
            <button
              type="button"
              id="openAddDoctorBtn"
              class="btn btn-primary"
              data-bs-toggle="modal"
              data-bs-target="#doctorFormModal"
            >
              <i class="bi bi-plus-lg"></i>
              <span>Add Doctor</span>
            </button>
          </div>

          <?php if ($flash): ?>
            <div id="doctorsAlert" class="mb-3" aria-live="polite">
              <?php echo render_alert($flash['type'], $flash['message']); ?>
            </div>
          <?php elseif (!empty($errors)): ?>
            <div id="doctorsAlert" class="mb-3" aria-live="polite">
              <?php echo render_error_list($errors); ?>
            </div>
          <?php else: ?>
            <div id="doctorsAlert" class="mb-3 d-none" aria-live="polite"></div>
          <?php endif; ?>

          <!-- Search & Count Toolbar -->
          <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2 mb-4">
            <div class="search-field" style="max-width: 340px">
              <i class="bi bi-search" aria-hidden="true"></i>
              <input
                type="search"
                id="doctorSearch"
                class="form-control"
                placeholder="Search doctor or specialization..."
                aria-label="Search doctors"
              />
            </div>
            <span id="doctorResultCount" class="small text-secondary text-nowrap">
              <?php echo e($doctorCount); ?> <?php echo $doctorCount === 1 ? 'doctor' : 'doctors'; ?> listed
            </span>
          </div>

          <!-- Doctor Cards Grid -->
          <div id="doctorsGrid" class="row g-3">
<?php foreach ($doctors as $doc): ?>
            <div
              class="col-12 col-md-6 col-xl-4"
              data-doctor-card
              data-id="<?php echo e($doc['id']); ?>"
              data-name="<?php echo e($doc['name']); ?>"
              data-spec="<?php echo e($doc['specialization']); ?>"
              data-email="<?php echo e($doc['email']); ?>"
              data-phone="<?php echo e($doc['phone']); ?>"
              data-avail="<?php echo e($doc['availability']); ?>"
            >
              <article class="doctor-card">
                <div class="d-flex align-items-center gap-3">
<?php if (!empty($doc['avatar'])): ?>
                  <img
                    src="<?php echo e($doc['avatar']); ?>"
                    alt="<?php echo e($doc['name']); ?>"
                    class="avatar-md"
                    referrerpolicy="no-referrer"
                  />
<?php else: ?>
                  <div class="avatar-md" aria-hidden="true"><?php echo e(doctor_initials($doc['name'])); ?></div>
<?php endif; ?>
                  <div class="min-w-0">
                    <h2 class="h6 fw-semibold mb-0 text-truncate doc-name"><?php echo e($doc['name']); ?></h2>
                    <p class="small text-secondary mb-0">
                      <span class="doc-spec"><?php echo e($doc['specialization']); ?></span> · <span class="font-mono-num"><?php echo e($doc['id']); ?></span>
                    </p>
                  </div>
                </div>
                <div class="doctor-detail-list">
                  <div class="doctor-detail-row">
                    <i class="bi bi-envelope" aria-hidden="true"></i>
                    <span class="doc-email"><?php echo e($doc['email']); ?></span>
                  </div>
                  <div class="doctor-detail-row">
                    <i class="bi bi-telephone" aria-hidden="true"></i>
                    <span class="font-mono-num doc-phone"><?php echo e($doc['phone']); ?></span>
                  </div>
                  <div class="doctor-detail-row">
                    <i class="bi bi-clock" aria-hidden="true"></i>
                    <span class="doc-avail"><?php echo e($doc['availability']); ?></span>
                  </div>
                </div>
                <div class="d-flex align-items-center justify-content-between gap-2 mt-auto pt-2">
                  <a href="booking.php?doctor=<?php echo urlencode($doc['id']); ?>" class="btn btn-outline-secondary btn-sm">
                    Book Slot
                  </a>
                  <div class="d-inline-flex gap-1 align-items-center">
                    <button
                      type="button"
                      class="btn-icon-action"
                      title="View Doctor"
                      aria-label="View <?php echo e($doc['name']); ?>"
                      data-action="view-doctor"
                      data-bs-toggle="modal"
                      data-bs-target="#viewDoctorModal"
                    >
                      <i class="bi bi-eye"></i>
                    </button>
                    <button
                      type="button"
                      class="btn-icon-action"
                      title="Edit Doctor"
                      aria-label="Edit <?php echo e($doc['name']); ?>"
                      data-action="edit-doctor"
                      data-bs-toggle="modal"
                      data-bs-target="#doctorFormModal"
                    >
                      <i class="bi bi-pencil"></i>
                    </button>
                    <form method="POST" action="doctors.php" class="d-inline" data-confirm="Delete doctor <?php echo e($doc['name']); ?>?">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="delete" />
                      <input type="hidden" name="doctor_id" value="<?php echo e($doc['id']); ?>" />
                      <button
                        type="submit"
                        class="btn-icon-action btn-delete"
                        title="Delete Doctor"
                        aria-label="Delete <?php echo e($doc['name']); ?>"
                      >
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </div>
                </div>
              </article>
            </div>
<?php endforeach; ?>
          </div>

          <div id="doctorsEmptyState" class="surface-card empty-state<?php echo empty($doctors) ? '' : ' d-none'; ?>">
            <i class="bi bi-person-badge" aria-hidden="true"></i>
            <p class="fw-semibold text-dark mb-1">No matching doctors</p>
            <p class="small mb-0">Try another search query or add a new doctor to the roster.</p>
          </div>
<?php include __DIR__ . '/footer.php'; ?>
