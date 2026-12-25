
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

require_admin_login();

$errors = [];
$appointment = null;

// Appointment time options
$allowedTimes = [
    '09:00 AM',
    '09:30 AM',
    '10:00 AM',
    '10:30 AM',
    '11:00 AM',
    '11:30 AM',
    '02:00 PM',
    '02:30 PM',
    '03:30 PM',
    '04:30 PM'
];

// Allowed genders
$allowedGenders = [
    'Female',
    'Male',
    'Other',
    'Prefer not to say'
];

// Get appointment ID
$aptId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aptId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
}

if (!$aptId || $aptId <= 0) {
    set_flash('danger', 'Invalid appointment ID.');
    header('Location: appointments.php');
    exit;
}

// Fetch existing appointment using prepared statement
$stmt = $conn->prepare(
    "SELECT id, patient_name, email, phone, gender, doctor,
            appointment_date, appointment_time, reason, status
     FROM appointments
     WHERE id = ?"
);

$stmt->bind_param("i", $aptId);
$stmt->execute();

$result = $stmt->get_result();
$appointment = $result->fetch_assoc();
$stmt->close();

if (!$appointment) {
    set_flash('danger', 'Appointment not found.');
    header('Location: appointments.php');
    exit;
}

// Load existing appointment values
$formData = [
    'patient_name' => $appointment['patient_name'],
    'email' => $appointment['email'],
    'phone' => $appointment['phone'],
    'gender' => $appointment['gender'],
    'doctor' => $appointment['doctor'],
    'appointment_date' => $appointment['appointment_date'],
    'appointment_time' => $appointment['appointment_time'],
    'reason' => $appointment['reason']
];

// Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf()) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    } else {

        // Get submitted values
        foreach ($formData as $field => $value) {
            $formData[$field] = trim($_POST[$field] ?? '');
        }

        // Required field validation
        foreach ($formData as $field => $value) {
            if ($value === '') {
                $errors[] = 'All fields are required.';
                break;
            }
        }

        // Validate email
        if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        // Validate phone
        if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $formData['phone'])) {
            $errors[] = 'Please enter a valid phone number.';
        }

        // Validate gender
        if (!in_array($formData['gender'], $allowedGenders, true)) {
            $errors[] = 'Please select a valid gender.';
        }

        // Validate date
        $dateObject = DateTime::createFromFormat(
            'Y-m-d',
            $formData['appointment_date']
        );

        if (
            !$dateObject ||
            $dateObject->format('Y-m-d') !== $formData['appointment_date']
        ) {
            $errors[] = 'Please enter a valid appointment date.';
        }

        // Validate time
        if (!in_array($formData['appointment_time'], $allowedTimes, true)) {
            $errors[] = 'Please select a valid appointment time.';
        }

        // Check duplicate email, excluding current appointment
        if (filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {

            $checkStmt = $conn->prepare(
                "SELECT id
                 FROM appointments
                 WHERE email = ? AND id != ?
                 LIMIT 1"
            );

            $checkStmt->bind_param(
                "si",
                $formData['email'],
                $aptId
            );

            $checkStmt->execute();
            $duplicateResult = $checkStmt->get_result();

            if ($duplicateResult->num_rows > 0) {
                $errors[] = 'This email is already used for another appointment.';
            }

            $checkStmt->close();
        }

        // Update database
        if (empty($errors)) {

            $patientName = $formData['patient_name'];
            $email = $formData['email'];
            $phone = $formData['phone'];
            $gender = $formData['gender'];
            $doctor = $formData['doctor'];
            $appointmentDate = $formData['appointment_date'];
            $appointmentTime = $formData['appointment_time'];
            $reason = $formData['reason'];

            $updateStmt = $conn->prepare(
                "UPDATE appointments
                 SET patient_name = ?,
                     email = ?,
                     phone = ?,
                     gender = ?,
                     doctor = ?,
                     appointment_date = ?,
                     appointment_time = ?,
                     reason = ?
                 WHERE id = ?"
            );

            $updateStmt->bind_param(
                "ssssssssi",
                $patientName,
                $email,
                $phone,
                $gender,
                $doctor,
                $appointmentDate,
                $appointmentTime,
                $reason,
                $aptId
            );

            if ($updateStmt->execute()) {

                $updateStmt->close();

                set_flash(
                    'success',
                    "Appointment #$aptId updated successfully."
                );

                header('Location: appointments.php');
                exit;

            } else {

                $errors[] = 'Unable to update appointment. Please try again.';
                $updateStmt->close();
            }
        }
    }
}

$pageTitle = 'Edit Appointment — ROJA Clinic Appointment System';
$pageDescription = 'Edit existing appointment details.';
$activePage = 'appointments.php';
$breadcrumbName = 'Edit Appointment';
$pageModals = '';

include __DIR__ . '/header.php';
include __DIR__ . '/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Appointment</h1>
        <p class="page-subtitle">
            Update the details of appointment #<?php echo e($aptId); ?>.
        </p>
    </div>

    <a href="appointments.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i>
        Back to Appointments
    </a>
</div>

<section class="surface-card p-4">

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <strong>Please correct the following:</strong>

            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo e($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form
        method="POST"
        action="edit_appointment.php?id=<?php echo e($aptId); ?>"
    >

        <?php echo csrf_field(); ?>

        <input
            type="hidden"
            name="appointment_id"
            value="<?php echo e($aptId); ?>"
        >

        <div class="row g-3">

            <div class="col-md-6">
                <label for="patient_name" class="form-label">
                    Patient Name
                </label>

                <input
                    type="text"
                    class="form-control"
                    id="patient_name"
                    name="patient_name"
                    value="<?php echo e($formData['patient_name']); ?>"
                    required
                >
            </div>

            <div class="col-md-6">
                <label for="email" class="form-label">
                    Email Address
                </label>

                <input
                    type="email"
                    class="form-control"
                    id="email"
                    name="email"
                    value="<?php echo e($formData['email']); ?>"
                    required
                >
            </div>

            <div class="col-md-6">
                <label for="phone" class="form-label">
                    Phone Number
                </label>

                <input
                    type="tel"
                    class="form-control"
                    id="phone"
                    name="phone"
                    value="<?php echo e($formData['phone']); ?>"
                    required
                >
            </div>

            <div class="col-md-6">
                <label for="gender" class="form-label">
                    Gender
                </label>

                <select
                    class="form-select"
                    id="gender"
                    name="gender"
                    required
                >
                    <?php foreach ($allowedGenders as $gender): ?>
                        <option
                            value="<?php echo e($gender); ?>"
                            <?php echo $formData['gender'] === $gender ? 'selected' : ''; ?>
                        >
                            <?php echo e($gender); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label for="doctor" class="form-label">
                    Doctor Name
                </label>

                <input
                    type="text"
                    class="form-control"
                    id="doctor"
                    name="doctor"
                    value="<?php echo e($formData['doctor']); ?>"
                    required
                >
            </div>

            <div class="col-md-6">
                <label for="appointment_date" class="form-label">
                    Appointment Date
                </label>

                <input
                    type="date"
                    class="form-control"
                    id="appointment_date"
                    name="appointment_date"
                    value="<?php echo e($formData['appointment_date']); ?>"
                    required
                >
            </div>

            <div class="col-md-6">
                <label for="appointment_time" class="form-label">
                    Appointment Time
                </label>

                <select
                    class="form-select"
                    id="appointment_time"
                    name="appointment_time"
                    required
                >
                    <?php foreach ($allowedTimes as $time): ?>
                        <option
                            value="<?php echo e($time); ?>"
                            <?php echo $formData['appointment_time'] === $time ? 'selected' : ''; ?>
                        >
                            <?php echo e($time); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12">
                <label for="reason" class="form-label">
                    Reason for Appointment
                </label>

                <textarea
                    class="form-control"
                    id="reason"
                    name="reason"
                    rows="4"
                    required
                ><?php echo e($formData['reason']); ?></textarea>
            </div>

        </div>

        <div class="mt-4 d-flex flex-wrap gap-2">

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i>
                Save Changes
            </button>

            <a href="appointments.php" class="btn btn-outline-secondary">
                Cancel
            </a>

        </div>

    </form>

</section>

<?php include __DIR__ . '/footer.php'; ?>
