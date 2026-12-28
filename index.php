
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Your session expired. Please refresh and try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if ($username === '') {
            $errors[] = 'Username is required.';
        }

        if ($password === '') {
            $errors[] = 'Password is required.';
        }

        if (empty($errors)) {
            $stmt = $conn->prepare(
                "SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1"
            );

            if ($stmt) {
                $stmt->bind_param("s", $username);
                $stmt->execute();

                $result = $stmt->get_result();
                $admin = $result->fetch_assoc();

                $stmt->close();

                if ($admin && password_verify($password, $admin['password_hash'])) {
                    session_regenerate_id(true);

                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];

                    header('Location: dashboard.php');
                    exit;
                }
            }

            $errors[] = 'Invalid username or password. Please try again.';
        }
    }
}

$flash = get_flash();
$pageTitle = 'Admin Login — ROJA Clinic Appointment System';
$pageDescription = 'Sign in to the ROJA Clinic Appointment System admin portal.';
$includeMetaOg = true;
$showShellFooter = false;

include __DIR__ . '/header.php';
?>

<main class="login-shell">

  <section class="login-visual-panel" aria-label="ROJA Clinic overview">

    <img src="images/clinic-login.jpg"
         alt="Bright modern reception lobby at ROJA Clinic"
         class="login-visual-img"
         referrerpolicy="no-referrer" />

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
        Enter your administrator username and password to open the clinic dashboard.
      </p>

      <div id="loginAlert"
           class="mb-3<?php echo (empty($errors) && !$flash) ? ' d-none' : ''; ?>"
           aria-live="polite">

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

          <label for="loginUsername" class="form-label">
            Username
          </label>

          <input type="text"
                 class="form-control"
                 id="loginUsername"
                 name="username"
                 placeholder="Enter admin username"
                 value="<?php echo e($username); ?>"
                 autocomplete="username"
                 required />

        </div>

        <div class="mb-3">

          <div class="d-flex align-items-center justify-content-between mb-1">

            <label for="loginPassword" class="form-label mb-0">
              Password
            </label>

          </div>

          <div class="input-group">

            <input type="password"
                   class="form-control"
                   id="loginPassword"
                   name="password"
                   placeholder="Enter your password"
                   autocomplete="current-password"
                   required />

            <button type="button"
                    class="btn-toggle-pw"
                    id="togglePassword"
                    aria-label="Show password"
                    aria-pressed="false">

              <i class="bi bi-eye" aria-hidden="true"></i>

            </button>

          </div>

        </div>

        <div class="d-flex align-items-center justify-content-between mb-4">

          <div class="form-check mb-0">

            <input class="form-check-input"
                   type="checkbox"
                   id="rememberMe"
                   name="remember"
                   value="1"
                   checked />

            <label class="form-check-label small text-secondary"
                   for="rememberMe">
              Remember me on this device
            </label>

          </div>

        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">

          <i class="bi bi-box-arrow-in-right"></i>

          <span>Sign In</span>

        </button>

      </form>

    </div>

    <footer class="d-flex flex-wrap align-items-center justify-content-between gap-2 small text-secondary pt-3 border-top">

      <span>&copy; <?php echo date('Y'); ?> ROJA Clinic</span>

      <span>PHP Internship Project</span>

    </footer>

  </section>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const passwordInput = document.getElementById('loginPassword');
    const toggleButton = document.getElementById('togglePassword');

    if (passwordInput && toggleButton) {

        toggleButton.addEventListener('click', function () {

            const isPasswordHidden = passwordInput.type === 'password';

            if (isPasswordHidden) {
                passwordInput.type = 'text';

                toggleButton.innerHTML = '<i class="bi bi-eye-slash" aria-hidden="true"></i>';

                toggleButton.setAttribute('aria-label', 'Hide password');
                toggleButton.setAttribute('aria-pressed', 'true');

            } else {
                passwordInput.type = 'password';

                toggleButton.innerHTML = '<i class="bi bi-eye" aria-hidden="true"></i>';

                toggleButton.setAttribute('aria-label', 'Show password');
                toggleButton.setAttribute('aria-pressed', 'false');
            }

            passwordInput.focus();

        });

    }

});
</script>

<?php include __DIR__ . '/footer.php'; ?>
