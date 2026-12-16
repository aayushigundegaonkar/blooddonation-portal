<?php
/**
 * Shared Page Header & Responsive Navigation Bar
 * Expects $pageTitle (string) and optional $activePage (string) before inclusion.
 */
require_once __DIR__ . '/../config/auth.php';

$pageTitle = $pageTitle ?? 'Bloodcare — Blood Search & Donation Portal';
$activePage = $activePage ?? '';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Blood Search and Donation Portal — Find verified blood donors, check live blood bank stock, and post emergency blood requests.">
  <title><?php echo e($pageTitle); ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="site-header">
    <div class="container nav-wrapper">
      <a href="index.php" class="brand" aria-label="Bloodcare Home">
        <span class="brand-text">Blood<strong>care</strong></span>
      </a>

      <button class="nav-toggle" id="navToggle" type="button" aria-label="Toggle navigation menu" aria-expanded="false">
        <span></span>
        <span></span>
        <span></span>
      </button>

      <nav class="main-nav" id="mainNav" aria-label="Primary Navigation">
        <a href="index.php" class="nav-link <?php echo $activePage === 'home' ? 'active' : ''; ?>">Home</a>
        <a href="search.php" class="nav-link <?php echo $activePage === 'search' ? 'active' : ''; ?>">Find Donors</a>
        <a href="request_blood.php" class="nav-link <?php echo $activePage === 'request' ? 'active' : ''; ?>">Request Blood</a>
        <?php if (is_donor_logged_in()): ?>
          <a href="dashboard.php" class="nav-link <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
          <a href="logout.php" class="nav-link nav-cta-outline">Logout</a>
        <?php else: ?>
          <a href="register.php" class="nav-link <?php echo $activePage === 'register' ? 'active' : ''; ?>">Become a Donor</a>
          <a href="login.php" class="nav-link nav-cta <?php echo $activePage === 'login' ? 'active' : ''; ?>">Donor Login</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main class="main-content">
    <?php if ($flash): ?>
      <div class="container">
        <div class="alert alert-<?php echo e($flash['type']); ?>" role="alert" data-auto-dismiss="6000">
          <span><?php echo e($flash['message']); ?></span>
          <button type="button" class="alert-close" aria-label="Close alert">&times;</button>
        </div>
      </div>
    <?php endif; ?>
