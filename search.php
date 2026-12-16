<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

$bloodGroup = trim($_GET['blood_group'] ?? '');
$city = trim($_GET['city'] ?? '');
$available = $_GET['available'] ?? '1';

$conn = get_db_connection();

$sql = 'SELECT id, full_name, email, phone, blood_group, age, gender, city, state, last_donation_date, is_available
        FROM donors
        WHERE 1=1';
$types = '';
$params = [];

if ($bloodGroup !== '' && in_array($bloodGroup, VALID_BLOOD_GROUPS, true)) {
    $sql .= ' AND blood_group = ?';
    $types .= 's';
    $params[] = $bloodGroup;
}

if ($city !== '') {
    $sql .= ' AND city LIKE ?';
    $types .= 's';
    $params[] = '%' . $city . '%';
}

if ($available === '1' || $available === '0') {
    $sql .= ' AND is_available = ?';
    $types .= 'i';
    $params[] = (int)$available;
}

$sql .= ' ORDER BY is_available DESC, created_at DESC LIMIT 60';

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$donors = [];
while ($row = $result->fetch_assoc()) {
    $donors[] = $row;
}

$pageTitle = 'Search Blood Donors — Bloodcare';
$activePage = 'search';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <h1>Search Voluntary Blood Donors</h1>
    <p>Filter donors in real time by blood group, city, and current availability.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <form id="donorSearchForm" class="filter-bar" method="GET" action="search.php">
      <div class="form-group">
        <label for="searchBloodGroup">Blood Group</label>
        <select id="searchBloodGroup" name="blood_group" class="form-control">
          <option value="">All Blood Groups</option>
          <?php foreach (VALID_BLOOD_GROUPS as $bg): ?>
            <option value="<?php echo e($bg); ?>" <?php echo $bloodGroup === $bg ? 'selected' : ''; ?>>
              <?php echo e($bg); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="searchCity">City</label>
        <input type="text" id="searchCity" name="city" class="form-control" value="<?php echo e($city); ?>" placeholder="Type a city name...">
      </div>

      <div class="form-group">
        <label for="searchAvailable">Availability</label>
        <select id="searchAvailable" name="available" class="form-control">
          <option value="1" <?php echo $available === '1' ? 'selected' : ''; ?>>Available Only</option>
          <option value="all" <?php echo $available === 'all' ? 'selected' : ''; ?>>All Donors</option>
          <option value="0" <?php echo $available === '0' ? 'selected' : ''; ?>>Unavailable Only</option>
        </select>
      </div>

      <div style="display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary">Search</button>
        <a href="search.php?available=all" class="btn btn-secondary">Reset</a>
      </div>
    </form>

    <div class="section-head" style="margin-bottom:16px;">
      <p id="donorResultCount"><strong><?php echo count($donors); ?></strong> <?php echo count($donors) === 1 ? 'donor found' : 'donors found'; ?></p>
      <a href="request_blood.php" class="btn btn-sm btn-secondary">Need Multiple Units? Post Request</a>
    </div>

    <div class="cards-grid" id="donorResultsGrid">
      <?php if (empty($donors)): ?>
        <div class="empty-state" style="grid-column:1 / -1;">
          <h3>No Matching Donors Found</h3>
          <p>Try clearing the city filter, changing availability to "All Donors", or <a href="request_blood.php">posting a blood request</a>.</p>
        </div>
      <?php else: ?>
        <?php foreach ($donors as $d): ?>
          <?php
            $elig = get_donation_eligibility($d['last_donation_date']);
            $isAvail = (int)$d['is_available'] === 1;
          ?>
          <article class="donor-card">
            <div class="card-top">
              <div style="display:flex;gap:12px;align-items:center;">
                <span class="blood-badge"><?php echo e($d['blood_group']); ?></span>
                <div>
                  <h3 class="donor-name"><?php echo e($d['full_name']); ?></h3>
                  <div class="donor-meta"><?php echo e($d['city']); ?>, <?php echo e($d['state']); ?></div>
                </div>
              </div>
              <?php if ($isAvail): ?>
                <span class="badge badge-success">Available</span>
              <?php else: ?>
                <span class="badge badge-muted">Unavailable</span>
              <?php endif; ?>
            </div>

            <div class="card-details">
              <div><strong>Age / Gender:</strong> <?php echo (int)$d['age']; ?> yrs &middot; <?php echo e($d['gender']); ?></div>
              <div><strong>Last Donated:</strong> <?php echo $d['last_donation_date'] ? e($d['last_donation_date']) : 'No record'; ?></div>
            </div>

            <div class="card-footer">
              <span class="donor-meta">
                <?php echo $elig['eligible'] ? 'Eligible now' : 'Cooldown (' . (int)$elig['days_remaining'] . 'd left)'; ?>
              </span>
              <button
                type="button"
                class="btn btn-sm btn-primary js-contact-donor"
                data-name="<?php echo e($d['full_name']); ?>"
                data-group="<?php echo e($d['blood_group']); ?>"
                data-city="<?php echo e($d['city']); ?>"
                data-state="<?php echo e($d['state']); ?>"
                data-phone="<?php echo e($d['phone']); ?>"
                data-email="<?php echo e($d['email']); ?>"
                data-available="<?php echo $isAvail ? '1' : '0'; ?>"
              >
                Contact Donor
              </button>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
