<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

require_donor_login();

$conn = get_db_connection();
$donorId = (int)$_SESSION['donor_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $phone = trim((string)($_POST['phone'] ?? ''));
        $city = trim((string)($_POST['city'] ?? ''));
        $state = trim((string)($_POST['state'] ?? ''));
        $lastDateInput = trim((string)($_POST['last_donation_date'] ?? ''));
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        if (!preg_match('/^[0-9+\-\s]{8,15}$/', $phone)) {
            $errors[] = 'Please enter a valid 8–15 digit phone number.';
        }
        if ($city === '' || $state === '') {
            $errors[] = 'City and State are required.';
        }

        $lastDate = null;
        if ($lastDateInput !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $lastDateInput);
            if (!$dt || $dt->format('Y-m-d') !== $lastDateInput || $dt > new DateTime('today')) {
                $errors[] = 'Last donation date must be a valid past or today date.';
            } else {
                $lastDate = $lastDateInput;
            }
        }

        if (empty($errors)) {
            $upd = $conn->prepare(
                'UPDATE donors SET phone = ?, city = ?, state = ?, last_donation_date = ?, is_available = ? WHERE id = ?'
            );
            $upd->bind_param('ssssii', $phone, $city, $state, $lastDate, $isAvailable, $donorId);
            $upd->execute();
            set_flash('success', 'Your donor profile has been updated.');
            header('Location: dashboard.php');
            exit;
        }
    }
}

$stmt = $conn->prepare('SELECT * FROM donors WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $donorId);
$stmt->execute();
$donor = $stmt->get_result()->fetch_assoc();

if (!$donor) {
    unset($_SESSION['donor_id'], $_SESSION['donor_name']);
    set_flash('warning', 'Donor account not found.');
    header('Location: login.php');
    exit;
}

$eligibility = get_donation_eligibility($donor['last_donation_date']);

// Fetch pending blood requests matching this donor's blood group
$reqStmt = $conn->prepare(
    "SELECT id, patient_name, blood_group, units_needed, hospital_name, city, contact_phone, urgency, created_at
     FROM blood_requests
     WHERE status = 'Pending' AND blood_group = ?
     ORDER BY FIELD(urgency, 'Critical', 'Urgent', 'Normal'), created_at DESC
     LIMIT 8"
);
$reqStmt->bind_param('s', $donor['blood_group']);
$reqStmt->execute();
$matchingRequests = $reqStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Donor Dashboard — Bloodcare';
$activePage = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
      <h1>Welcome, <?php echo e($donor['full_name']); ?></h1>
      <p>Manage your availability and view blood requests matching your blood group.</p>
    </div>
    <span class="blood-badge" style="min-width:60px;height:60px;font-size:1.3rem;"><?php echo e($donor['blood_group']); ?></span>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">Blood Group</div>
        <div class="stat-value" style="color:var(--crimson);"><?php echo e($donor['blood_group']); ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Availability Status</div>
        <div class="stat-value">
          <?php echo (int)$donor['is_available'] === 1 ? 'Available' : 'Unavailable'; ?>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-label">56-Day Eligibility</div>
        <div class="stat-value" style="font-size:1.25rem;">
          <?php if ($eligibility['eligible']): ?>
            <span style="color:var(--success);">Eligible to Donate</span>
          <?php else: ?>
            <span style="color:var(--warning);"><?php echo (int)$eligibility['days_remaining']; ?> days left</span>
          <?php endif; ?>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Matching Pending Requests</div>
        <div class="stat-value"><?php echo count($matchingRequests); ?></div>
      </div>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger" role="alert">
        <ul style="margin:0 0 0 18px;padding:0;">
          <?php foreach ($errors as $err): ?>
            <li><?php echo e($err); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="two-col">
      <div class="card">
        <h2 style="margin-top:0;">Update Donor Profile</h2>
        <form method="POST" action="dashboard.php" style="display:grid;gap:14px;">
          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

          <div class="form-group">
            <label for="dashPhone">Phone Number</label>
            <input type="tel" id="dashPhone" name="phone" class="form-control" value="<?php echo e($donor['phone']); ?>" required>
          </div>

          <div class="form-group">
            <label for="dashCity">City</label>
            <input type="text" id="dashCity" name="city" class="form-control" value="<?php echo e($donor['city']); ?>" required>
          </div>

          <div class="form-group">
            <label for="dashState">State</label>
            <input type="text" id="dashState" name="state" class="form-control" value="<?php echo e($donor['state']); ?>" required>
          </div>

          <div class="form-group">
            <label for="dashLastDonation">Last Donation Date</label>
            <input type="date" id="dashLastDonation" name="last_donation_date" class="form-control" max="<?php echo date('Y-m-d'); ?>" value="<?php echo e($donor['last_donation_date']); ?>">
            <?php if (!$eligibility['eligible'] && $eligibility['next_date']): ?>
              <span class="form-hint">Next eligible date: <?php echo e($eligibility['next_date']); ?></span>
            <?php endif; ?>
          </div>

          <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
            <input type="checkbox" name="is_available" value="1" <?php echo (int)$donor['is_available'] === 1 ? 'checked' : ''; ?>>
            <span>Show my profile as Available in Donor Search</span>
          </label>

          <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
      </div>

      <div class="card">
        <h2 style="margin-top:0;">Requests Matching <?php echo e($donor['blood_group']); ?></h2>
        <?php if (empty($matchingRequests)): ?>
          <p style="color:var(--muted);">No pending requests for <?php echo e($donor['blood_group']); ?> right now.</p>
          <a href="request_blood.php" class="btn btn-secondary btn-sm">View All Blood Requests</a>
        <?php else: ?>
          <div style="display:grid;gap:12px;">
            <?php foreach ($matchingRequests as $req): ?>
              <div style="padding:14px;border:1px solid var(--border);border-radius:8px;background:var(--bg);">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;">
                  <strong><?php echo e($req['patient_name']); ?></strong>
                  <span class="badge <?php echo e(urgency_badge_class($req['urgency'])); ?>"><?php echo e($req['urgency']); ?></span>
                </div>
                <div style="font-size:0.9rem;color:var(--muted);">
                  <?php echo e($req['hospital_name']); ?>, <?php echo e($req['city']); ?> &middot; <?php echo (int)$req['units_needed']; ?> unit(s)
                </div>
                <div style="margin-top:6px;font-size:0.9rem;">
                  Contact: <a href="tel:<?php echo e($req['contact_phone']); ?>"><?php echo e($req['contact_phone']); ?></a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
