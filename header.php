<?php
/**
 * Reusable HTML Header Include
 * Expected optional variables:
 *   $pageTitle       - Page <title> text
 *   $pageDescription - Meta description text
 *   $includeMetaOg   - Set true on login page for OpenGraph meta tags
 */
$pageTitle = $pageTitle ?? 'ROJA – Clinic Appointment System';
$pageDescription = $pageDescription ?? 'PHP-powered clinic appointment, patient, and doctor management dashboard.';
$includeMetaOg = $includeMetaOg ?? false;
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo e($pageTitle); ?></title>
    <meta name="description" content="<?php echo e($pageDescription); ?>" />
<?php if ($includeMetaOg): ?>
    <meta property="og:title" content="ROJA – Clinic Appointment System" />
    <meta property="og:description" content="<?php echo e($pageDescription); ?>" />
    <meta property="og:type" content="website" />
    <meta name="twitter:card" content="summary_large_image" />
<?php endif; ?>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
      rel="stylesheet"
    />

    <!-- Bootstrap 5 & Bootstrap Icons CDN -->
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
      rel="stylesheet"
    />

    <!-- Shared Clinic Stylesheet -->
    <link rel="stylesheet" href="css/style.css" />
  </head>
  <body>
