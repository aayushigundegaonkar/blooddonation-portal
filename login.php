<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

if (is_donor_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Please enter a valid email and password.';
        } else {
            $conn = get_db_connection();
            $stmt = $conn->prepare('SELECT id, full_name, password_hash FROM donors WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $donor = $stmt->get_result()->fetch_assoc();

            if ($donor && $donor['password_hash'] !== '' && password_verify($password, $donor['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['donor_id'] = (int)$donor['id'];
                $_SESSION['donor_name'] = $donor['full_name'];
                set_flash('success', 'Welcome back, ' . $donor['full_name'] . '!');
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        }
    }
}

$pageTitle = 'Donor Login — Bloodcare';
$activePage = 'login';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <h1>Donor Login</h1>
    <p>Sign in to manage your availability, last donation date, and matching requests.</p>
  </div>
</section>

<section class="section">
  <div class="container auth-wrapper">
    <?php if ($error !== ''): ?>
      <div class="alert alert-danger" role="alert"><?php echo e($error); ?></div>
    <?php endif; ?>

    <div class="card">
      <form method="POST" action="login.php" style="display:grid;gap:16px;">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

        <div class="form-group">
          <label for="loginEmail">Email Address</label>
          <input type="email" id="loginEmail" name="email" class="form-control" value="<?php echo e($email); ?>" required>
        </div>

        <div class="form-group">
          <label for="loginPassword">Password</label>
          <input type="password" id="loginPassword" name="password" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;">Log In</button>
      </form>

      <p class="form-hint" style="margin:16px 0 0;text-align:center;">
        New to Bloodcare? <a href="register.php">Create a donor account</a>
      </p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
