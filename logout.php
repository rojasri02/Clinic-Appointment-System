<?php
require_once __DIR__ . '/config.php';

// Sign out the admin while keeping session-stored clinic records intact for testing
unset($_SESSION['admin_logged_in']);
session_regenerate_id(true);
set_flash('info', 'You have been signed out. Sign in again to continue managing clinic records.');

header('Location: index.php');
exit;
