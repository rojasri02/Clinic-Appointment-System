
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_admin_login();

$allowedGenders = ['Female', 'Male', 'Other'];
$errors = [];
$openModalOnError = false;
$modalMode = 'add';

$modalForm = [
    'patient_id' => '',
    'name' => '',
    'email' => '',
    'phone' => '',
    'gender' => 'Female',
    'dob' => '',
    'address' => '',
];

$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf()) {
        set_flash('danger', 'Your session expired. Please refresh the page and try again.');
        header('Location: patients.php');
        exit;
    }

    $action = $_POST['action'] ?? 'save';

    // DELETE PATIENT
    if ($action === 'delete') {

        $deleteId = trim($_POST['patient_id'] ?? '');

        $stmt = $conn->prepare(
            "DELETE FROM patients WHERE patient_id = ?"
        );

        if ($stmt) {
            $stmt->bind_param("s", $deleteId);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                set_flash('success', 'Patient record (' . $deleteId . ') deleted successfully.');
            } else {
                set_flash('danger', 'Patient record could not be found.');
            }

            $stmt->close();
        } else {
            set_flash('danger', 'Unable to delete patient record.');
        }

        header('Location: patients.php');
        exit;
    }

    // GET FORM VALUES
    $modalForm['patient_id'] = trim($_POST['patient_id'] ?? '');
    $modalForm['name'] = trim($_POST['name'] ?? '');
    $modalForm['email'] = trim($_POST['email'] ?? '');
    $modalForm['phone'] = trim($_POST['phone'] ?? '');
    $modalForm['gender'] = trim($_POST['gender'] ?? 'Female');
    $modalForm['dob'] = trim($_POST['dob'] ?? '');
    $modalForm['address'] = trim($_POST['address'] ?? '');

    $modalMode = $modalForm['patient_id'] !== '' ? 'edit' : 'add';

    // VALIDATION
    if ($modalForm['name'] === '') {
        $errors[] = 'Patient name is required.';
    }

    if (
        $modalForm['email'] === '' ||
        !filter_var($modalForm['email'], FILTER_VALIDATE_EMAIL)
    ) {
        $errors[] = 'A valid email address is required.';
    }

    if (
        $modalForm['phone'] === '' ||
        !is_valid_phone($modalForm['phone'])
    ) {
        $errors[] = 'A valid phone number is required.';
    }

    if (!in_array($modalForm['gender'], $allowedGenders, true)) {
        $errors[] = 'Please choose a valid gender option.';
    }

    if (
        $modalForm['dob'] === '' ||
        !is_valid_date($modalForm['dob'])
    ) {
        $errors[] = 'A valid date of birth is required.';
    } elseif ($modalForm['dob'] > $today) {
        $errors[] = 'Date of birth cannot be in the future.';
    }

    if ($modalForm['address'] === '') {
        $errors[] = 'Patient address is required.';
    }

    // SAVE TO MYSQL
    if (empty($errors)) {

        if ($modalMode === 'edit') {

            $stmt = $conn->prepare(
                "UPDATE patients
                 SET name = ?, email = ?, phone = ?,
                     gender = ?, dob = ?, address = ?
                 WHERE patient_id = ?"
            );

            if ($stmt) {
                $stmt->bind_param(
                    "sssssss",
                    $modalForm['name'],
                    $modalForm['email'],
                    $modalForm['phone'],
                    $modalForm['gender'],
                    $modalForm['dob'],
                    $modalForm['address'],
                    $modalForm['patient_id']
                );

                if ($stmt->execute()) {
                    if ($stmt->affected_rows >= 0) {
                        set_flash(
                            'success',
                            'Patient ' . $modalForm['name'] . ' (' . $modalForm['patient_id'] . ') updated successfully.'
                        );
                    }
                } else {
                    $errors[] = 'Unable to update patient record.';
                }

                $stmt->close();
            } else {
                $errors[] = 'Unable to prepare patient update.';
            }

        } else {

            $tempId = 'TEMP-' . bin2hex(random_bytes(6));

            $stmt = $conn->prepare(
                "INSERT INTO patients
                 (patient_id, name, email, phone, gender, dob, address)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            if ($stmt) {
                $stmt->bind_param(
                    "sssssss",
                    $tempId,
                    $modalForm['name'],
                    $modalForm['email'],
                    $modalForm['phone'],
                    $modalForm['gender'],
                    $modalForm['dob'],
                    $modalForm['address']
                );

                if ($stmt->execute()) {

                    $newDatabaseId = $conn->insert_id;
                    $newPatientId = 'PT-' . str_pad(
                        $newDatabaseId + 1000,
                        4,
                        '0',
                        STR_PAD_LEFT
                    );

                    $stmt->close();

                    $updateStmt = $conn->prepare(
                        "UPDATE patients SET patient_id = ? WHERE id = ?"
                    );

                    if ($updateStmt) {
                        $updateStmt->bind_param(
                            "si",
                            $newPatientId,
                            $newDatabaseId
                        );

                        if ($updateStmt->execute()) {
                            set_flash(
                                'success',
                                'Patient ' . $modalForm['name'] . ' (' . $newPatientId . ') added successfully.'
                            );
                        } else {
                            $errors[] = 'Patient was added, but the patient ID could not be updated.';
                        }

                        $updateStmt->close();
                    } else {
                        $errors[] = 'Unable to generate patient ID.';
                    }

                } else {
                    $errors[] = 'Unable to add patient. Please try again.';
                    $stmt->close();
                }

            } else {
                $errors[] = 'Unable to prepare patient record.';
            }
        }

        if (empty($errors)) {
            header('Location: patients.php');
            exit;
        }
    }

    $openModalOnError = true;
}

// FETCH PATIENTS FROM MYSQL
$patients = [];

$result = $conn->query(
    "SELECT id, patient_id, name, email, phone, gender, dob, address
     FROM patients
     ORDER BY id DESC"
);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $patients[] = $row;
    }
}

$patientCount = count($patients);
$flash = get_flash();

$pageTitle = 'Patients — ROJA Clinic Appointment System';
$pageDescription = 'Manage patient records, contact information, dates of birth, and addresses.';
$activePage = 'patients.php';
$breadcrumbName = 'Patients';

ob_start();
?>

<!-- View Patient Modal -->
<div class="modal fade" id="viewPatientModal" tabindex="-1"
     aria-labelledby="viewPatientModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 fw-semibold" id="viewPatientModalLabel">Patient Record</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="detail-kv-row">
                    <span class="detail-kv-label">Patient ID</span>
                    <span class="detail-kv-value font-mono-num" id="viewPatientId">—</span>
                </div>
                <div class="detail-kv-row">
                    <span class="detail-kv-label">Full Name</span>
                    <span class="detail-kv-value" id="viewPatientName">—</span>
                </div>
                <div class="detail-kv-row">
                    <span class="detail-kv-label">Email</span>
                    <span class="detail-kv-value" id="viewPatientEmail">—</span>
                </div>
                <div class="detail-kv-row">
                    <span class="detail-kv-label">Phone</span>
                    <span class="detail-kv-value font-mono-num" id="viewPatientPhone">—</span>
                </div>
                <div class="detail-kv-row">
                    <span class="detail-kv-label">Gender</span>
                    <span class="detail-kv-value" id="viewPatientGender">—</span>
                </div>
                <div class="detail-kv-row">
                    <span class="detail-kv-label">Date of Birth</span>
                    <span class="detail-kv-value font-mono-num" id="viewPatientDob">—</span>
                </div>
                <div class="detail-kv-row">
                    <span class="detail-kv-label">Address</span>
                    <span class="detail-kv-value" id="viewPatientAddress">—</span>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <a href="booking.php" class="btn btn-primary">Book Appointment</a>
            </div>
        </div>
    </div>
</div>

<!-- Add / Edit Patient Modal -->
<div class="modal fade" id="patientFormModal" tabindex="-1"
     aria-labelledby="patientFormModalLabel" aria-hidden="true"
     <?php echo $openModalOnError ? 'data-auto-open="true"' : ''; ?>>

    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form id="addPatientForm" method="POST" action="patients.php"
              class="modal-content" novalidate>

            <?php echo csrf_field(); ?>

            <input type="hidden" name="action" value="save">
            <input type="hidden" name="patient_id" id="pfId"
                   value="<?php echo e($modalForm['patient_id']); ?>">

            <div class="modal-header">
                <h2 class="modal-title fs-5 fw-semibold" id="patientFormModalLabel">
                    <?php echo $modalMode === 'edit'
                        ? 'Edit Patient (' . e($modalForm['patient_id']) . ')'
                        : 'Add New Patient'; ?>
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">

                <?php if ($openModalOnError && !empty($errors)): ?>
                    <div class="mb-3">
                        <?php echo render_error_list($errors); ?>
                    </div>
                <?php endif; ?>

                <div class="row g-3">

                    <div class="col-12 col-md-6">
                        <label for="pfName" class="form-label">Patient Name *</label>
                        <input type="text" class="form-control" id="pfName"
                               name="name" value="<?php echo e($modalForm['name']); ?>" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="pfEmail" class="form-label">Email *</label>
                        <input type="email" class="form-control" id="pfEmail"
                               name="email" value="<?php echo e($modalForm['email']); ?>" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="pfPhone" class="form-label">Phone *</label>
                        <input type="tel" class="form-control" id="pfPhone"
                               name="phone" value="<?php echo e($modalForm['phone']); ?>"
                               placeholder="+91 98401 22310" required>
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="pfGender" class="form-label">Gender *</label>
                        <select class="form-select" id="pfGender" name="gender" required>
                            <?php foreach ($allowedGenders as $g): ?>
                                <option value="<?php echo e($g); ?>"
                                    <?php echo $modalForm['gender'] === $g ? 'selected' : ''; ?>>
                                    <?php echo e($g); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="pfDob" class="form-label">Date of Birth *</label>
                        <input type="date" class="form-control font-mono-num"
                               id="pfDob" name="dob"
                               max="<?php echo e($today); ?>"
                               value="<?php echo e($modalForm['dob']); ?>" required>
                    </div>

                    <div class="col-12">
                        <label for="pfAddress" class="form-label">Address *</label>
                        <input type="text" class="form-control" id="pfAddress"
                               name="address" value="<?php echo e($modalForm['address']); ?>" required>
                    </div>

                </div>

                <p class="small text-secondary mt-3 mb-0">
                    Patient records are stored in the MySQL database.
                </p>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    Cancel
                </button>
                <button type="submit" id="patientFormSubmitBtn" class="btn btn-primary">
                    <?php echo $modalMode === 'edit' ? 'Save Changes' : 'Add Patient'; ?>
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
        <h1 class="page-title">Patients</h1>
        <p class="page-subtitle">
            Directory of registered patients and their contact records.
        </p>
    </div>

    <button type="button" id="openAddPatientBtn" class="btn btn-primary"
            data-bs-toggle="modal" data-bs-target="#patientFormModal">
        <i class="bi bi-person-plus"></i>
        <span>Add Patient</span>
    </button>
</div>

<?php if ($flash): ?>
    <div id="patientsAlert" class="mb-3" aria-live="polite">
        <?php echo render_alert($flash['type'], $flash['message']); ?>
    </div>
<?php elseif (!empty($errors)): ?>
    <div id="patientsAlert" class="mb-3" aria-live="polite">
        <?php echo render_error_list($errors); ?>
    </div>
<?php else: ?>
    <div id="patientsAlert" class="mb-3 d-none" aria-live="polite"></div>
<?php endif; ?>

<section class="surface-card">

    <div class="surface-card-header">
        <div class="search-field">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" id="patientSearch" class="form-control"
                   placeholder="Search name, ID, email, or phone..."
                   aria-label="Search patients">
        </div>

        <span id="patientResultCount" class="small text-secondary text-nowrap">
            <?php echo e($patientCount); ?>
            <?php echo $patientCount === 1 ? 'patient' : 'patients'; ?> shown
        </span>
    </div>

    <div class="table-responsive">
        <table class="table clinic-table align-middle">
            <thead>
                <tr>
                    <th>Patient ID</th>
                    <th>Patient Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Gender</th>
                    <th>Date of Birth</th>
                    <th>Address</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>

            <tbody id="patientsTableBody">

                <?php foreach ($patients as $patient): ?>

                    <tr
                        data-id="<?php echo e($patient['patient_id']); ?>"
                        data-name="<?php echo e($patient['name']); ?>"
                        data-email="<?php echo e($patient['email']); ?>"
                        data-phone="<?php echo e($patient['phone']); ?>"
                        data-gender="<?php echo e($patient['gender']); ?>"
                        data-dob="<?php echo e($patient['dob'] ?? ''); ?>"
                        data-address="<?php echo e($patient['address'] ?? ''); ?>"
                    >

                        <td class="font-mono-num text-secondary text-nowrap">
                            <?php echo e($patient['patient_id']); ?>
                        </td>

                        <td>
                            <span class="table-cell-primary">
                                <?php echo e($patient['name']); ?>
                            </span>
                        </td>

                        <td><?php echo e($patient['email']); ?></td>

                        <td class="font-mono-num text-nowrap">
                            <?php echo e($patient['phone']); ?>
                        </td>

                        <td><?php echo e($patient['gender']); ?></td>

                        <td class="font-mono-num text-nowrap">
                            <?php echo e($patient['dob'] ?: '—'); ?>
                        </td>

                        <td>
                            <?php echo e($patient['address'] ?: '—'); ?>
                        </td>

                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex gap-1 align-items-center">

                                <button type="button" class="btn-icon-action"
                                        title="View Patient"
                                        aria-label="View <?php echo e($patient['name']); ?>"
                                        data-action="view-patient"
                                        data-bs-toggle="modal"
                                        data-bs-target="#viewPatientModal">
                                    <i class="bi bi-eye"></i>
                                </button>

                                <button type="button" class="btn-icon-action"
                                        title="Edit Patient"
                                        aria-label="Edit <?php echo e($patient['name']); ?>"
                                        data-action="edit-patient"
                                        data-bs-toggle="modal"
                                        data-bs-target="#patientFormModal">
                                    <i class="bi bi-pencil"></i>
                                </button>

                                <form method="POST" action="patients.php"
                                      class="d-inline"
                                      data-confirm="Delete patient <?php echo e($patient['name']); ?>?">

                                    <?php echo csrf_field(); ?>

                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="patient_id"
                                           value="<?php echo e($patient['patient_id']); ?>">

                                    <button type="submit"
                                            class="btn-icon-action btn-delete"
                                            title="Delete Patient"
                                            aria-label="Delete <?php echo e($patient['name']); ?>">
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

    <div id="patientsEmptyState"
         class="empty-state<?php echo empty($patients) ? '' : ' d-none'; ?>">

        <i class="bi bi-people" aria-hidden="true"></i>
        <p class="fw-semibold text-dark mb-1">No matching patients</p>
        <p class="small mb-0">
            Try another search term or add a new patient record.
        </p>

    </div>

</section>

<?php include __DIR__ . '/footer.php'; ?>
