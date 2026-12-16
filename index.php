<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

$conn = get_db_connection();

// Fetch live blood stock for all 8 blood groups
$stockRows = [];
$stockResult = $conn->query('SELECT blood_group, units_available, updated_at FROM blood_stock ORDER BY id ASC');
while ($row = $stockResult->fetch_assoc()) {
    $stockRows[] = $row;
}

// Fetch latest pending blood requests
$recentRequests = [];
$reqStmt = $conn->prepare(
    "SELECT id, patient_name, blood_group, units_needed, hospital_name, city, contact_phone, urgency, created_at
     FROM blood_requests
     WHERE status = 'Pending'
     ORDER BY FIELD(urgency, 'Critical', 'Urgent', 'Normal'), created_at DESC
     LIMIT 6"
);
$reqStmt->execute();
$reqResult = $reqStmt->get_result();
while ($row = $reqResult->fetch_assoc()) {
    $recentRequests[] = $row;
}

// Quick stats
$stats = ['donors' => 0, 'available' => 0, 'units' => 0];
$donorCountRes = $conn->query('SELECT COUNT(*) AS total, SUM(is_available = 1) AS avail FROM donors');
if ($r = $donorCountRes->fetch_assoc()) {
    $stats['donors'] = (int)$r['total'];
    $stats['available'] = (int)$r['avail'];
}
foreach ($stockRows as $s) {
    $stats['units'] += (int)$s['units_available'];
}

$pageTitle = 'Bloodcare — Blood Search & Donation Portal';
$activePage = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container hero-grid">
    <div>
      <span class="hero-pill">Donate Blood &middot; Save Lives</span>
      <h1>Find Voluntary Blood Donors &amp; Live Blood Bank Stock in Seconds</h1>
      <p>
        Bloodcare connects patients, families, and hospitals with verified local donors. Search by blood group and city, check real-time blood bank units, or register to become a lifesaver.
      </p>
      <div class="hero-actions">
        <a href="register.php" class="btn btn-secondary">Become a Donor</a>
        <a href="request_blood.php" class="btn btn-outline-light">Request Blood Urgently</a>
      </div>
      <div style="display:flex;gap:24px;flex-wrap:wrap;margin-top:26px;font-size:0.92rem;opacity:0.92;">
        <div><strong style="font-size:1.35rem;display:block;"><?php echo $stats['available']; ?></strong>Available Donors</div>
        <div><strong style="font-size:1.35rem;display:block;"><?php echo $stats['units']; ?></strong>Blood Units in Stock</div>
        <div><strong style="font-size:1.35rem;display:block;"><?php echo count($recentRequests); ?></strong>Active Urgent Requests</div>
      </div>
    </div>

    <div class="hero-search-card">
      <h2>Quick Donor Search</h2>
      <p class="sub">Filter registered donors by blood group and city.</p>
      <form action="search.php" method="GET" style="display:grid;gap:14px;">
        <div class="form-group">
          <label for="heroBloodGroup">Blood Group</label>
          <select id="heroBloodGroup" name="blood_group" class="form-control">
            <option value="">All Blood Groups</option>
            <?php foreach (VALID_BLOOD_GROUPS as $bg): ?>
              <option value="<?php echo e($bg); ?>"><?php echo e($bg); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="heroCity">City</label>
          <input type="text" id="heroCity" name="city" class="form-control" placeholder="e.g. New Delhi, Mumbai, Pune">
        </div>

        <input type="hidden" name="available" value="1">
        <button type="submit" class="btn btn-primary" style="width:100%;">Search Available Donors</button>
      </form>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <h2>Live Blood Bank Inventory</h2>
        <p>Current available units across all 8 ABO/Rh blood groups.</p>
      </div>
      <a href="search.php" class="btn btn-secondary btn-sm">Find Matching Donors</a>
    </div>

    <div class="stock-grid">
      <?php foreach ($stockRows as $stock): ?>
        <?php $isLow = (int)$stock['units_available'] < 10; ?>
        <a href="search.php?blood_group=<?php echo urlencode($stock['blood_group']); ?>&amp;available=1" class="stock-card <?php echo $isLow ? 'stock-low' : ''; ?>" style="text-decoration:none;color:inherit;">
          <div class="stock-group"><?php echo e($stock['blood_group']); ?></div>
          <div class="stock-units"><?php echo (int)$stock['units_available']; ?></div>
          <div class="stock-label"><?php echo $isLow ? 'Low Stock &middot; Units' : 'Units Available'; ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <div>
        <h2>Blood Compatibility Guide</h2>
        <p>Select a blood group below to check compatible donors and recipients.</p>
      </div>
    </div>

    <div class="compat-box" id="compatChecker">
      <div>
        <strong>Selected Blood Group: <span id="compatSelectedGroup" style="color:var(--crimson);">O+</span></strong>
      </div>
      <div class="compat-buttons" role="group" aria-label="Select Blood Group">
        <?php foreach (VALID_BLOOD_GROUPS as $bg): ?>
          <button type="button" class="compat-btn" data-group="<?php echo e($bg); ?>"><?php echo e($bg); ?></button>
        <?php endforeach; ?>
      </div>
      <div class="compat-results">
        <div class="compat-panel">
          <h4>Can Receive Blood From</h4>
          <div class="group-pill-list" id="compatReceive"></div>
        </div>
        <div class="compat-panel">
          <h4>Can Donate Blood To</h4>
          <div class="group-pill-list" id="compatDonate"></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <h2>Active Blood Requests</h2>
        <p>Patients currently looking for urgent blood support.</p>
      </div>
      <a href="request_blood.php" class="btn btn-primary btn-sm">Post a Request</a>
    </div>

    <?php if (empty($recentRequests)): ?>
      <div class="empty-state">
        <h3>No Pending Requests</h3>
        <p>All current blood requests have been fulfilled.</p>
      </div>
    <?php else: ?>
      <div class="cards-grid">
        <?php foreach ($recentRequests as $req): ?>
          <article class="request-card">
            <div class="card-top">
              <div style="display:flex;gap:12px;align-items:center;">
                <span class="blood-badge"><?php echo e($req['blood_group']); ?></span>
                <div>
                  <h3 class="donor-name"><?php echo e($req['patient_name']); ?></h3>
                  <div class="donor-meta"><?php echo e($req['hospital_name']); ?></div>
                </div>
              </div>
              <span class="badge <?php echo e(urgency_badge_class($req['urgency'])); ?>"><?php echo e($req['urgency']); ?></span>
            </div>
            <div class="card-details">
              <div><strong>City:</strong> <?php echo e($req['city']); ?></div>
              <div><strong>Units Needed:</strong> <?php echo (int)$req['units_needed']; ?> unit(s)</div>
              <div><strong>Contact:</strong> <a href="tel:<?php echo e($req['contact_phone']); ?>"><?php echo e($req['contact_phone']); ?></a></div>
            </div>
            <div class="card-footer">
              <span class="donor-meta"><?php echo e(date('M d, Y', strtotime($req['created_at']))); ?></span>
              <a href="search.php?blood_group=<?php echo urlencode($req['blood_group']); ?>&amp;city=<?php echo urlencode($req['city']); ?>&amp;available=1" class="btn btn-sm btn-secondary">Find Donors</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
