<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

$conn = get_db_connection();
$errors = [];
$old = [
    'patient_name' => '',
    'blood_group' => '',
    'units_needed' => '1',
    'hospital_name' => '',
    'city' => '',
    'contact_phone' => '',
    'urgency' => 'Urgent',
    'requester_email' => '',
    'notes' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    }

    foreach ($old as $key => $val) {
        $old[$key] = trim((string)($_POST[$key] ?? ''));
    }

    if ($old['patient_name'] === '') {
        $errors[] = 'Patient name is required.';
    }
    if (!in_array($old['blood_group'], VALID_BLOOD_GROUPS, true)) {
        $errors[] = 'Please select a valid blood group.';
    }
    $units = filter_var($old['units_needed'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
    if ($units === false) {
        $errors[] = 'Units needed must be between 1 and 20.';
    }
    if ($old['hospital_name'] === '' || $old['city'] === '') {
        $errors[] = 'Hospital name and city are required.';
    }
    if (!preg_match('/^[0-9+\-\s]{8,15}$/', $old['contact_phone'])) {
        $errors[] = 'Please enter a valid 8–15 digit contact phone number.';
    }
    if (!in_array($old['urgency'], VALID_URGENCIES, true)) {
        $errors[] = 'Please select a valid urgency level.';
    }
    if ($old['requester_email'] !== '' && !filter_var($old['requester_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Requester email must be a valid email address.';
    }

    if (empty($errors)) {
        $emailVal = $old['requester_email'] !== '' ? $old['requester_email'] : null;
        $notesVal = $old['notes'] !== '' ? $old['notes'] : null;

        $stmt = $conn->prepare(
            'INSERT INTO blood_requests (patient_name, blood_group, units_needed, hospital_name, city, contact_phone, urgency, requester_email, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'ssissssss',
            $old['patient_name'],
            $old['blood_group'],
            $units,
            $old['hospital_name'],
            $old['city'],
            $old['contact_phone'],
            $old['urgency'],
            $emailVal,
            $notesVal
        );
        $stmt->execute();

        set_flash('success', 'Your blood request has been posted. Matching donors can now view it.');
        header('Location: request_blood.php');
        exit;
    }
}

$filterGroup = trim($_GET['blood_group'] ?? '');
$filterStatus = trim($_GET['status'] ?? 'Pending');

$sql = 'SELECT * FROM blood_requests WHERE 1=1';
$types = '';
$params = [];

if ($filterGroup !== '' && in_array($filterGroup, VALID_BLOOD_GROUPS, true)) {
    $sql .= ' AND blood_group = ?';
    $types .= 's';
    $params[] = $filterGroup;
}
if ($filterStatus !== 'All' && in_array($filterStatus, VALID_REQUEST_STATUSES, true)) {
    $sql .= ' AND status = ?';
    $types .= 's';
    $params[] = $filterStatus;
}
$sql .= " ORDER BY FIELD(status, 'Pending', 'Fulfilled', 'Cancelled'), FIELD(urgency, 'Critical', 'Urgent', 'Normal'), created_at DESC LIMIT 30";

$listStmt = $conn->prepare($sql);
if ($types !== '') {
    $listStmt->bind_param($types, ...$params);
}
$listStmt->execute();
$requests = $listStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Request Blood — Bloodcare';
$activePage = 'request';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <h1>Request Blood</h1>
    <p>Submit an urgent blood requirement or browse active patient requests.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger" role="alert">
        <div>
          <strong>Unable to submit request:</strong>
          <ul style="margin:6px 0 0 18px;padding:0;">
            <?php foreach ($errors as $err): ?>
              <li><?php echo e($err); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <div class="card" style="margin-bottom:36px;">
      <h2 style="margin-top:0;">Post a New Blood Request</h2>
      <form id="bloodRequestForm" method="POST" action="request_blood.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

        <div class="form-grid">
          <div class="form-group">
            <label for="patient_name">Patient Name *</label>
            <input type="text" id="patient_name" name="patient_name" class="form-control" value="<?php echo e($old['patient_name']); ?>" required>
            <span class="field-error"></span>
          </div>

          <div class="form-group">
            <label for="req_blood_group">Required Blood Group *</label>
            <select id="req_blood_group" name="blood_group" class="form-control" required>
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
            <label for="units_needed">Units Needed *</label>
            <input type="number" id="units_needed" name="units_needed" class="form-control" min="1" max="20" value="<?php echo e($old['units_needed']); ?>" required>
            <span class="field-error"></span>
          </div>

          <div class="form-group">
            <label for="urgency">Urgency Level *</label>
            <select id="urgency" name="urgency" class="form-control" required>
              <?php foreach (VALID_URGENCIES as $u): ?>
                <option value="<?php echo e($u); ?>" <?php echo $old['urgency'] === $u ? 'selected' : ''; ?>>
                  <?php echo e($u); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="hospital_name">Hospital Name *</label>
            <input type="text" id="hospital_name" name="hospital_name" class="form-control" value="<?php echo e($old['hospital_name']); ?>" required>
            <span class="field-error"></span>
          </div>

          <div class="form-group">
            <label for="req_city">City *</label>
            <input type="text" id="req_city" name="city" class="form-control" value="<?php echo e($old['city']); ?>" required>
            <span class="field-error"></span>
          </div>

          <div class="form-group">
            <label for="contact_phone">Contact Phone *</label>
            <input type="tel" id="contact_phone" name="contact_phone" class="form-control" value="<?php echo e($old['contact_phone']); ?>" required>
            <span class="field-error"></span>
          </div>

          <div class="form-group">
            <label for="requester_email">Requester Email (Optional)</label>
            <input type="email" id="requester_email" name="requester_email" class="form-control" value="<?php echo e($old['requester_email']); ?>">
          </div>

          <div class="form-group full">
            <label for="notes">Additional Notes (Optional)</label>
            <textarea id="notes" name="notes" rows="2" class="form-control" placeholder="Ward number, timing, or special instructions..."><?php echo e($old['notes']); ?></textarea>
          </div>

          <div class="form-group full">
            <button type="submit" class="btn btn-primary">Submit Blood Request</button>
          </div>
        </div>
      </form>
    </div>

    <div class="section-head">
      <div>
        <h2>Blood Request Board</h2>
        <p>Filter requests by blood group or status.</p>
      </div>
      <form method="GET" action="request_blood.php" style="display:flex;gap:10px;flex-wrap:wrap;">
        <select name="blood_group" class="form-control" style="width:auto;">
          <option value="">All Groups</option>
          <?php foreach (VALID_BLOOD_GROUPS as $bg): ?>
            <option value="<?php echo e($bg); ?>" <?php echo $filterGroup === $bg ? 'selected' : ''; ?>><?php echo e($bg); ?></option>
          <?php endforeach; ?>
        </select>
        <select name="status" class="form-control" style="width:auto;">
          <option value="Pending" <?php echo $filterStatus === 'Pending' ? 'selected' : ''; ?>>Pending</option>
          <option value="Fulfilled" <?php echo $filterStatus === 'Fulfilled' ? 'selected' : ''; ?>>Fulfilled</option>
          <option value="All" <?php echo $filterStatus === 'All' ? 'selected' : ''; ?>>All Statuses</option>
        </select>
        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
      </form>
    </div>

    <?php if (empty($requests)): ?>
      <div class="empty-state">
        <h3>No Requests Found</h3>
        <p>No blood requests match your current filter.</p>
      </div>
    <?php else: ?>
      <div class="cards-grid">
        <?php foreach ($requests as $req): ?>
          <article class="request-card">
            <div class="card-top">
              <div style="display:flex;gap:12px;align-items:center;">
                <span class="blood-badge"><?php echo e($req['blood_group']); ?></span>
                <div>
                  <h3 class="donor-name"><?php echo e($req['patient_name']); ?></h3>
                  <div class="donor-meta"><?php echo e($req['hospital_name']); ?>, <?php echo e($req['city']); ?></div>
                </div>
              </div>
              <div style="display:flex;flex-direction:column;gap:4px;align-items:flex-end;">
                <span class="badge <?php echo e(urgency_badge_class($req['urgency'])); ?>"><?php echo e($req['urgency']); ?></span>
                <span class="badge <?php echo e(status_badge_class($req['status'])); ?>"><?php echo e($req['status']); ?></span>
              </div>
            </div>
            <div class="card-details">
              <div><strong>Units Needed:</strong> <?php echo (int)$req['units_needed']; ?> unit(s)</div>
              <div><strong>Contact:</strong> <a href="tel:<?php echo e($req['contact_phone']); ?>"><?php echo e($req['contact_phone']); ?></a></div>
              <?php if (!empty($req['notes'])): ?>
                <div><strong>Notes:</strong> <?php echo e($req['notes']); ?></div>
              <?php endif; ?>
            </div>
            <div class="card-footer">
              <span class="donor-meta"><?php echo e(date('M d, Y', strtotime($req['created_at']))); ?></span>
              <a href="search.php?blood_group=<?php echo urlencode($req['blood_group']); ?>&amp;city=<?php echo urlencode($req['city']); ?>&amp;available=1" class="btn btn-sm btn-primary">Find Matching Donors</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
