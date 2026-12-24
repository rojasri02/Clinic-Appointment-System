
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_admin_login();

$doctors = $_SESSION['doctors'] ?? [];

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
    ? find_doctor_by_id($selectedDoctorParam)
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

        $selectedDoctor = find_doctor_by_id($form['doctor_id']);

        $form['specialization'] = $selectedDoctor['specialization'] ?? '';

        // Patient name validation
        if ($form['patient_name'] === '') {
            $fieldErrors['patient_name'] = 'Patient name is required.';
            $errors[] = $fieldErrors['patient_name'];

        } elseif (strlen($form['patient_name']) < 2) {
            $fieldErrors['patient_name'] = 'Patient name must be at least 2 characters.';
            $errors[] = $fieldErrors['patient_name'];
        }

        // Email validation
        if ($form['email'] === '') {
            $fieldErrors['email'] = 'Email address is required.';
            $errors[] = $fieldErrors['email'];

        } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $fieldErrors['email'] = 'Please enter a valid email address.';
            $errors[] = $fieldErrors['email'];

        } else {

            // Check duplicate email in MySQL
            $checkEmail = $conn->prepare(
                "SELECT id FROM appointments WHERE email = ? LIMIT 1"
            );

            $checkEmail->bind_param("s", $form['email']);
            $checkEmail->execute();

            $emailResult = $checkEmail->get_result();

            if ($emailResult->num_rows > 0) {
                $fieldErrors['email'] = 'This email address already has an appointment.';
                $errors[] = $fieldErrors['email'];
            }

            $checkEmail->close();
        }

        // Phone validation
        if ($form['phone'] === '') {
            $fieldErrors['phone'] = 'Phone number is required.';
            $errors[] = $fieldErrors['phone'];

        } elseif (!is_valid_phone($form['phone'])) {
            $fieldErrors['phone'] = 'Please enter a valid phone number (10 to 15 digits).';
            $errors[] = $fieldErrors['phone'];
        }

        // Gender validation
        if (
            $form['gender'] === '' ||
            !in_array($form['gender'], $allowedGenders, true)
        ) {
            $fieldErrors['gender'] = 'Please select a valid gender option.';
            $errors[] = $fieldErrors['gender'];
        }

        // Doctor validation
        if (!$selectedDoctor) {
            $fieldErrors['doctor_id'] = 'Please select an available doctor.';
            $errors[] = $fieldErrors['doctor_id'];
        }

        // Appointment date validation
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

        // Appointment time validation
        if (
            $form['appointment_time'] === '' ||
            !in_array($form['appointment_time'], $allowedTimes, true)
        ) {
            $fieldErrors['appointment_time'] = 'Please select a valid appointment time slot.';
            $errors[] = $fieldErrors['appointment_time'];
        }

        // Visit reason validation
        if ($form['reason'] === '') {
            $fieldErrors['reason'] = 'Reason for visit is required.';
            $errors[] = $fieldErrors['reason'];

        } elseif (strlen($form['reason']) < 5) {
            $fieldErrors['reason'] = 'Please provide a brief reason for the visit (at least 5 characters).';
            $errors[] = $fieldErrors['reason'];
        }

        // Save appointment in MySQL database
        if (empty($errors)) {

            $doctorName = $selectedDoctor['name'];

            $patientName = $form['patient_name'];
            $email = $form['email'];
            $phone = $form['phone'];
            $gender = $form['gender'];
            $appointmentDate = $form['appointment_date'];
            $appointmentTime = $form['appointment_time'];
            $reason = $form['reason'];

            $stmt = $conn->prepare(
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

            $stmt->bind_param(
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

            if ($stmt->execute()) {

                $newAppointment = [
                    'id' => $conn->insert_id,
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

                $successSummary = $newAppointment;

                // Reset form after successful submission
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

            } else {
                $errors[] = 'Unable to save appointment. Please try again.';
            }

            $stmt->close();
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

                <form id="bookingForm" method="POST" action="booking.php" novalidate>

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
                                        <?php echo $form['doctor_id'] === $doc['id'] ? 'selected' : ''; ?>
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
                    </div>

                </div>

            </div>
        </section>
    </div>

</div>

<?php include __DIR__ . '/footer.php'; ?>
