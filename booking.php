
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_admin_login();

/*
|--------------------------------------------------------------------------
| Fetch Doctors
|--------------------------------------------------------------------------
*/

$doctors = [];

$doctorResult = $conn->query(
    "SELECT id, name, specialization FROM doctors ORDER BY name ASC"
);

if ($doctorResult) {
    while ($doctorRow = $doctorResult->fetch_assoc()) {
        $doctors[] = $doctorRow;
    }
}

/*
|--------------------------------------------------------------------------
| Find Doctor
|--------------------------------------------------------------------------
*/

$findDoctorById = static function (string $doctorId) use ($conn): ?array {
    $stmt = $conn->prepare(
        "SELECT id, name, specialization FROM doctors WHERE id = ? LIMIT 1"
    );

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param("s", $doctorId);
    $stmt->execute();

    $result = $stmt->get_result();
    $doctor = $result->fetch_assoc();

    $stmt->close();

    return $doctor ?: null;
};

$allowedGenders = ['Female', 'Male', 'Other', 'Prefer not to say'];

$allowedTimes = [
    '09:00 AM', '09:30 AM', '10:00 AM', '10:30 AM',
    '11:00 AM', '11:30 AM', '02:00 PM', '02:30 PM',
    '03:30 PM', '04:30 PM',
];

$errors = [];
$fieldErrors = [];
$successSummary = null;
$today = date('Y-m-d');

$selectedDoctorParam = trim($_GET['doctor'] ?? '');

$initialDoctor = $selectedDoctorParam !== ''
    ? $findDoctorById($selectedDoctorParam)
    : null;

$form = [
    'patient_name' => '',
    'email' => '',
    'phone' => '',
    'gender' => '',
    'doctor_id' => $initialDoctor['id'] ?? '',
    'specialization' => $initialDoctor['specialization'] ?? '',
    'appointment_date' => $today,
    'appointment_time' => '',
    'reason' => '',
];

/*
|--------------------------------------------------------------------------
| Patient Photo Upload Settings
|--------------------------------------------------------------------------
*/

$uploadDirectory = __DIR__ . '/uploads/patients/';
$uploadedPhotoPath = null;
$newPhotoAbsolutePath = null;
$maxPhotoSize = 2 * 1024 * 1024;

/*
|--------------------------------------------------------------------------
| Handle Booking Form Submission
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf()) {

        $errors[] = 'Your session expired. Please refresh the page and submit again.';

    } else {

        $form['patient_name'] = trim($_POST['patient_name'] ?? '');
        $form['email'] = trim($_POST['email'] ?? '');
        $form['phone'] = trim($_POST['phone'] ?? '');
        $form['gender'] = trim($_POST['gender'] ?? '');
        $form['doctor_id'] = trim($_POST['doctor_id'] ?? '');
        $form['appointment_date'] = trim($_POST['appointment_date'] ?? '');
        $form['appointment_time'] = trim($_POST['appointment_time'] ?? '');
        $form['reason'] = trim($_POST['reason'] ?? '');

        $selectedDoctor = $form['doctor_id'] !== ''
            ? $findDoctorById($form['doctor_id'])
            : null;

        $form['specialization'] = $selectedDoctor['specialization'] ?? '';

        /*
        |--------------------------------------------------------------------------
        | Patient Name Validation
        |--------------------------------------------------------------------------
        */

        if ($form['patient_name'] === '') {
            $fieldErrors['patient_name'] = 'Patient name is required.';
            $errors[] = $fieldErrors['patient_name'];
        } elseif (strlen($form['patient_name']) < 2) {
            $fieldErrors['patient_name'] = 'Patient name must be at least 2 characters.';
            $errors[] = $fieldErrors['patient_name'];
        }

        /*
        |--------------------------------------------------------------------------
        | Email Validation
        |--------------------------------------------------------------------------
        */

        if ($form['email'] === '') {
            $fieldErrors['email'] = 'Email address is required.';
            $errors[] = $fieldErrors['email'];
        } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $fieldErrors['email'] = 'Please enter a valid email address.';
            $errors[] = $fieldErrors['email'];
        } else {
            $checkEmail = $conn->prepare(
                "SELECT id FROM appointments WHERE email = ? LIMIT 1"
            );

            if (!$checkEmail) {
                $errors[] = 'Unable to validate email address. Please try again.';
            } else {
                $checkEmail->bind_param("s", $form['email']);
                $checkEmail->execute();

                $emailResult = $checkEmail->get_result();

                if ($emailResult->num_rows > 0) {
                    $fieldErrors['email'] = 'This email address already has an appointment.';
                    $errors[] = $fieldErrors['email'];
                }

                $checkEmail->close();
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Phone Validation
        |--------------------------------------------------------------------------
        */

        if ($form['phone'] === '') {
            $fieldErrors['phone'] = 'Phone number is required.';
            $errors[] = $fieldErrors['phone'];
        } elseif (!is_valid_phone($form['phone'])) {
            $fieldErrors['phone'] = 'Please enter a valid phone number.';
            $errors[] = $fieldErrors['phone'];
        }

        /*
        |--------------------------------------------------------------------------
        | Gender Validation
        |--------------------------------------------------------------------------
        */

        if (
            $form['gender'] === '' ||
            !in_array($form['gender'], $allowedGenders, true)
        ) {
            $fieldErrors['gender'] = 'Please select a valid gender option.';
            $errors[] = $fieldErrors['gender'];
        }

        /*
        |--------------------------------------------------------------------------
        | Doctor Validation
        |--------------------------------------------------------------------------
        */

        if (!$selectedDoctor) {
            $fieldErrors['doctor_id'] = 'Please select an available doctor.';
            $errors[] = $fieldErrors['doctor_id'];
        }

        /*
        |--------------------------------------------------------------------------
        | Appointment Date Validation
        |--------------------------------------------------------------------------
        */

        if ($form['appointment_date'] === '') {
            $fieldErrors['appointment_date'] = 'Appointment date is required.';
            $errors[] = $fieldErrors['appointment_date'];
        } elseif (!is_valid_date($form['appointment_date'])) {
            $fieldErrors['appointment_date'] = 'Please enter a valid appointment date (YYYY-MM-DD).';
            $errors[] = $fieldErrors['appointment_date'];
        } elseif ($form['appointment_date'] < $today) {
            $fieldErrors['appointment_date'] = 'Appointment date cannot be in the past.';
            $errors[] = $fieldErrors['appointment_date'];
        }

        /*
        |--------------------------------------------------------------------------
        | Appointment Time Validation
        |--------------------------------------------------------------------------
        */

        if (
            $form['appointment_time'] === '' ||
            !in_array($form['appointment_time'], $allowedTimes, true)
        ) {
            $fieldErrors['appointment_time'] = 'Please select a valid appointment time slot.';
            $errors[] = $fieldErrors['appointment_time'];
        }

        /*
        |--------------------------------------------------------------------------
        | Visit Reason Validation
        |--------------------------------------------------------------------------
        */

        if ($form['reason'] === '') {
            $fieldErrors['reason'] = 'Reason for visit is required.';
            $errors[] = $fieldErrors['reason'];
        } elseif (strlen($form['reason']) < 5) {
            $fieldErrors['reason'] = 'Please provide a brief reason for the visit (at least 5 characters).';
            $errors[] = $fieldErrors['reason'];
        }

        /*
        |--------------------------------------------------------------------------
        | Patient Photo Server-side Validation
        |--------------------------------------------------------------------------
        */

        if (
            isset($_FILES['patient_photo']) &&
            $_FILES['patient_photo']['error'] !== UPLOAD_ERR_NO_FILE
        ) {
            $photo = $_FILES['patient_photo'];

            if ($photo['error'] !== UPLOAD_ERR_OK) {

                $fieldErrors['patient_photo'] = 'Unable to upload image. Please select it again.';
                $errors[] = $fieldErrors['patient_photo'];

            } elseif ($photo['size'] > $maxPhotoSize) {

                $fieldErrors['patient_photo'] = 'Image size must not exceed 2 MB.';
                $errors[] = $fieldErrors['patient_photo'];

            } else {

                $imageInfo = @getimagesize($photo['tmp_name']);
                $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $fileInfo->file($photo['tmp_name']);

                $allowedMimeTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                ];

                if (
                    !$imageInfo ||
                    !isset($allowedMimeTypes[$mimeType]) ||
                    $imageInfo['mime'] !== $mimeType
                ) {
                    $fieldErrors['patient_photo'] = 'Only valid JPG and PNG images are allowed.';
                    $errors[] = $fieldErrors['patient_photo'];
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Save Patient and Appointment
        |--------------------------------------------------------------------------
        */

        if (empty($errors)) {

            $doctorName = $selectedDoctor['name'];

            $patientName = $form['patient_name'];
            $email = $form['email'];
            $phone = $form['phone'];
            $gender = $form['gender'];

            $appointmentDate = $form['appointment_date'];
            $appointmentTime = $form['appointment_time'];
            $reason = $form['reason'];

            $transactionStarted = false;

            try {

                /*
                 * Move uploaded image to the server.
                 */

                if (
                    isset($_FILES['patient_photo']) &&
                    $_FILES['patient_photo']['error'] === UPLOAD_ERR_OK
                ) {
                    if (!is_dir($uploadDirectory)) {
                        if (!mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                            throw new Exception('Unable to create patient upload directory.');
                        }
                    }

                    $extension = $allowedMimeTypes[$mimeType];
                    $fileName = 'patient_' . bin2hex(random_bytes(16)) . '.' . $extension;

                    $newPhotoAbsolutePath = $uploadDirectory . $fileName;
                    $uploadedPhotoPath = 'uploads/patients/' . $fileName;

                    if (!move_uploaded_file($photo['tmp_name'], $newPhotoAbsolutePath)) {
                        throw new Exception('Unable to move uploaded patient image.');
                    }
                }

                $conn->begin_transaction();
                $transactionStarted = true;

                /*
                 * Check existing patient using email.
                 */

                $patientCheck = $conn->prepare(
                    "SELECT id, photo FROM patients WHERE email = ? LIMIT 1"
                );

                if (!$patientCheck) {
                    throw new Exception('Unable to check patient details.');
                }

                $patientCheck->bind_param("s", $email);
                $patientCheck->execute();

                $patientResult = $patientCheck->get_result();
                $existingPatient = $patientResult->fetch_assoc();

                $patientCheck->close();

                if ($existingPatient) {

                    /*
                     * Update existing patient.
                     */

                    $existingPatientId = (int) $existingPatient['id'];

                    if ($uploadedPhotoPath !== null) {

                        $patientUpdate = $conn->prepare(
                            "UPDATE patients
                             SET name = ?, phone = ?, gender = ?, photo = ?
                             WHERE id = ?"
                        );

                        if (!$patientUpdate) {
                            throw new Exception('Unable to prepare patient update.');
                        }

                        $patientUpdate->bind_param(
                            "ssssi",
                            $patientName,
                            $phone,
                            $gender,
                            $uploadedPhotoPath,
                            $existingPatientId
                        );

                    } else {

                        $patientUpdate = $conn->prepare(
                            "UPDATE patients
                             SET name = ?, phone = ?, gender = ?
                             WHERE id = ?"
                        );

                        if (!$patientUpdate) {
                            throw new Exception('Unable to prepare patient update.');
                        }

                        $patientUpdate->bind_param(
                            "sssi",
                            $patientName,
                            $phone,
                            $gender,
                            $existingPatientId
                        );
                    }

                    if (!$patientUpdate->execute()) {
                        throw new Exception('Unable to update patient details.');
                    }

                    $patientUpdate->close();

                } else {

                    /*
                     * Insert new patient.
                     */

                    $temporaryPatientId = 'TEMP-' . bin2hex(random_bytes(8));

                    $patientInsert = $conn->prepare(
                        "INSERT INTO patients
                        (
                            patient_id,
                            name,
                            email,
                            phone,
                            gender,
                            photo,
                            dob,
                            address
                        )
                        VALUES (?, ?, ?, ?, ?, ?, NULL, NULL)"
                    );

                    if (!$patientInsert) {
                        throw new Exception('Unable to prepare patient record.');
                    }

                    $patientInsert->bind_param(
                        "ssssss",
                        $temporaryPatientId,
                        $patientName,
                        $email,
                        $phone,
                        $gender,
                        $uploadedPhotoPath
                    );

                    if (!$patientInsert->execute()) {
                        throw new Exception('Unable to save patient details.');
                    }

                    $newPatientId = $conn->insert_id;
                    $patientInsert->close();

                    /*
                     * Generate patient ID.
                     */

                    $displayPatientId = 'PT-' . str_pad(
                        (string) ($newPatientId + 1000),
                        4,
                        '0',
                        STR_PAD_LEFT
                    );

                    $patientIdUpdate = $conn->prepare(
                        "UPDATE patients SET patient_id = ? WHERE id = ?"
                    );

                    if (!$patientIdUpdate) {
                        throw new Exception('Unable to prepare patient ID update.');
                    }

                    $patientIdUpdate->bind_param(
                        "si",
                        $displayPatientId,
                        $newPatientId
                    );

                    if (!$patientIdUpdate->execute()) {
                        throw new Exception('Unable to generate patient ID.');
                    }

                    $patientIdUpdate->close();
                }

                /*
                 * Insert appointment.
                 */

                $appointmentInsert = $conn->prepare(
                    "INSERT INTO appointments
                    (
                        patient_name,
                        email,
                        phone,
                        gender,
                        doctor,
                        appointment_date,
                        appointment_time,
                        reason
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );

                if (!$appointmentInsert) {
                    throw new Exception('Unable to prepare appointment.');
                }

                $appointmentInsert->bind_param(
                    "ssssssss",
                    $patientName,
                    $email,
                    $phone,
                    $gender,
                    $doctorName,
                    $appointmentDate,
                    $appointmentTime,
                    $reason
                );

                if (!$appointmentInsert->execute()) {
                    throw new Exception('Unable to save appointment.');
                }

                $appointmentId = $conn->insert_id;
                $appointmentInsert->close();

                $conn->commit();
                $transactionStarted = false;

                $successSummary = [
                    'id' => $appointmentId,
                    'patient' => $patientName,
                    'email' => $email,
                    'phone' => $phone,
                    'gender' => $gender,
                    'doctor_name' => $doctorName,
                    'specialization' => $selectedDoctor['specialization'],
                    'date' => $appointmentDate,
                    'time' => $appointmentTime,
                    'reason' => $reason,
                    'status' => 'Pending',
                ];

                /*
                 * Reset form after success.
                 */

                $form = [
                    'patient_name' => '',
                    'email' => '',
                    'phone' => '',
                    'gender' => '',
                    'doctor_id' => '',
                    'specialization' => '',
                    'appointment_date' => $today,
                    'appointment_time' => '',
                    'reason' => '',
                ];

            } catch (Throwable $exception) {

                if ($transactionStarted) {
                    $conn->rollback();
                }

                // Remove uploaded file if database saving failed.
                if (
                    $newPhotoAbsolutePath !== null &&
                    file_exists($newPhotoAbsolutePath)
                ) {
                    unlink($newPhotoAbsolutePath);
                }

                error_log('Booking error: ' . $exception->getMessage());

                $errors[] = 'Unable to save patient and appointment details. Please try again.';
            }
        }
    }
}

$pageTitle = 'Book Appointment — ROJA Clinic Appointment System';
$pageDescription = 'Schedule a new outpatient appointment by entering patient details and selecting an available doctor.';
$activePage = 'booking.php';
$breadcrumbName = 'Book Appointment';

include __DIR__ . '/header.php';
include __DIR__ . '/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Book Appointment</h1>
        <p class="page-subtitle">
            Schedule a patient visit with an available clinic physician.
        </p>
    </div>

    <a href="appointments.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i>
        <span>Back to Appointments</span>
    </a>
</div>

<div class="row g-4">

    <div class="col-12 col-xl-8">
        <section class="surface-card">

            <div class="surface-card-header">
                <h2 class="surface-card-title">Patient &amp; Visit Details</h2>
                <span class="small text-secondary">All fields marked * are required</span>
            </div>

            <div class="surface-card-body">

                <?php if ($successSummary): ?>

                    <div id="bookingAlert" class="mb-4" aria-live="polite">
                        <?php
                        echo render_alert(
                            'success',
                            '<strong>Appointment #' . e($successSummary['id']) . ' booked and saved successfully in database!</strong><br />'
                            . 'Patient: ' . e($successSummary['patient'])
                            . ' · Doctor: ' . e($successSummary['doctor_name'])
                            . ' (' . e($successSummary['specialization']) . ')<br />'
                            . 'Schedule: ' . e(format_display_date($successSummary['date']))
                            . ' at ' . e($successSummary['time'])
                            . ' · Status: ' . e($successSummary['status'])
                            . '<div class="mt-2"><a href="appointments.php" class="fw-semibold">View in Appointments list &rarr;</a></div>',
                            false
                        );
                        ?>
                    </div>

                <?php elseif (!empty($errors)): ?>

                    <div id="bookingAlert" class="mb-4" aria-live="polite">
                        <?php echo render_error_list($errors); ?>
                    </div>

                <?php endif; ?>

                <form
                    id="bookingForm"
                    method="POST"
                    action="booking.php"
                    enctype="multipart/form-data"
                    novalidate
                >

                    <?php echo csrf_field(); ?>

                    <div class="row g-3">

                        <div class="col-12 col-md-6">
                            <label for="patientName" class="form-label">Patient Name *</label>

                            <input
                                type="text"
                                class="form-control<?php echo isset($fieldErrors['patient_name']) ? ' is-invalid' : ''; ?>"
                                id="patientName"
                                name="patient_name"
                                value="<?php echo e($form['patient_name']); ?>"
                                placeholder="Enter full name"
                                required
                            />

                            <?php if (isset($fieldErrors['patient_name'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo e($fieldErrors['patient_name']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="patientEmail" class="form-label">Email Address *</label>

                            <input
                                type="email"
                                class="form-control<?php echo isset($fieldErrors['email']) ? ' is-invalid' : ''; ?>"
                                id="patientEmail"
                                name="email"
                                value="<?php echo e($form['email']); ?>"
                                placeholder="patient@example.com"
                                required
                            />

                            <?php if (isset($fieldErrors['email'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo e($fieldErrors['email']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="patientPhone" class="form-label">Phone Number *</label>

                            <input
                                type="tel"
                                class="form-control<?php echo isset($fieldErrors['phone']) ? ' is-invalid' : ''; ?>"
                                id="patientPhone"
                                name="phone"
                                value="<?php echo e($form['phone']); ?>"
                                placeholder="+91 98765 43210"
                                required
                            />

                            <?php if (isset($fieldErrors['phone'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo e($fieldErrors['phone']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="patientGender" class="form-label">Gender *</label>

                            <select
                                class="form-select<?php echo isset($fieldErrors['gender']) ? ' is-invalid' : ''; ?>"
                                id="patientGender"
                                name="gender"
                                required
                            >
                                <option value="" disabled <?php echo $form['gender'] === '' ? 'selected' : ''; ?>>
                                    Select gender
                                </option>

                                <?php foreach ($allowedGenders as $genderOption): ?>
                                    <option
                                        value="<?php echo e($genderOption); ?>"
                                        <?php echo $form['gender'] === $genderOption ? 'selected' : ''; ?>
                                    >
                                        <?php echo e($genderOption); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <?php if (isset($fieldErrors['gender'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo e($fieldErrors['gender']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Patient Photo Upload and Preview -->

                        <div class="col-12">
                            <hr class="my-2 opacity-25" />

                            <label for="patientPhoto" class="form-label">
                                Patient Photo
                            </label>

                            <input
                                type="file"
                                class="form-control<?php echo isset($fieldErrors['patient_photo']) ? ' is-invalid' : ''; ?>"
                                id="patientPhoto"
                                name="patient_photo"
                                accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                            />

                            <small class="text-secondary d-block mt-2">
                                <i class="bi bi-info-circle"></i>
                                Allowed formats: JPG, JPEG and PNG. Maximum size: 2 MB.
                            </small>

                            <?php if (isset($fieldErrors['patient_photo'])): ?>
                                <div class="text-danger small mt-2">
                                    <?php echo e($fieldErrors['patient_photo']); ?>
                                </div>
                            <?php endif; ?>

                            <div
                                id="photoError"
                                class="text-danger small mt-2"
                                role="alert"
                            ></div>

                            <div
                                id="photoPreviewContainer"
                                class="mt-3"
                                style="display:none;"
                            >
                                <p class="small fw-semibold mb-2">
                                    <i class="bi bi-image"></i>
                                    Image Preview
                                </p>

                                <img
                                    id="photoPreview"
                                    src=""
                                    alt="Patient Photo Preview"
                                    style="
                                        width:150px;
                                        height:150px;
                                        object-fit:cover;
                                        border-radius:12px;
                                        border:1px solid #ddd;
                                    "
                                />

                                <div class="small text-secondary mt-2" id="photoFileName"></div>
                            </div>
                        </div>

                        <div class="col-12">
                            <hr class="my-2 opacity-25" />
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="bookingDoctor" class="form-label">Select Doctor *</label>

                            <select
                                class="form-select<?php echo isset($fieldErrors['doctor_id']) ? ' is-invalid' : ''; ?>"
                                id="bookingDoctor"
                                name="doctor_id"
                                required
                            >
                                <option value="" disabled <?php echo $form['doctor_id'] === '' ? 'selected' : ''; ?>>
                                    Choose a physician
                                </option>

                                <?php foreach ($doctors as $doc): ?>
                                    <option
                                        value="<?php echo e($doc['id']); ?>"
                                        data-specialization="<?php echo e($doc['specialization']); ?>"
                                        <?php echo (string) $form['doctor_id'] === (string) $doc['id'] ? 'selected' : ''; ?>
                                    >
                                        <?php echo e($doc['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <?php if (isset($fieldErrors['doctor_id'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo e($fieldErrors['doctor_id']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="bookingSpecialization" class="form-label">
                                Doctor Specialization
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="bookingSpecialization"
                                name="specialization"
                                value="<?php echo e($form['specialization']); ?>"
                                placeholder="Auto-filled when doctor is selected"
                                readonly
                            />
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="bookingDate" class="form-label">Appointment Date *</label>

                            <input
                                type="date"
                                class="form-control font-mono-num<?php echo isset($fieldErrors['appointment_date']) ? ' is-invalid' : ''; ?>"
                                id="bookingDate"
                                name="appointment_date"
                                min="<?php echo e($today); ?>"
                                value="<?php echo e($form['appointment_date']); ?>"
                                required
                            />

                            <?php if (isset($fieldErrors['appointment_date'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo e($fieldErrors['appointment_date']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="bookingTime" class="form-label">Appointment Time *</label>

                            <select
                                class="form-select font-mono-num<?php echo isset($fieldErrors['appointment_time']) ? ' is-invalid' : ''; ?>"
                                id="bookingTime"
                                name="appointment_time"
                                required
                            >
                                <option value="" disabled <?php echo $form['appointment_time'] === '' ? 'selected' : ''; ?>>
                                    Select time slot
                                </option>

                                <?php foreach ($allowedTimes as $slot): ?>
                                    <option
                                        value="<?php echo e($slot); ?>"
                                        <?php echo $form['appointment_time'] === $slot ? 'selected' : ''; ?>
                                    >
                                        <?php echo e($slot); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <?php if (isset($fieldErrors['appointment_time'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo e($fieldErrors['appointment_time']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-12">
                            <label for="visitReason" class="form-label">Reason for Visit *</label>

                            <textarea
                                class="form-control<?php echo isset($fieldErrors['reason']) ? ' is-invalid' : ''; ?>"
                                id="visitReason"
                                name="reason"
                                rows="3"
                                placeholder="Briefly describe symptoms, follow-up purpose, or consultation notes..."
                                required
                            ><?php echo e($form['reason']); ?></textarea>

                            <?php if (isset($fieldErrors['reason'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo e($fieldErrors['reason']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                    </div>

                    <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2 mt-4 pt-2">

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-calendar-check"></i>
                            <span>Submit Appointment</span>
                        </button>

                        <button
                            type="reset"
                            id="bookingResetBtn"
                            class="btn btn-outline-secondary"
                        >
                            <i class="bi bi-arrow-counterclockwise"></i>
                            <span>Reset</span>
                        </button>

                    </div>

                </form>

            </div>
        </section>
    </div>

    <!-- Clinic Information -->

    <div class="col-12 col-xl-4">
        <section class="surface-card">

            <div class="surface-card-header">
                <h2 class="surface-card-title">Clinic Hours &amp; Notes</h2>
            </div>

            <div class="surface-card-body">

                <div class="detail-kv-row">
                    <span class="detail-kv-label">Mon – Fri</span>
                    <span class="detail-kv-value font-mono-num">08:30 AM – 06:00 PM</span>
                </div>

                <div class="detail-kv-row">
                    <span class="detail-kv-label">Saturday</span>
                    <span class="detail-kv-value font-mono-num">09:00 AM – 02:00 PM</span>
                </div>

                <div class="detail-kv-row">
                    <span class="detail-kv-label">Sunday</span>
                    <span class="detail-kv-value">Emergency Only</span>
                </div>

                <div class="detail-kv-row">
                    <span class="detail-kv-label">Reception Desk</span>
                    <span class="detail-kv-value font-mono-num">+91 44 2490 8820</span>
                </div>

                <div class="roja-alert roja-alert-info mt-4">
                    <i class="bi bi-info-circle-fill mt-1 flex-shrink-0"></i>

                    <div>
                        Form submissions are processed using PHP POST,
                        validated on the server, and saved in the MySQL
                        database using prepared statements.
                        Patient images are validated and stored securely
                        in the patient uploads folder.
                    </div>
                </div>

            </div>
        </section>
    </div>

</div>

<!-- Patient Image Preview Script -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    const input = document.getElementById('patientPhoto');
    const preview = document.getElementById('photoPreview');
    const container = document.getElementById('photoPreviewContainer');
    const error = document.getElementById('photoError');
    const fileName = document.getElementById('photoFileName');
    const form = document.getElementById('bookingForm');

    let previewUrl = null;

    function clearPreview() {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        preview.src = '';
        container.style.display = 'none';
        fileName.textContent = '';
    }

    input.addEventListener('change', function () {

        error.textContent = '';
        clearPreview();

        const file = this.files[0];

        if (!file) {
            return;
        }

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

        container.style.display = 'block';
    });

    form.addEventListener('reset', function () {
        error.textContent = '';
        clearPreview();
    });

});
</script>

<?php include __DIR__ . '/footer.php'; ?>
