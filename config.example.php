<?php
/**
 * ROJA – Clinic Appointment System
 * Example configuration file.
 * Copy this file to config.php for local setup.
 * Do not store real personal information in this file.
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
 * Safely escape output.
 */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token.
 */
function verify_csrf(): bool
{
    $submitted = $_POST['csrf_token'] ?? '';

    return is_string($submitted)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submitted);
}

/**
 * CSRF hidden input.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '" />';
}

/**
 * Flash message.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Get flash message.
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
 * Render alert.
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
 * Render validation errors.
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
 * Validate Indian mobile number.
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
 * Validate date.
 */
function is_valid_date(string $date): bool
{
    $parsed = DateTime::createFromFormat('Y-m-d', $date);

    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

/**
 * Format date.
 */
function format_display_date(string $date): string
{
    $parsed = DateTime::createFromFormat('Y-m-d', $date);

    return $parsed ? $parsed->format('d M Y') : $date;
}

/**
 * Doctor initials.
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
 * Appointment status badge.
 * Supports Pending, Confirmed, Completed and Cancelled.
 */
function status_badge_meta(string $status): array
{
    switch (strtolower(trim($status))) {
        case 'confirmed':
            return [
                'class' => 'status-confirmed',
                'icon' => 'bi-check-circle',
                'label' => 'Confirmed'
            ];

        case 'completed':
            return [
                'class' => 'status-completed',
                'icon' => 'bi-check2-all',
                'label' => 'Completed'
            ];

        case 'cancelled':
            return [
                'class' => 'status-cancelled',
                'icon' => 'bi-x-circle',
                'label' => 'Cancelled'
            ];

        case 'pending':
        default:
            return [
                'class' => 'status-pending',
                'icon' => 'bi-clock',
                'label' => 'Pending'
            ];
    }
}

/**
 * Generate next record ID.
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
 * Seed empty example session data.
 *
 * Actual doctors, patients and appointments are managed
 * through the application's database.
 */
function seed_clinic_session(): void
{
    if (!isset($_SESSION['admin'])) {
        $_SESSION['admin'] = [
            'id' => 'ADM-01',
            'name' => 'Demo Administrator',
            'email' => 'admin@example.com',
            'phone' => '',
            'role' => 'Clinic Administrator',
            'department' => 'Operations',
            'joined' => '01 Jan 2026',
            'avatar' => 'images/admin-avatar.jpg',
        ];
    }

    if (!isset($_SESSION['doctors'])) {
        $_SESSION['doctors'] = [];
    }

    if (!isset($_SESSION['patients'])) {
        $_SESSION['patients'] = [];
    }

    if (!isset($_SESSION['appointments'])) {
        $_SESSION['appointments'] = [];
    }
}

/**
 * Protect every admin-only page.
 * Unauthenticated users are redirected to index.php.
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
 * Find doctor by ID.
 */
function find_doctor_by_id(string $doctorId): ?array
{
    foreach ($_SESSION['doctors'] ?? [] as $doctor) {
        if (($doctor['id'] ?? '') === $doctorId) {
            return $doctor;
        }
    }

    return null;
}

seed_clinic_session();