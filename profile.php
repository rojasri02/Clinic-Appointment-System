<?php
require_once __DIR__ . '/config.php';
require_admin_login();

$profileErrors = [];
$profileSuccess = '';
$passwordErrors = [];
$passwordSuccess = '';
$editingProfile = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $profileErrors[] = 'Your session expired. Please refresh the page and try again.';
    } else {
        $formType = $_POST['form_type'] ?? '';

        if ($formType === 'profile') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');

            if ($name === '') {
                $profileErrors[] = 'Full name is required.';
            }
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $profileErrors[] = 'Please enter a valid email address.';
            }
            if ($phone === '' || !is_valid_phone($phone)) {
                $profileErrors[] = 'Please enter a valid phone number (10 to 15 digits).';
            }

            if (empty($profileErrors)) {
                $_SESSION['admin']['name'] = $name;
                $_SESSION['admin']['email'] = $email;
                $_SESSION['admin']['phone'] = $phone;
                $profileSuccess = 'Profile details updated successfully in your PHP session.';
            } else {
                $editingProfile = true;
            }
        } elseif ($formType === 'password') {
            $currentPassword = (string)($_POST['current_password'] ?? '');
            $newPassword = (string)($_POST['new_password'] ?? '');
            $confirmPassword = (string)($_POST['confirm_password'] ?? '');
            $storedHash = $_SESSION['admin']['password_hash'] ?? null;

            if ($currentPassword === '') {
                $passwordErrors[] = 'Current password is required.';
            } elseif ($storedHash && !password_verify($currentPassword, $storedHash)) {
                $passwordErrors[] = 'Current password is incorrect.';
            }

            if (strlen($newPassword) < 8) {
                $passwordErrors[] = 'New password must be at least 8 characters long.';
            }

            if ($newPassword !== $confirmPassword) {
                $passwordErrors[] = 'New password and confirmation do not match.';
            }

            if (empty($passwordErrors)) {
                $_SESSION['admin']['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
                $passwordSuccess = 'Password updated securely in your PHP session.';
            }
        }
    }
}

$admin = $_SESSION['admin'];
$pageTitle = 'Admin Profile — ROJA Clinic Appointment System';
$pageDescription = 'View and update clinic administrator profile details and password settings.';
$activePage = 'profile.php';
$breadcrumbName = 'Admin Profile';

include __DIR__ . '/header.php';
include __DIR__ . '/navbar.php';
?>
          <div class="page-header">
            <div>
              <h1 class="page-title">Admin Profile</h1>
              <p class="page-subtitle">
                Manage your administrator contact information and password.
              </p>
            </div>
          </div>

          <div class="row g-4">
            <!-- Profile Summary Card -->
            <div class="col-12 col-lg-4">
              <section class="surface-card">
                <div class="surface-card-body text-center">
                  <img
                    src="<?php echo e($admin['avatar']); ?>"
                    alt="<?php echo e($admin['name']); ?> profile portrait"
                    class="avatar-lg mx-auto mb-3"
                    referrerpolicy="no-referrer"
                  />
                  <h2 class="h5 fw-bold mb-1" id="profileDisplayName"><?php echo e($admin['name']); ?></h2>
                  <p class="small text-secondary mb-3"><?php echo e($admin['role']); ?> · ID #<?php echo e($admin['id']); ?></p>

                  <div class="text-start border-top pt-3 mt-2">
                    <div class="detail-kv-row">
                      <span class="detail-kv-label">Email</span>
                      <span class="detail-kv-value" id="profileDisplayEmail"><?php echo e($admin['email']); ?></span>
                    </div>
                    <div class="detail-kv-row">
                      <span class="detail-kv-label">Phone</span>
                      <span class="detail-kv-value font-mono-num" id="profileDisplayPhone"><?php echo e($admin['phone']); ?></span>
                    </div>
                    <div class="detail-kv-row">
                      <span class="detail-kv-label">Department</span>
                      <span class="detail-kv-value"><?php echo e($admin['department']); ?></span>
                    </div>
                    <div class="detail-kv-row">
                      <span class="detail-kv-label">Joined</span>
                      <span class="detail-kv-value font-mono-num"><?php echo e($admin['joined']); ?></span>
                    </div>
                  </div>
                </div>
              </section>
            </div>

            <!-- Profile Details & Password Forms -->
            <div class="col-12 col-lg-8 d-flex flex-column gap-4">
              <!-- Editable Profile Information -->
              <section class="surface-card">
                <div class="surface-card-header">
                  <div>
                    <h2 class="surface-card-title">Profile Information</h2>
                    <p class="small text-secondary mb-0">
                      Click Edit Profile to update your details using PHP POST.
                    </p>
                  </div>
                  <button
                    type="button"
                    id="enableEditProfileBtn"
                    class="btn btn-outline-secondary btn-sm<?php echo $editingProfile ? ' d-none' : ''; ?>"
                  >
                    <i class="bi bi-pencil"></i>
                    <span>Edit Profile</span>
                  </button>
                </div>

                <div class="surface-card-body">
                  <div id="profileAlert" class="mb-3<?php echo ($profileSuccess === '' && empty($profileErrors)) ? ' d-none' : ''; ?>" aria-live="polite">
                    <?php if ($profileSuccess !== ''): ?>
                      <?php echo render_alert('success', $profileSuccess); ?>
                    <?php elseif (!empty($profileErrors)): ?>
                      <?php echo render_error_list($profileErrors); ?>
                    <?php endif; ?>
                  </div>

                  <form id="profileEditForm" method="POST" action="profile.php" novalidate>
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="form_type" value="profile" />

                    <div class="row g-3">
                      <div class="col-12 col-md-6">
                        <label for="adminFullName" class="form-label">Full Name</label>
                        <input
                          type="text"
                          class="form-control"
                          id="adminFullName"
                          name="name"
                          value="<?php echo e($editingProfile ? ($_POST['name'] ?? $admin['name']) : $admin['name']); ?>"
                          data-editable
                          <?php echo $editingProfile ? '' : 'readonly'; ?>
                          required
                        />
                      </div>
                      <div class="col-12 col-md-6">
                        <label for="adminEmailInput" class="form-label">Email Address</label>
                        <input
                          type="email"
                          class="form-control"
                          id="adminEmailInput"
                          name="email"
                          value="<?php echo e($editingProfile ? ($_POST['email'] ?? $admin['email']) : $admin['email']); ?>"
                          data-editable
                          <?php echo $editingProfile ? '' : 'readonly'; ?>
                          required
                        />
                      </div>
                      <div class="col-12 col-md-6">
                        <label for="adminPhoneInput" class="form-label">Phone Number</label>
                        <input
                          type="tel"
                          class="form-control font-mono-num"
                          id="adminPhoneInput"
                          name="phone"
                          value="<?php echo e($editingProfile ? ($_POST['phone'] ?? $admin['phone']) : $admin['phone']); ?>"
                          data-editable
                          <?php echo $editingProfile ? '' : 'readonly'; ?>
                          required
                        />
                      </div>
                      <div class="col-12 col-md-6">
                        <label for="adminRoleInput" class="form-label">Role</label>
                        <input
                          type="text"
                          class="form-control"
                          id="adminRoleInput"
                          value="<?php echo e($admin['role']); ?>"
                          readonly
                        />
                      </div>
                    </div>

                    <div id="profileEditActions" class="d-flex flex-wrap gap-2 mt-4<?php echo $editingProfile ? '' : ' d-none'; ?>">
                      <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2"></i>
                        <span>Save Changes</span>
                      </button>
                      <button type="button" id="cancelEditProfileBtn" class="btn btn-outline-secondary">
                        Cancel
                      </button>
                    </div>
                  </form>
                </div>
              </section>

              <!-- Change Password Card -->
              <section class="surface-card">
                <div class="surface-card-header">
                  <div>
                    <h2 class="surface-card-title">Change Password</h2>
                    <p class="small text-secondary mb-0">
                      Verifies your current password and stores the new hash in PHP session.
                    </p>
                  </div>
                </div>

                <div class="surface-card-body">
                  <div id="passwordAlert" class="mb-3<?php echo ($passwordSuccess === '' && empty($passwordErrors)) ? ' d-none' : ''; ?>" aria-live="polite">
                    <?php if ($passwordSuccess !== ''): ?>
                      <?php echo render_alert('success', $passwordSuccess); ?>
                    <?php elseif (!empty($passwordErrors)): ?>
                      <?php echo render_error_list($passwordErrors); ?>
                    <?php endif; ?>
                  </div>

                  <form id="changePasswordForm" method="POST" action="profile.php" novalidate>
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="form_type" value="password" />

                    <div class="row g-3">
                      <div class="col-12">
                        <label for="currentPassword" class="form-label">Current Password</label>
                        <div class="input-group">
                          <input
                            type="password"
                            class="form-control"
                            id="currentPassword"
                            name="current_password"
                            placeholder="Enter current password"
                            required
                          />
                          <button
                            type="button"
                            class="btn-toggle-pw"
                            data-toggle-password="#currentPassword"
                            aria-label="Show current password"
                            aria-pressed="false"
                          >
                            <i class="bi bi-eye"></i>
                          </button>
                        </div>
                      </div>

                      <div class="col-12 col-md-6">
                        <label for="newPassword" class="form-label">New Password</label>
                        <div class="input-group">
                          <input
                            type="password"
                            class="form-control"
                            id="newPassword"
                            name="new_password"
                            placeholder="Minimum 8 characters"
                            required
                          />
                          <button
                            type="button"
                            class="btn-toggle-pw"
                            data-toggle-password="#newPassword"
                            aria-label="Show new password"
                            aria-pressed="false"
                          >
                            <i class="bi bi-eye"></i>
                          </button>
                        </div>
                      </div>

                      <div class="col-12 col-md-6">
                        <label for="confirmPassword" class="form-label">Confirm New Password</label>
                        <div class="input-group">
                          <input
                            type="password"
                            class="form-control"
                            id="confirmPassword"
                            name="confirm_password"
                            placeholder="Re-enter new password"
                            required
                          />
                          <button
                            type="button"
                            class="btn-toggle-pw"
                            data-toggle-password="#confirmPassword"
                            aria-label="Show confirm password"
                            aria-pressed="false"
                          >
                            <i class="bi bi-eye"></i>
                          </button>
                        </div>
                      </div>
                    </div>

                    <div class="mt-4">
                      <button type="submit" class="btn btn-primary">
                        <i class="bi bi-shield-lock"></i>
                        <span>Update Password</span>
                      </button>
                    </div>
                  </form>
                </div>
              </section>
            </div>
          </div>
<?php include __DIR__ . '/footer.php'; ?>
