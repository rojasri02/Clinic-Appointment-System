<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

require_admin_login();

$errors = [];
$openModalOnError = false;
$modalMode = 'add';

$uploadDirectory = __DIR__ . '/uploads/doctors/';
$uploadRelativePath = 'uploads/doctors/';
$maxPhotoSize = 2 * 1024 * 1024;

$modalForm = [
    'doctor_id' => '',
    'name' => '',
    'specialization' => '',
    'email' => '',
    'phone' => '',
    'availability' => '',
];

$existingAvatar = '';

/*
|--------------------------------------------------------------------------
| Helper: Remove uploaded doctor photo safely
|--------------------------------------------------------------------------
*/

function removeDoctorPhoto(string $photoPath): void
{
    if (
        $photoPath !== '' &&
        strpos($photoPath, 'uploads/doctors/') === 0
    ) {
        $fullPath = __DIR__ . '/' . $photoPath;

        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }
}

/*
|--------------------------------------------------------------------------
| Handle POST
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf()) {
        set_flash('danger', 'Your session expired. Please refresh the page and try again.');
        header('Location: doctors.php');
        exit;
    }

    $action = $_POST['action'] ?? 'save';

    /*
    |--------------------------------------------------------------------------
    | Delete Doctor
    |--------------------------------------------------------------------------
    */

    if ($action === 'delete') {

        $deleteId = trim($_POST['doctor_id'] ?? '');

        if ($deleteId === '') {
            set_flash('danger', 'Invalid doctor ID.');
        } else {

            $photoQuery = $conn->prepare(
                "SELECT avatar FROM doctors WHERE id = ? LIMIT 1"
            );

            $photoPath = '';

            if ($photoQuery) {
                $photoQuery->bind_param("s", $deleteId);
                $photoQuery->execute();
                $photoResult = $photoQuery->get_result();
                $photoRow = $photoResult->fetch_assoc();
                $photoPath = $photoRow['avatar'] ?? '';
                $photoQuery->close();
            }

            $stmt = $conn->prepare("DELETE FROM doctors WHERE id = ?");

            if (!$stmt) {
                set_flash('danger', 'Unable to prepare doctor deletion.');
            } else {

                $stmt->bind_param("s", $deleteId);
                $stmt->execute();

                if ($stmt->affected_rows > 0) {
                    removeDoctorPhoto($photoPath);
                    set_flash('success', 'Doctor profile (' . $deleteId . ') deleted successfully.');
                } else {
                    set_flash('danger', 'Doctor profile could not be found.');
                }

                $stmt->close();
            }
        }

        header('Location: doctors.php');
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | Collect Form Data
    |--------------------------------------------------------------------------
    */

    $modalForm['doctor_id'] = trim($_POST['doctor_id'] ?? '');
    $modalForm['name'] = trim($_POST['name'] ?? '');
    $modalForm['specialization'] = trim($_POST['specialization'] ?? '');
    $modalForm['email'] = trim($_POST['email'] ?? '');
    $modalForm['phone'] = trim($_POST['phone'] ?? '');
    $modalForm['availability'] = trim($_POST['availability'] ?? '');

    $modalMode = $modalForm['doctor_id'] !== '' ? 'edit' : 'add';

    /*
    |--------------------------------------------------------------------------
    | Get Existing Doctor Photo During Edit
    |--------------------------------------------------------------------------
    */

    if ($modalMode === 'edit') {

        $oldPhotoQuery = $conn->prepare(
            "SELECT avatar FROM doctors WHERE id = ? LIMIT 1"
        );

        if ($oldPhotoQuery) {
            $oldPhotoQuery->bind_param("s", $modalForm['doctor_id']);
            $oldPhotoQuery->execute();

            $oldPhotoResult = $oldPhotoQuery->get_result();
            $oldPhotoRow = $oldPhotoResult->fetch_assoc();

            $existingAvatar = $oldPhotoRow['avatar'] ?? '';

            $oldPhotoQuery->close();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Fields
    |--------------------------------------------------------------------------
    */

    if ($modalForm['name'] === '') {
        $errors[] = 'Doctor name is required.';
    }

    if ($modalForm['specialization'] === '') {
        $errors[] = 'Specialization is required.';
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
        $errors[] = 'A valid Indian mobile number is required.';
    }

    if ($modalForm['availability'] === '') {
        $errors[] = 'Availability schedule is required.';
    }

    /*
    |--------------------------------------------------------------------------
    | Check Duplicate Email
    |--------------------------------------------------------------------------
    */

    if (empty($errors)) {

        if ($modalMode === 'edit') {
            $emailCheck = $conn->prepare(
                "SELECT id FROM doctors WHERE email = ? AND id != ? LIMIT 1"
            );
        } else {
            $emailCheck = $conn->prepare(
                "SELECT id FROM doctors WHERE email = ? LIMIT 1"
            );
        }

        if (!$emailCheck) {
            $errors[] = 'Unable to check doctor email.';
        } else {

            if ($modalMode === 'edit') {
                $emailCheck->bind_param(
                    "ss",
                    $modalForm['email'],
                    $modalForm['doctor_id']
                );
            } else {
                $emailCheck->bind_param("s", $modalForm['email']);
            }

            $emailCheck->execute();
            $emailResult = $emailCheck->get_result();

            if ($emailResult->num_rows > 0) {
                $errors[] = 'This email address is already registered for another doctor.';
            }

            $emailCheck->close();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Doctor Photo
    |--------------------------------------------------------------------------
    */

    $newPhotoPath = '';
    $newPhotoAbsolutePath = '';

    if (
        isset($_FILES['doctor_photo']) &&
        $_FILES['doctor_photo']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        $photo = $_FILES['doctor_photo'];

        if ($photo['error'] !== UPLOAD_ERR_OK) {

            $errors[] = 'Unable to upload doctor photo. Please try again.';

        } elseif ($photo['size'] > $maxPhotoSize) {

            $errors[] = 'Doctor photo must not exceed 2 MB.';

        } else {

            $imageInfo = @getimagesize($photo['tmp_name']);
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $fileInfo->file($photo['tmp_name']);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
            ];

            if (
                !$imageInfo ||
                !isset($allowedTypes[$mimeType]) ||
                $imageInfo['mime'] !== $mimeType
            ) {
                $errors[] = 'Only valid JPG and PNG images are allowed.';
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Save Doctor
    |--------------------------------------------------------------------------
    */

    if (empty($errors)) {

        try {

            if (
                isset($_FILES['doctor_photo']) &&
                $_FILES['doctor_photo']['error'] === UPLOAD_ERR_OK
            ) {

                if (
                    !is_dir($uploadDirectory) &&
                    !mkdir($uploadDirectory, 0755, true) &&
                    !is_dir($uploadDirectory)
                ) {
                    throw new Exception('Unable to create doctor upload folder.');
                }

                $extension = $allowedTypes[$mimeType];

                $fileName = 'doctor_' .
                    bin2hex(random_bytes(16)) . '.' . $extension;

                $newPhotoAbsolutePath = $uploadDirectory . $fileName;
                $newPhotoPath = $uploadRelativePath . $fileName;

                if (!move_uploaded_file($photo['tmp_name'], $newPhotoAbsolutePath)) {
                    throw new Exception('Unable to save doctor photo.');
                }
            }

            $avatarToSave = $newPhotoPath !== ''
                ? $newPhotoPath
                : $existingAvatar;

            /*
            |--------------------------------------------------------------------------
            | Update Doctor
            |--------------------------------------------------------------------------
            */

            if ($modalMode === 'edit') {

                $stmt = $conn->prepare(
                    "UPDATE doctors
                     SET name = ?,
                         specialization = ?,
                         email = ?,
                         phone = ?,
                         availability = ?,
                         short_hours = ?,
                         avatar = ?
                     WHERE id = ?"
                );

                if (!$stmt) {
                    throw new Exception('Unable to prepare doctor update.');
                }

                $stmt->bind_param(
                    "ssssssss",
                    $modalForm['name'],
                    $modalForm['specialization'],
                    $modalForm['email'],
                    $modalForm['phone'],
                    $modalForm['availability'],
                    $modalForm['availability'],
                    $avatarToSave,
                    $modalForm['doctor_id']
                );

                if (!$stmt->execute()) {
                    throw new Exception('Unable to update doctor details.');
                }

                $stmt->close();

                if ($newPhotoPath !== '' && $existingAvatar !== '') {
                    removeDoctorPhoto($existingAvatar);
                }

                set_flash(
                    'success',
                    'Doctor ' . $modalForm['name'] . ' (' .
                    $modalForm['doctor_id'] . ') updated successfully.'
                );

            } else {

                /*
                |--------------------------------------------------------------------------
                | Generate New Doctor ID
                |--------------------------------------------------------------------------
                */

                $idResult = $conn->query(
                    "SELECT id FROM doctors
                     WHERE id LIKE 'DR-%'
                     ORDER BY CAST(SUBSTRING(id, 4) AS UNSIGNED) DESC
                     LIMIT 1"
                );

                if (!$idResult) {
                    throw new Exception('Unable to generate doctor ID.');
                }

                $lastDoctor = $idResult->fetch_assoc();

                $lastNumber = $lastDoctor
                    ? (int) substr($lastDoctor['id'], 3)
                    : 200;

                $newId = 'DR-' . ($lastNumber + 1);

                $stmt = $conn->prepare(
                    "INSERT INTO doctors
                     (id, name, specialization, email, phone,
                      availability, short_hours, avatar)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );

                if (!$stmt) {
                    throw new Exception('Unable to prepare doctor insertion.');
                }

                $stmt->bind_param(
                    "ssssssss",
                    $newId,
                    $modalForm['name'],
                    $modalForm['specialization'],
                    $modalForm['email'],
                    $modalForm['phone'],
                    $modalForm['availability'],
                    $modalForm['availability'],
                    $avatarToSave
                );

                if (!$stmt->execute()) {
                    throw new Exception('Unable to add doctor.');
                }

                $stmt->close();

                set_flash(
                    'success',
                    'Doctor ' . $modalForm['name'] . ' (' .
                    $newId . ') added successfully.'
                );
            }

            header('Location: doctors.php');
            exit;

        } catch (Throwable $exception) {

            if (
                $newPhotoAbsolutePath !== '' &&
                is_file($newPhotoAbsolutePath)
            ) {
                unlink($newPhotoAbsolutePath);
            }

            error_log('Doctor save error: ' . $exception->getMessage());

            $errors[] = 'Unable to save doctor details. Please try again.';
        }
    }

    $openModalOnError = true;
}

/*
|--------------------------------------------------------------------------
| Fetch Doctors
|--------------------------------------------------------------------------
*/

$doctors = [];

$result = $conn->query("SELECT * FROM doctors ORDER BY name ASC");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $doctors[] = $row;
    }
}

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
                <h2 class="modal-title fs-5 fw-semibold" id="viewDoctorModalLabel">
                    Doctor Details
                </h2>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close"
                ></button>
            </div>

            <div class="modal-body">

                <div class="text-center mb-4">
                    <img
                        id="viewDoctorPhoto"
                        src=""
                        alt="Doctor Photo"
                        class="rounded-circle"
                        style="width:120px;height:120px;object-fit:cover;display:none;"
                    />

                    <div
                        id="viewDoctorPhotoFallback"
                        class="avatar-md mx-auto"
                        style="width:120px;height:120px;font-size:32px;"
                    >
                        DR
                    </div>
                </div>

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
                <button
                    type="button"
                    class="btn btn-outline-secondary"
                    data-bs-dismiss="modal"
                >
                    Close
                </button>

                <a href="booking.php" class="btn btn-primary">
                    Book Appointment
                </a>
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

        <form
            id="doctorForm"
            method="POST"
            action="doctors.php"
            enctype="multipart/form-data"
            class="modal-content"
            novalidate
        >

            <?php echo csrf_field(); ?>

            <input type="hidden" name="action" value="save" />

            <input
                type="hidden"
                name="doctor_id"
                id="dfId"
                value="<?php echo e($modalForm['doctor_id']); ?>"
            />

            <div class="modal-header">

                <h2
                    class="modal-title fs-5 fw-semibold"
                    id="doctorFormModalLabel"
                >
                    <?php echo $modalMode === 'edit'
                        ? 'Edit Doctor (' . e($modalForm['doctor_id']) . ')'
                        : 'Add New Doctor'; ?>
                </h2>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close"
                ></button>

            </div>

            <div class="modal-body">

                <?php if ($openModalOnError && !empty($errors)): ?>
                    <div class="mb-3">
                        <?php echo render_error_list($errors); ?>
                    </div>
                <?php endif; ?>

                <div class="row g-3">

                    <div class="col-12">

                        <label for="dfName" class="form-label">
                            Doctor Name *
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="dfName"
                            name="name"
                            value="<?php echo e($modalForm['name']); ?>"
                            placeholder="Dr. Full Name"
                            required
                        />

                    </div>

                    <div class="col-12">

                        <label for="dfSpec" class="form-label">
                            Specialization *
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="dfSpec"
                            name="specialization"
                            value="<?php echo e($modalForm['specialization']); ?>"
                            placeholder="e.g., Cardiology"
                            required
                        />

                    </div>

                    <div class="col-12 col-sm-6">

                        <label for="dfEmail" class="form-label">
                            Email *
                        </label>

                        <input
                            type="email"
                            class="form-control"
                            id="dfEmail"
                            name="email"
                            value="<?php echo e($modalForm['email']); ?>"
                            placeholder="name@rojaclinic.com"
                            required
                        />

                    </div>

                    <div class="col-12 col-sm-6">

                        <label for="dfPhone" class="form-label">
                            Phone *
                        </label>

                        <input
                            type="tel"
                            class="form-control"
                            id="dfPhone"
                            name="phone"
                            value="<?php echo e($modalForm['phone']); ?>"
                            placeholder="+91 98410 00000"
                            required
                        />

                    </div>

                    <div class="col-12">

                        <label for="dfAvail" class="form-label">
                            Availability *
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="dfAvail"
                            name="availability"
                            value="<?php echo e($modalForm['availability']); ?>"
                            placeholder="Mon – Fri, 09:00 AM – 01:00 PM"
                            required
                        />

                    </div>

                    <!-- Doctor Photo Upload -->

                    <div class="col-12">

                        <hr class="my-2 opacity-25" />

                        <label for="doctorPhoto" class="form-label">
                            Doctor Photo
                        </label>

                        <input
                            type="file"
                            class="form-control"
                            id="doctorPhoto"
                            name="doctor_photo"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                        />

                        <small class="text-secondary d-block mt-2">
                            JPG or PNG only. Maximum size: 2 MB.
                        </small>

                        <div
                            id="doctorPhotoError"
                            class="text-danger small mt-2"
                            role="alert"
                        ></div>

                        <div
                            id="doctorPhotoPreviewContainer"
                            class="mt-3"
                            style="display:none;"
                        >
                            <p class="small fw-semibold mb-2">
                                Photo Preview
                            </p>

                            <img
                                id="doctorPhotoPreview"
                                src=""
                                alt="Doctor Photo Preview"
                                style="width:110px;height:110px;object-fit:cover;border-radius:50%;border:1px solid #ddd;"
                            />

                            <div
                                id="doctorPhotoFileName"
                                class="small text-secondary mt-2"
                            ></div>
                        </div>

                        <div
                            id="currentDoctorPhotoContainer"
                            class="mt-3"
                            style="display:none;"
                        >
                            <p class="small fw-semibold mb-2">
                                Current Photo
                            </p>

                            <img
                                id="currentDoctorPhoto"
                                src=""
                                alt="Current Doctor Photo"
                                style="width:110px;height:110px;object-fit:cover;border-radius:50%;border:1px solid #ddd;"
                            />
                        </div>

                    </div>

                </div>

                <p class="small text-secondary mt-3 mb-0">
                    Doctor details and photo are stored in the MySQL database and uploads folder.
                </p>

            </div>

            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-outline-secondary"
                    data-bs-dismiss="modal"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    id="doctorFormSubmitBtn"
                    class="btn btn-primary"
                >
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

<!-- Search Toolbar -->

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
        <?php echo e($doctorCount); ?>
        <?php echo $doctorCount === 1 ? 'doctor' : 'doctors'; ?> listed
    </span>

</div>

<!-- Doctor Cards -->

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
            data-avatar="<?php echo e($doc['avatar'] ?? ''); ?>"
        >

            <article class="doctor-card">

                <div class="d-flex align-items-center gap-3">

                    <?php if (!empty($doc['avatar'])): ?>

                        <img
                            src="<?php echo e('http://localhost/roja-clinic/' . ltrim($doc['avatar'], '/')); ?>"
                            alt="<?php echo e($doc['name']); ?>"
                            class="avatar-md"
                            style="object-fit:cover;"
                        />

                    <?php else: ?>

                        <div class="avatar-md" aria-hidden="true">
                            <?php echo e(doctor_initials($doc['name'])); ?>
                        </div>

                    <?php endif; ?>

                    <div class="min-w-0">

                        <button
                            type="button"
                            class="btn btn-link p-0 text-decoration-none text-start fw-semibold doc-name"
                            data-action="view-doctor"
                            data-bs-toggle="modal"
                            data-bs-target="#viewDoctorModal"
                        >
                            <?php echo e($doc['name']); ?>
                        </button>

                        <p class="small text-secondary mb-0">

                            <span class="doc-spec">
                                <?php echo e($doc['specialization']); ?>
                            </span>

                            ·

                            <span class="font-mono-num">
                                <?php echo e($doc['id']); ?>
                            </span>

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

                    <a
                        href="booking.php?doctor=<?php echo urlencode($doc['id']); ?>"
                        class="btn btn-outline-secondary btn-sm"
                    >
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

                        <form
                            method="POST"
                            action="doctors.php"
                            class="d-inline"
                            data-confirm="Delete doctor <?php echo e($doc['name']); ?>?"
                        >

                            <?php echo csrf_field(); ?>

                            <input type="hidden" name="action" value="delete" />

                            <input
                                type="hidden"
                                name="doctor_id"
                                value="<?php echo e($doc['id']); ?>"
                            />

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

<div
    id="doctorsEmptyState"
    class="surface-card empty-state<?php echo empty($doctors) ? '' : ' d-none'; ?>"
>

    <i class="bi bi-person-badge" aria-hidden="true"></i>

    <p class="fw-semibold text-dark mb-1">
        No matching doctors
    </p>

    <p class="small mb-0">
        Try another search query or add a new doctor to the roster.
    </p>

</div>

<!-- Doctor Photo Preview Script -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    const input = document.getElementById('doctorPhoto');
    const preview = document.getElementById('doctorPhotoPreview');
    const previewContainer = document.getElementById('doctorPhotoPreviewContainer');
    const error = document.getElementById('doctorPhotoError');
    const fileName = document.getElementById('doctorPhotoFileName');

    if (!input) return;

    let previewUrl = null;

    function clearPreview() {

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        preview.src = '';
        previewContainer.style.display = 'none';
        fileName.textContent = '';
    }

    input.addEventListener('change', function () {

        error.textContent = '';
        clearPreview();

        const file = this.files[0];

        if (!file) return;

        const allowedTypes = ['image/jpeg', 'image/png'];
        const maxSize = 2 * 1024 * 1024;

        if (!allowedTypes.includes(file.type)) {
            error.textContent = 'Only JPG, JPEG and PNG images are allowed.';
            this.value = '';
            return;
        }

        if (file.size > maxSize) {
            error.textContent = 'Image size must not exceed 2 MB.';
            this.value = '';
            return;
        }

        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;

        fileName.textContent =
            file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';

        previewContainer.style.display = 'block';
    });

    const form = document.getElementById('doctorForm');

    if (form) {
        form.addEventListener('reset', function () {
            error.textContent = '';
            clearPreview();
        });
    }

});
</script>

<?php include __DIR__ . '/footer.php'; ?>