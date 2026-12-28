
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// Already logged-in admin
if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf()) {
        $error = 'Invalid request. Please refresh and try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Please enter username and password.';
        } else {
            $stmt = $conn->prepare(
                "SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1"
            );

            if ($stmt) {
                $stmt->bind_param("s", $username);
                $stmt->execute();

                $result = $stmt->get_result();
                $admin = $result->fetch_assoc();

                if ($admin && password_verify($password, $admin['password_hash'])) {

                    session_regenerate_id(true);

                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];

                    header('Location: dashboard.php');
                    exit;

                } else {
                    $error = 'Invalid username or password.';
                }

                $stmt->close();
            } else {
                $error = 'Unable to process login. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | ROJA Clinic</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f7f1fa;
            font-family: Arial, sans-serif;
        }

        .login-card {
            width: 90%;
            max-width: 400px;
            padding: 35px;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.08);
        }

        h2 {
            color: #493b59;
            text-align: center;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin: 15px 0 7px;
            color: #493b59;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #d8cde3;
            border-radius: 8px;
            font-size: 15px;
        }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 22px;
            border: none;
            border-radius: 8px;
            background: #8c70a8;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #72568f;
        }

        .error {
            padding: 11px;
            margin-bottom: 15px;
            border-radius: 7px;
            background: #ffe8e8;
            color: #a52b2b;
        }

        .info {
            padding: 11px;
            margin-bottom: 15px;
            border-radius: 7px;
            background: #eee8ff;
            color: #59428a;
        }
    </style>
</head>
<body>

<div class="login-card">

    <h2>ROJA Clinic</h2>
    <p class="subtitle">Admin Login Portal</p>

    <?php if ($flash): ?>
        <div class="info">
            <?php echo e($flash['message']); ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?php echo e($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php">

        <?php echo csrf_field(); ?>

        <label for="username">Username</label>
        <input
            type="text"
            id="username"
            name="username"
            autocomplete="username"
            required
        >

        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            name="password"
            autocomplete="current-password"
            required
        >

        <button type="submit">Login</button>

    </form>

</div>

</body>
</html>
