
<?php
/**
 * ROJA – Clinic Appointment System
 * Session setup, sample data seeding, and shared validation/security helpers.
 * No database is used; all records are stored temporarily in $_SESSION.
 */

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps,
    ]);
    session_start();
}

/**
 * Safely escape output to prevent Cross-Site Scripting (XSS).
 */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate or retrieve a per-session CSRF token for POST forms.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate a submitted CSRF token against the session token.
 */
function verify_csrf(): bool
{
    $submitted = $_POST['csrf_token'] ?? '';
    return is_string($submitted)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submitted);
}

/**
 * Render a hidden CSRF input inside forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '" />';
}

/**
 * Store a one-time flash alert in the session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash alert.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Render a styled ROJA alert box safely.
 */
function render_alert(string $type, string $message, bool $escapeMessage = true): string
{
    $allowedTypes = ['success', 'danger', 'info'];
    $variant = in_array($type, $allowedTypes, true) ? $type : 'info';
    $icons = [
        'success' => 'bi-check-circle-fill',
        'danger' => 'bi-exclamation-circle-fill',
        'info' => 'bi-info-circle-fill',
    ];
    $content = $escapeMessage ? e($message) : $message;
    return '<div class="roja-alert roja-alert-' . $variant . '" role="alert">'
        . '<i class="bi ' . $icons[$variant] . ' mt-1 flex-shrink-0"></i>'
        . '<div>' . $content . '</div>'
        . '</div>';
}

/**
 * Render a list of validation errors inside an alert banner.
 */
function render_error_list(array $errors): string
{
    if (empty($errors)) {
        return '';
    }
    if (count($errors) === 1) {
        return render_alert('danger', reset($errors));
    }
    $items = '';
    foreach ($errors as $error) {
        $items .= '<li>' . e($error) . '</li>';
    }
    return render_alert(
        'danger',
        '<strong>Please fix the following errors:</strong><ul class="mb-0 mt-1 ps-3">' . $items . '</ul>',
        false
    );
}

/**
 * Validate an Indian mobile number.
 * Accepts 10 digits or +91 / 91 country code.
 * Must start with 6, 7, 8 or 9.
 * Rejects repeated and descending sequential numbers.
 */
function is_valid_phone(string $phone): bool
{
    $phone = trim($phone);

    if (!preg_match('/^\+?[0-9\s\-()]+$/', $phone)) {
        return false;
    }

    $digits = preg_replace('/\D/', '', $phone);

    if (strlen($digits) === 12 && substr($digits, 0, 2) === '91') {
        $digits = substr($digits, 2);
    }

    if (!preg_match('/^[6-9][0-9]{9}$/', $digits)) {
        return false;
    }

    if (preg_match('/^([0-9])\1{9}$/', $digits)) {
        return false;
    }

    if ($digits === '9876543210') {
        return false;
    }

    return true;
}

/**
 * Validate a strict YYYY-MM-DD date string.
 */
function is_valid_date(string $date): bool
{
    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

/**
 * Format YYYY-MM-DD into a human-friendly label like "21 Dec 2026".
 */
function format_display_date(string $date): string
{
    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    return $parsed ? $parsed->format('d M Y') : $date;
}

/**
 * Build up to 2 uppercase initials from a doctor's name.
 */
function doctor_initials(string $name): string
{
    $clean = trim(preg_replace('/^Dr\.\s*/i', '', $name));
    $parts = preg_split('/\s+/', $clean) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') {
            $initials .= strtoupper(substr($part, 0, 1));
        }
    }
    return $initials !== '' ? $initials : 'DR';
}

/**
 * Return the CSS class and icon for an appointment status.
 */
function status_badge_meta(string $status): array
{
    switch (strtolower($status)) {
        case 'confirmed':
            return ['class' => 'status-confirmed', 'icon' => 'bi-check-circle', 'label' => 'Confirmed'];
        case 'completed':
            return ['class' => 'status-completed', 'icon' => 'bi-check2-all', 'label' => 'Completed'];
        default:
            return ['class' => 'status-pending', 'icon' => 'bi-clock', 'label' => 'Pending'];
    }
}

/**
 * Generate the next prefixed ID from a session array.
 */
function next_record_id(array $records, string $prefix, int $startNumber): string
{
    $max = $startNumber - 1;
    foreach ($records as $record) {
        $id = (string)($record['id'] ?? '');
        if (preg_match('/^' . preg_quote($prefix, '/') . '-(\d+)$/', $id, $m)) {
            $num = (int)$m[1];
            if ($num > $max) {
                $max = $num;
            }
        }
    }
    return $prefix . '-' . ($max + 1);
}

/**
 * Seed default session data once per browser session.
 */
function seed_clinic_session(): void
{
    if (!isset($_SESSION['admin'])) {
        $envPassword = getenv('ROJA_ADMIN_PASSWORD');
        $_SESSION['admin'] = [
            'id' => 'ADM-01',
            'name' => 'Roja Sri',
            'email' => 'admin@rojaclinic.com',
            'phone' => '+91 98400 77880',
            'role' => 'Clinic Administrator',
            'department' => 'Operations',
            'joined' => '15 Jan 2025',
            'avatar' => 'images/admin-avatar.jpg',
            'password_hash' => ($envPassword !== false && $envPassword !== '')
                ? password_hash($envPassword, PASSWORD_DEFAULT)
                : null,
        ];
    }

    if (!isset($_SESSION['doctors'])) {
        $_SESSION['doctors'] = [
            [
                'id' => 'DR-201',
                'name' => 'Dr. Arvind Menon',
                'specialization' => 'Cardiology',
                'email' => 'arvind.menon@rojaclinic.com',
                'phone' => '+91 98410 11201',
                'availability' => 'Mon – Fri, 09:00 AM – 01:00 PM',
                'short_hours' => '09:00 – 13:00',
                'avatar' => 'images/doctor-cardiology.jpg',
            ],
            [
                'id' => 'DR-202',
                'name' => 'Dr. Meera Lin',
                'specialization' => 'Pediatrics',
                'email' => 'meera.lin@rojaclinic.com',
                'phone' => '+91 98410 11202',
                'availability' => 'Mon – Sat, 09:30 AM – 03:00 PM',
                'short_hours' => '09:30 – 15:00',
                'avatar' => 'images/doctor-pediatrics.jpg',
            ],
            [
                'id' => 'DR-203',
                'name' => 'Dr. Priya Sharma',
                'specialization' => 'Dermatology',
                'email' => 'priya.sharma@rojaclinic.com',
                'phone' => '+91 98410 11203',
                'availability' => 'Mon – Fri, 10:00 AM – 04:00 PM',
                'short_hours' => '10:00 – 16:00',
                'avatar' => 'images/doctor-dermatology.jpg',
            ],
            [
                'id' => 'DR-204',
                'name' => 'Dr. Vikram Nair',
                'specialization' => 'General Medicine',
                'email' => 'vikram.nair@rojaclinic.com',
                'phone' => '+91 98410 11204',
                'availability' => 'Mon – Sat, 08:30 AM – 02:30 PM',
                'short_hours' => '08:30 – 14:30',
                'avatar' => '',
            ],
            [
                'id' => 'DR-205',
                'name' => 'Dr. Sandeep Rao',
                'specialization' => 'Orthopedics',
                'email' => 'sandeep.rao@rojaclinic.com',
                'phone' => '+91 98410 11205',
                'availability' => 'Tue – Sat, 11:00 AM – 05:00 PM',
                'short_hours' => '11:00 – 17:00',
                'avatar' => '',
            ],
            [
                'id' => 'DR-206',
                'name' => 'Dr. Kavya Iyer',
                'specialization' => 'Gynecology',
                'email' => 'kavya.iyer@rojaclinic.com',
                'phone' => '+91 98410 11206',
                'availability' => 'Mon – Fri, 02:00 PM – 06:00 PM',
                'short_hours' => '14:00 – 18:00',
                'avatar' => '',
            ],
        ];
    }

    if (!isset($_SESSION['patients'])) {
        $_SESSION['patients'] = [
            [
                'id' => 'PT-1001',
                'name' => 'Ananya Krishnan',
                'email' => 'ananya.k@example.com',
                'phone' => '+91 98401 22310',
                'gender' => 'Female',
                'dob' => '1992-04-14',
                'address' => '42 Anna Nagar West, Chennai',
            ],
            [
                'id' => 'PT-1002',
                'name' => 'Karthik Subramanian',
                'email' => 'karthik.s@example.com',
                'phone' => '+91 98402 44812',
                'gender' => 'Male',
                'dob' => '1988-09-23',
                'address' => '18 Adyar Main Rd, Chennai',
            ],
            [
                'id' => 'PT-1003',
                'name' => 'Divya Raghavan',
                'email' => 'divya.raghavan@example.com',
                'phone' => '+91 97910 31894',
                'gender' => 'Female',
                'dob' => '1995-11-08',
                'address' => '7 Velachery Bypass Rd, Chennai',
            ],
            [
                'id' => 'PT-1004',
                'name' => 'Rahul Deshmukh',
                'email' => 'rahul.d@example.com',
                'phone' => '+91 99620 55102',
                'gender' => 'Male',
                'dob' => '1984-01-30',
                'address' => '105 T. Nagar North, Chennai',
            ],
            [
                'id' => 'PT-1005',
                'name' => 'Sneha Patel',
                'email' => 'sneha.patel@example.com',
                'phone' => '+91 94440 77219',
                'gender' => 'Female',
                'dob' => '1997-07-19',
                'address' => '24 Mylapore East St, Chennai',
            ],
            [
                'id' => 'PT-1006',
                'name' => 'Arjun Balaji',
                'specialization' => '',
                'email' => 'arjun.balaji@example.com',
                'phone' => '+91 98840 60128',
                'gender' => 'Male',
                'dob' => '1979-12-03',
                'address' => '89 Besant Nagar 2nd Ave, Chennai',
            ],
        ];
    }

    if (!isset($_SESSION['appointments'])) {
        $_SESSION['appointments'] = [
            [
                'id' => 'APT-401',
                'patient' => 'Ananya Krishnan',
                'email' => 'ananya.k@example.com',
                'phone' => '+91 98401 22310',
                'gender' => 'Female',
                'doctor_id' => 'DR-201',
                'doctor_name' => 'Dr. Arvind Menon',
                'specialization' => 'Cardiology',
                'date' => '2026-12-23',
                'time' => '09:30 AM',
                'reason' => 'Routine cardiac follow-up and ECG review',
                'status' => 'Confirmed',
            ],
            [
                'id' => 'APT-402',
                'patient' => 'Karthik Subramanian',
                'email' => 'karthik.s@example.com',
                'phone' => '+91 98402 44812',
                'gender' => 'Male',
                'doctor_id' => 'DR-202',
                'doctor_name' => 'Dr. Meera Lin',
                'specialization' => 'Pediatrics',
                'date' => '2026-12-23',
                'time' => '10:15 AM',
                'reason' => 'Child immunization schedule and growth check',
                'status' => 'Pending',
            ],
            [
                'id' => 'APT-403',
                'patient' => 'Divya Raghavan',
                'email' => 'divya.raghavan@example.com',
                'phone' => '+91 97910 31894',
                'gender' => 'Female',
                'doctor_id' => 'DR-203',
                'doctor_name' => 'Dr. Priya Sharma',
                'specialization' => 'Dermatology',
                'date' => '2026-12-23',
                'time' => '11:00 AM',
                'reason' => 'Skin allergy consultation and prescription renewal',
                'status' => 'Completed',
            ],
            [
                'id' => 'APT-404',
                'patient' => 'Rahul Deshmukh',
                'email' => 'rahul.d@example.com',
                'phone' => '+91 99620 55102',
                'gender' => 'Male',
                'doctor_id' => 'DR-204',
                'doctor_name' => 'Dr. Vikram Nair',
                'specialization' => 'General Medicine',
                'date' => '2026-12-23',
                'time' => '12:00 PM',
                'reason' => 'Annual physical screening and blood panel discussion',
                'status' => 'Confirmed',
            ],
            [
                'id' => 'APT-405',
                'patient' => 'Sneha Patel',
                'email' => 'sneha.patel@example.com',
                'phone' => '+91 94440 77219',
                'gender' => 'Female',
                'doctor_id' => 'DR-205',
                'doctor_name' => 'Dr. Sandeep Rao',
                'specialization' => 'Orthopedics',
                'date' => '2026-12-24',
                'time' => '02:30 PM',
                'reason' => 'Right knee pain assessment after jogging injury',
                'status' => 'Pending',
            ],
            [
                'id' => 'APT-406',
                'patient' => 'Lakshmi Narayanan',
                'email' => 'lakshmi.n@example.com',
                'phone' => '+91 98405 11902',
                'gender' => 'Female',
                'doctor_id' => 'DR-206',
                'doctor_name' => 'Dr. Kavya Iyer',
                'specialization' => 'Gynecology',
                'date' => '2026-12-24',
                'time' => '03:30 PM',
                'reason' => 'Routine prenatal wellness review',
                'status' => 'Confirmed',
            ],
            [
                'id' => 'APT-407',
                'patient' => 'Arjun Balaji',
                'email' => 'arjun.balaji@example.com',
                'phone' => '+91 98840 60128',
                'gender' => 'Male',
                'doctor_id' => 'DR-201',
                'doctor_name' => 'Dr. Arvind Menon',
                'specialization' => 'Cardiology',
                'date' => '2026-12-22',
                'time' => '10:00 AM',
                'reason' => 'Blood pressure medication adjustment',
                'status' => 'Completed',
            ],
            [
                'id' => 'APT-408',
                'patient' => 'Nandini Verma',
                'email' => 'nandini.v@example.com',
                'phone' => '+91 98409 44120',
                'gender' => 'Female',
                'doctor_id' => 'DR-204',
                'doctor_name' => 'Dr. Vikram Nair',
                'specialization' => 'General Medicine',
                'date' => '2026-12-25',
                'time' => '09:00 AM',
                'reason' => 'Seasonal fever and fatigue follow-up',
                'status' => 'Pending',
            ],
        ];
    }
}

/**
 * Redirect unauthenticated visitors back to the login page.
 */
function require_admin_login(): void
{
    if (empty($_SESSION['admin_logged_in'])) {
        set_flash('info', 'Please sign in to access the clinic admin portal.');
        header('Location: index.php');
        exit;
    }
}

/**
 * Find a doctor record by ID.
 */
function find_doctor_by_id(string $doctorId): ?array
{
    foreach ($_SESSION['doctors'] ?? [] as $doctor) {
        if ($doctor['id'] === $doctorId) {
            return $doctor;
        }
    }
    return null;
}

seed_clinic_session();
