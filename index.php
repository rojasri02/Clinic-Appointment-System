<?php
require_once __DIR__ . '/config.php';

// Redirect already-authenticated admins straight to the dashboard
if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$email = $_SESSION['admin']['email'] ?? 'admin@rojaclinic.com';
$passwordSet = !empty($_SESSION['admin']['password_hash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if ($email === '') {
            $errors[] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if ($password === '') {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }

        if (empty($errors)) {
            if (!$passwordSet) {
                // First-run session setup: hash the user's chosen password with PHP password_hash()
                // so no plaintext credential is ever hardcoded in source code.
                $_SESSION['admin']['email'] = $email;
                $_SESSION['admin']['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                $_SESSION['admin_logged_in'] = true;
                session_regenerate_id(true);
                set_flash('success', 'Welcome to ROJA Clinic! Your admin session password has been set securely.');
                header('Location: dashboard.php');
                exit;
            }

            $storedEmail = strtolower($_SESSION['admin']['email'] ?? '');
            $storedHash = $_SESSION['admin']['password_hash'];

            if (strtolower($email) === $storedEmail && password_verify($password, $storedHash)) {
                $_SESSION['admin_logged_in'] = true;
                session_regenerate_id(true);
                header('Location: dashboard.php');
                exit;
            }

            $errors[] = 'Invalid email address or password. Please try again.';
        }
    }
}

$flash = get_flash();
$pageTitle = 'Admin Login — ROJA Clinic Appointment System';
$pageDescription = 'Sign in to the ROJA Clinic Appointment System admin portal to manage patients, doctors, and appointments.';
$includeMetaOg = true;
$showShellFooter = false;

include __DIR__ . '/header.php';
?>
    <main class="login-shell">
      <!-- Left Architectural Medical Visual (Desktop) -->
      <section class="login-visual-panel" aria-label="ROJA Clinic overview">
        <img
          src="images/clinic-login.jpg"
          alt="Bright modern reception lobby at ROJA Clinic"
          class="login-visual-img"
          referrerpolicy="no-referrer"
        />
        <div class="login-visual-scrim" aria-hidden="true"></div>

        <div class="login-visual-content">
          <div class="mb-4">
            <span class="brand-mark brand-mark-light">
              <span class="brand-icon-box" aria-hidden="true">
                <i class="bi bi-hospital"></i>
              </span>
              <span>ROJA Clinic</span>
            </span>
          </div>
          <h1 class="login-visual-title">
            Streamlined care coordination for modern clinics.
          </h1>
          <p class="login-visual-desc">
            Manage outpatient schedules, doctor availability, and patient records
            from one calm, organized administrative workspace.
          </p>
          <div class="login-visual-meta">
            <span>Outpatient Scheduling</span>
            <span aria-hidden="true">·</span>
            <span>Patient Directory</span>
            <span aria-hidden="true">·</span>
            <span>Physician Roster</span>
          </div>
        </div>
      </section>

      <!-- Right Admin Login Form Panel -->
      <section class="login-form-panel">
        <div class="d-flex align-items-center justify-content-between">
          <a href="index.php" class="brand-mark">
            <span class="brand-icon-box" aria-hidden="true">
              <i class="bi bi-hospital"></i>
            </span>
            <span>ROJA Clinic</span>
          </a>
          <span class="small text-secondary">Admin Portal</span>
        </div>

        <div class="login-form-wrap">
          <h2 class="login-heading">Welcome back</h2>
          <p class="login-subtext">
            <?php if (!$passwordSet): ?>
              Set your admin email and password (6+ characters) to start your PHP session.
            <?php else: ?>
              Enter your administrator credentials to open the clinic dashboard.
            <?php endif; ?>
          </p>

          <div id="loginAlert" class="mb-3<?php echo (empty($errors) && !$flash) ? ' d-none' : ''; ?>" aria-live="polite">
            <?php if ($flash): ?>
              <?php echo render_alert($flash['type'], $flash['message']); ?>
            <?php endif; ?>
            <?php if (!empty($errors)): ?>
              <?php echo render_error_list($errors); ?>
            <?php endif; ?>
          </div>

          <form id="loginForm" method="POST" action="index.php" novalidate>
            <?php echo csrf_field(); ?>

            <div class="mb-3">
              <label for="loginEmail" class="form-label">Email address</label>
              <input
                type="email"
                class="form-control"
                id="loginEmail"
                name="email"
                placeholder="admin@rojaclinic.com"
                value="<?php echo e($email); ?>"
                autocomplete="username"
                required
              />
            </div>

            <div class="mb-3">
              <div class="d-flex align-items-center justify-content-between mb-1">
                <label for="loginPassword" class="form-label mb-0">Password</label>
                <a href="#" id="forgotPasswordLink" class="small fw-medium">
                  Forgot password?
                </a>
              </div>
              <div class="input-group">
                <input
                  type="password"
                  class="form-control"
                  id="loginPassword"
                  name="password"
                  placeholder="<?php echo $passwordSet ? 'Enter your password' : 'Create a password (min 6 chars)'; ?>"
                  autocomplete="current-password"
                  required
                />
                <button
                  type="button"
                  class="btn-toggle-pw"
                  data-toggle-password="#loginPassword"
                  aria-label="Show password"
                  aria-pressed="false"
                >
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <div class="d-flex align-items-center justify-content-between mb-4">
              <div class="form-check mb-0">
                <input
                  class="form-check-input"
                  type="checkbox"
                  id="rememberMe"
                  name="remember"
                  value="1"
                  checked
                />
                <label class="form-check-label small text-secondary" for="rememberMe">
                  Remember me on this device
                </label>
              </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2">
              <i class="bi bi-box-arrow-in-right"></i>
              <span>Sign In</span>
            </button>
          </form>

          <div class="demo-hint mt-4">
            <strong>PHP session mode:</strong> Submitted forms are validated on
            the server with PHP and stored temporarily in <code>$_SESSION</code>.
            No database connection is required.
          </div>
        </div>

        <footer class="d-flex flex-wrap align-items-center justify-content-between gap-2 small text-secondary pt-3 border-top">
          <span>&copy; <?php echo date('Y'); ?> ROJA Clinic</span>
          <span>PHP Internship Project</span>
        </footer>
      </section>
    </main>
<?php include __DIR__ . '/footer.php'; ?>
