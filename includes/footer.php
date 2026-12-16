  </main>

  <footer class="site-footer">
    <div class="container footer-grid">
      <div class="footer-col">
        <div class="brand footer-brand">
          <span class="brand-text">Blood<strong>care</strong></span>
        </div>
        <p class="footer-desc">
          Connecting voluntary blood donors with patients and hospitals in real time. Every single donation can save up to three lives.
        </p>
      </div>

      <div class="footer-col">
        <h4>Quick Links</h4>
        <ul class="footer-links">
          <li><a href="index.php">Home &amp; Blood Stock</a></li>
          <li><a href="search.php">Search Blood Donors</a></li>
          <li><a href="request_blood.php">Post Blood Request</a></li>
          <li><a href="register.php">Donor Registration</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Donor Eligibility</h4>
        <ul class="footer-notes">
          <li>Age between 18 and 65 years</li>
          <li>Minimum weight: 50 kg</li>
          <li>At least 56 days since last donation</li>
          <li>Healthy and free from infections</li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Emergency Helpline</h4>
        <p class="footer-desc">
          For life-threatening emergencies, always contact your nearest hospital blood bank or emergency services immediately.
        </p>
        <a href="request_blood.php" class="btn btn-sm btn-primary">Post Urgent Request</a>
      </div>
    </div>
    
  </footer>

  <!-- Contact Donor Modal -->
  <div class="modal-backdrop" id="contactModal" hidden aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="contactModalTitle">
    <div class="modal-card">
      <div class="modal-header">
        <h3 id="contactModalTitle">Donor Contact Details</h3>
        <button type="button" class="modal-close" id="closeContactModal" aria-label="Close modal">&times;</button>
      </div>
      <div class="modal-body" id="contactModalBody"></div>
    </div>
  </div>

  <script src="assets/js/main.js"></script>
</body>
</html>
