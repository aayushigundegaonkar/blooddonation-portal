<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

if (is_donor_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$old = [
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'blood_group' => '',
    'age' => '',
    'gender' => 'Male',
    'city' => '',
    'state' => '',
    'last_donation_date' => '',
    'is_available' => '1',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    }

    foreach ($old as $key => $val) {
        $old[$key] = trim((string)($_POST[$key] ?? ''));
    }
    $old['is_available'] = isset($_POST['is_available']) ? '1' : '0';

    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if (strlen($old['full_name']) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[0-9+\-\s]{8,15}$/', $old['phone'])) {
        $errors[] = 'Please enter a valid 8–15 digit phone number.';
    }
    if (!in_array($old['blood_group'], VALID_BLOOD_GROUPS, true)) {
        $errors[] = 'Please select a valid blood group.';
    }
    $age = filter_var($old['age'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 18, 'max_range' => 65]]);
    if ($age === false) {
        $errors[] = 'Donor age must be between 18 and 65 years.';
    }
    if (!in_array($old['gender'], VALID_GENDERS, true)) {
        $errors[] = 'Please select a valid gender.';
    }
    if ($old['city'] === '' || $old['state'] === '') {
        $errors[] = 'City and State are required.';
    }
    $lastDonation = null;
    if ($old['last_donation_date'] !== '') {
        $dt = DateTime::createFromFormat('Y-m-d', $old['last_donation_date']);
        if (!$dt || $dt->format('Y-m-d') !== $old['last_donation_date'] || $dt > new DateTime('today')) {
            $errors[] = 'Last donation date must be a valid past or today date.';
        } else {
            $lastDonation = $old['last_donation_date'];
        }
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and confirmation do not match.';
    }

    if (empty($errors)) {
        $conn = get_db_connection();

        $checkStmt = $conn->prepare('SELECT id FROM donors WHERE email = ? LIMIT 1');
        $checkStmt->bind_param('s', $old['email']);
        $checkStmt->execute();
        if ($checkStmt->get_result()->fetch_assoc()) {
            $errors[] = 'An account with this email is already registered. Please log in.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $isAvailInt = (int)$old['is_available'];

            $insertStmt = $conn->prepare(
                'INSERT INTO donors (full_name, email, password_hash, phone, blood_group, age, gender, city, state, last_donation_date, is_available)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insertStmt->bind_param(
                'sssssissssi',
                $old['full_name'],
                $old['email'],
                $passwordHash,
                $old['phone'],
                $old['blood_group'],
                $age,
                $old['gender'],
                $old['city'],
                $old['state'],
                $lastDonation,
                $isAvailInt
            );
            $insertStmt->execute();

            session_regenerate_id(true);
            $_SESSION['donor_id'] = (int)$conn->insert_id;
            $_SESSION['donor_name'] = $old['full_name'];

            set_flash('success', 'Welcome to Bloodcare! Your donor profile is now live.');
            header('Location: dashboard.php');
            exit;
        }
    }
}

$pageTitle = 'Become a Donor — Bloodcare';
$activePage = 'register';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <h1>Donor Registration</h1>
    <p>Register as a voluntary blood donor and help save lives in your city.</p>
  </div>
</section>

<section class="section">
  <div class="container form-wrapper">
    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger" role="alert">
        <div>
          <strong>Please fix the following errors:</strong>
          <ul style="margin:6px 0 0 18px;padding:0;">
            <?php foreach ($errors as $err): ?>
              <li><?php echo e($err); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <div class="card">
      <form id="registerForm" method="POST" action="register.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

        <div class="form-grid">
          <div class="form-group">
            <label for="full_name">Full Name *</label>
            <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo e($old['full_name']); ?>" required>
            <span class="field-error"></span>
          </div>

          <div class="form-group">
            <label for="email">Email Address *</label>
            <input type="email" id="email" name="email" class="form-control" value="<?php echo e($old['email']); ?>" required>
            <span class="field-error"></span>
          </div>

          <div class="form-group">
            <label for="phone">Phone Number *</label>
            <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo e($old['phone']); ?>" placeholder="e.g. 9876543210" required>
            <span class="field-error"></span>
          </div>

          <div class="form-group">
            <label for="blood_group">Blood Group *</label>
            <select id="blood_group" name="blood_group" class="form-control" required>
              <option value="">-- Select Blood Group --</option>
              <?php foreach (VALID_BLOOD_GROUPS as $bg): ?>
                <option value="<?php echo e($bg); ?>" <?php echo $old['blood_group'] === $bg ? 'selected' : ''; ?>>
                  <?php echo e($bg); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <span class="field-error"></span>
          </div>

          <div class="form-group">
            <label for="age">Age (18–65) *</label>
            <input type="number" id="age" name="age" class="form-control" min="18" max="65" value="<?php echo e($old['age']); ?>" required>
            <span class="field-error"></span>
          </div>

          <div class="form-group">
            <label for="gender">Gender *</label>
            <select id="gender" name="gender" class="form-control" required>
              <?php foreach (VALID_GENDERS as $g): ?>
                <option value="<?php echo e($g); ?>" <?php echo $old['gender'] === $g ? 'selected' : ''; ?>>
                  <?php echo e($g); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <span class="field-error"></span>
          </div>

          <div class="form-group">
            <label for="city">City *</label>
            <input type="text" id="city" name="city" class="form-control" value="<?php echo e($old['city']); ?>" required>
            <span class="field-error"></span>
          </div>

          <div class="form-group">
            <label for="state">State *</label>
            <input type="text" id="state" name="state" class="form-control" value="<?php echo e($old['state']); ?>" required>
            <span class="field-error"></span>
          </div>

          <div class="form-group">
            <label for="last_donation_date">Last Donation Date (Optional)</label>
            <input type="date" id="last_donation_date" name="last_donation_date" class="form-control" max="<?php echo date('Y-m-d'); ?>" value="<?php echo e($old['last_donation_date']); ?>">
            <span class="form-hint">Leave blank if you are a first-time donor.</span>
          </div>

          <div class="form-group" style="justify-content:center;">
            <label style="display:flex;align-items:center;gap:10px;cursor:pointer;margin-top:20px;">
              <input type="checkbox" name="is_available" value="1" <?php echo $old['is_available'] === '1' ? 'checked' : ''; ?>>
              <span>I am currently available to donate blood</span>
            </label>
          </div>

          <div class="form-group">
            <label for="password">Password (min 6 chars) *</label>
            <input type="password" id="password" name="password" class="form-control" required>
            <span class="field-error"></span>
          </div>

          <div class="form-group">
            <label for="confirm_password">Confirm Password *</label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
            <span class="field-error"></span>
          </div>

          <div class="form-group full" style="margin-top:6px;">
            <button type="submit" class="btn btn-primary">Register as Donor</button>
            <p class="form-hint" style="margin:8px 0 0;">
              Already registered? <a href="login.php">Log in to your donor dashboard</a>.
            </p>
          </div>
        </div>
      </form>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
