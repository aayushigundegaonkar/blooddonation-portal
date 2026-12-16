/**
 * Bloodcare — Client-Side JavaScript
 * Handles navigation, interactive blood compatibility, AJAX donor search,
 * contact modal, and form validation.
 */

(function () {
  'use strict';

  // 1. Mobile Navigation Toggle
  const navToggle = document.getElementById('navToggle');
  const mainNav = document.getElementById('mainNav');
  if (navToggle && mainNav) {
    navToggle.addEventListener('click', function () {
      const isOpen = mainNav.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', String(isOpen));
    });
  }

  // 2. Dismissible Flash Alerts
  document.querySelectorAll('.alert').forEach(function (alertEl) {
    const closeBtn = alertEl.querySelector('.alert-close');
    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        alertEl.remove();
      });
    }
    const timeout = parseInt(alertEl.getAttribute('data-auto-dismiss') || '0', 10);
    if (timeout > 0) {
      setTimeout(function () {
        if (alertEl.parentNode) {
          alertEl.remove();
        }
      }, timeout);
    }
  });

  // 3. Interactive Blood Compatibility Checker (Home Page)
  const COMPATIBILITY = {
    'O-': {
      receiveFrom: ['O-'],
      donateTo: ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+']
    },
    'O+': {
      receiveFrom: ['O-', 'O+'],
      donateTo: ['O+', 'A+', 'B+', 'AB+']
    },
    'A-': {
      receiveFrom: ['O-', 'A-'],
      donateTo: ['A-', 'A+', 'AB-', 'AB+']
    },
    'A+': {
      receiveFrom: ['O-', 'O+', 'A-', 'A+'],
      donateTo: ['A+', 'AB+']
    },
    'B-': {
      receiveFrom: ['O-', 'B-'],
      donateTo: ['B-', 'B+', 'AB-', 'AB+']
    },
    'B+': {
      receiveFrom: ['O-', 'O+', 'B-', 'B+'],
      donateTo: ['B+', 'AB+']
    },
    'AB-': {
      receiveFrom: ['O-', 'A-', 'B-', 'AB-'],
      donateTo: ['AB-', 'AB+']
    },
    'AB+': {
      receiveFrom: ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'],
      donateTo: ['AB+']
    }
  };

  const compatContainer = document.getElementById('compatChecker');
  if (compatContainer) {
    const buttons = compatContainer.querySelectorAll('.compat-btn');
    const receiveList = document.getElementById('compatReceive');
    const donateList = document.getElementById('compatDonate');
    const selectedLabel = document.getElementById('compatSelectedGroup');

    function renderCompatibility(group) {
      const rule = COMPATIBILITY[group];
      if (!rule || !receiveList || !donateList) return;

      if (selectedLabel) {
        selectedLabel.textContent = group;
      }

      receiveList.innerHTML = rule.receiveFrom
        .map(function (g) {
          return '<span class="group-pill">' + escapeHtml(g) + '</span>';
        })
        .join('');

      donateList.innerHTML = rule.donateTo
        .map(function (g) {
          return '<span class="group-pill">' + escapeHtml(g) + '</span>';
        })
        .join('');

      buttons.forEach(function (btn) {
        btn.classList.toggle('active', btn.getAttribute('data-group') === group);
      });
    }

    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        renderCompatibility(btn.getAttribute('data-group'));
      });
    });

    renderCompatibility('O+');
  }

  // 4. Donor Contact Modal (Delegated click for dynamic + static cards)
  const contactModal = document.getElementById('contactModal');
  const contactModalBody = document.getElementById('contactModalBody');
  const closeContactModal = document.getElementById('closeContactModal');

  function openContactModal(donor) {
    if (!contactModal || !contactModalBody) return;
    contactModalBody.innerHTML =
      '<div style="display:grid;gap:12px;">' +
      '<div style="display:flex;align-items:center;gap:12px;">' +
      '<span class="blood-badge">' + escapeHtml(donor.bloodGroup) + '</span>' +
      '<div><strong style="font-size:1.1rem;">' + escapeHtml(donor.name) + '</strong>' +
      '<div class="donor-meta">' + escapeHtml(donor.city) + (donor.state ? ', ' + escapeHtml(donor.state) : '') + '</div></div>' +
      '</div>' +
      '<div style="background:var(--bg);padding:14px;border-radius:8px;border:1px solid var(--border);display:grid;gap:8px;">' +
      '<div><strong>Phone:</strong> <a href="tel:' + encodeURIComponent(donor.phone) + '">' + escapeHtml(donor.phone) + '</a></div>' +
      '<div><strong>Email:</strong> <a href="mailto:' + encodeURIComponent(donor.email) + '">' + escapeHtml(donor.email) + '</a></div>' +
      '<div><strong>Status:</strong> ' + (donor.available ? 'Available to Donate' : 'Currently Unavailable') + '</div>' +
      '</div>' +
      '<p class="form-hint" style="margin:0;">Please confirm blood group compatibility and hospital details respectfully when contacting the donor.</p>' +
      '</div>';

    contactModal.hidden = false;
    contactModal.setAttribute('aria-hidden', 'false');
  }

  function hideContactModal() {
    if (!contactModal) return;
    contactModal.hidden = true;
    contactModal.setAttribute('aria-hidden', 'true');
  }

  if (closeContactModal) {
    closeContactModal.addEventListener('click', hideContactModal);
  }
  if (contactModal) {
    contactModal.addEventListener('click', function (e) {
      if (e.target === contactModal) {
        hideContactModal();
      }
    });
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && contactModal && !contactModal.hidden) {
      hideContactModal();
    }
  });

  document.addEventListener('click', function (e) {
    const btn = e.target.closest('.js-contact-donor');
    if (!btn) return;
    openContactModal({
      name: btn.getAttribute('data-name') || 'Donor',
      bloodGroup: btn.getAttribute('data-group') || '',
      city: btn.getAttribute('data-city') || '',
      state: btn.getAttribute('data-state') || '',
      phone: btn.getAttribute('data-phone') || '',
      email: btn.getAttribute('data-email') || '',
      available: btn.getAttribute('data-available') === '1'
    });
  });

  // 5. Live AJAX Donor Search (search.php)
  const searchForm = document.getElementById('donorSearchForm');
  const donorResultsGrid = document.getElementById('donorResultsGrid');
  const donorResultCount = document.getElementById('donorResultCount');

  if (searchForm && donorResultsGrid) {
    const bloodSelect = searchForm.querySelector('[name="blood_group"]');
    const cityInput = searchForm.querySelector('[name="city"]');
    const availSelect = searchForm.querySelector('[name="available"]');
    let debounceTimer = null;

    function fetchDonors() {
      const params = new URLSearchParams({
        blood_group: bloodSelect ? bloodSelect.value : '',
        city: cityInput ? cityInput.value.trim() : '',
        available: availSelect ? availSelect.value : '1'
      });

      fetch('api/search_donors.php?' + params.toString(), {
        headers: { 'Accept': 'application/json' }
      })
        .then(function (res) {
          if (!res.ok) throw new Error('Network error');
          return res.json();
        })
        .then(function (data) {
          if (!data || !Array.isArray(data.donors)) return;
          renderDonorCards(data.donors);
          if (window.history && window.history.replaceState) {
            const newUrl = 'search.php' + (params.toString() ? '?' + params.toString() : '');
            window.history.replaceState(null, '', newUrl);
          }
        })
        .catch(function () {
          // Graceful fallback: normal form submission still works via PHP
        });
    }

    function renderDonorCards(donors) {
      if (donorResultCount) {
        donorResultCount.textContent = donors.length + (donors.length === 1 ? ' donor found' : ' donors found');
      }

      if (donors.length === 0) {
        donorResultsGrid.innerHTML =
          '<div class="empty-state" style="grid-column:1 / -1;">' +
          '<h3>No Matching Donors Found</h3>' +
          '<p>Try clearing the city filter or searching for a compatible blood group, or <a href="request_blood.php">post a blood request</a>.</p>' +
          '</div>';
        return;
      }

      donorResultsGrid.innerHTML = donors
        .map(function (d) {
          const isAvail = Number(d.is_available) === 1;
          const statusBadge = isAvail
            ? '<span class="badge badge-success">Available</span>'
            : '<span class="badge badge-muted">Unavailable</span>';

          const lastDonation = d.last_donation_date ? escapeHtml(d.last_donation_date) : 'No record';

          return (
            '<article class="donor-card">' +
            '<div class="card-top">' +
            '<div style="display:flex;gap:12px;align-items:center;">' +
            '<span class="blood-badge">' + escapeHtml(d.blood_group) + '</span>' +
            '<div>' +
            '<h3 class="donor-name">' + escapeHtml(d.full_name) + '</h3>' +
            '<div class="donor-meta">' + escapeHtml(d.city) + ', ' + escapeHtml(d.state) + '</div>' +
            '</div>' +
            '</div>' +
            statusBadge +
            '</div>' +
            '<div class="card-details">' +
            '<div><strong>Age / Gender:</strong> ' + escapeHtml(String(d.age)) + ' yrs &middot; ' + escapeHtml(d.gender) + '</div>' +
            '<div><strong>Last Donated:</strong> ' + lastDonation + '</div>' +
            '</div>' +
            '<div class="card-footer">' +
            '<span class="donor-meta">' + (d.eligible ? 'Eligible now' : 'Cooldown (' + d.days_remaining + 'd left)') + '</span>' +
            '<button type="button" class="btn btn-sm btn-primary js-contact-donor" ' +
            'data-name="' + escapeAttr(d.full_name) + '" ' +
            'data-group="' + escapeAttr(d.blood_group) + '" ' +
            'data-city="' + escapeAttr(d.city) + '" ' +
            'data-state="' + escapeAttr(d.state) + '" ' +
            'data-phone="' + escapeAttr(d.phone) + '" ' +
            'data-email="' + escapeAttr(d.email) + '" ' +
            'data-available="' + (isAvail ? '1' : '0') + '">' +
            'Contact Donor</button>' +
            '</div>' +
            '</article>'
          );
        })
        .join('');
    }

    searchForm.addEventListener('submit', function (e) {
      e.preventDefault();
      fetchDonors();
    });

    if (bloodSelect) bloodSelect.addEventListener('change', fetchDonors);
    if (availSelect) availSelect.addEventListener('change', fetchDonors);
    if (cityInput) {
      cityInput.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(fetchDonors, 280);
      });
    }
  }

  // 6. Client-Side Validation for Registration Form
  const registerForm = document.getElementById('registerForm');
  if (registerForm) {
    registerForm.addEventListener('submit', function (e) {
      let valid = true;
      clearFormErrors(registerForm);

      const fullName = registerForm.querySelector('[name="full_name"]');
      const email = registerForm.querySelector('[name="email"]');
      const phone = registerForm.querySelector('[name="phone"]');
      const age = registerForm.querySelector('[name="age"]');
      const bloodGroup = registerForm.querySelector('[name="blood_group"]');
      const city = registerForm.querySelector('[name="city"]');
      const state = registerForm.querySelector('[name="state"]');
      const password = registerForm.querySelector('[name="password"]');
      const confirmPassword = registerForm.querySelector('[name="confirm_password"]');

      if (!fullName.value.trim() || fullName.value.trim().length < 3) {
        setFieldError(fullName, 'Please enter your full name (at least 3 characters).');
        valid = false;
      }

      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
        setFieldError(email, 'Please enter a valid email address.');
        valid = false;
      }

      if (!/^[0-9+\-\s]{8,15}$/.test(phone.value.trim())) {
        setFieldError(phone, 'Enter a valid 8–15 digit phone number.');
        valid = false;
      }

      const ageVal = parseInt(age.value, 10);
      if (isNaN(ageVal) || ageVal < 18 || ageVal > 65) {
        setFieldError(age, 'Donors must be between 18 and 65 years old.');
        valid = false;
      }

      if (!bloodGroup.value) {
        setFieldError(bloodGroup, 'Please select your blood group.');
        valid = false;
      }

      if (!city.value.trim()) {
        setFieldError(city, 'City is required.');
        valid = false;
      }

      if (!state.value.trim()) {
        setFieldError(state, 'State is required.');
        valid = false;
      }

      if (password.value.length < 6) {
        setFieldError(password, 'Password must be at least 6 characters.');
        valid = false;
      }

      if (password.value !== confirmPassword.value) {
        setFieldError(confirmPassword, 'Passwords do not match.');
        valid = false;
      }

      if (!valid) {
        e.preventDefault();
      }
    });
  }

  // 7. Client-Side Validation for Blood Request Form
  const requestForm = document.getElementById('bloodRequestForm');
  if (requestForm) {
    requestForm.addEventListener('submit', function (e) {
      let valid = true;
      clearFormErrors(requestForm);

      const patient = requestForm.querySelector('[name="patient_name"]');
      const bloodGroup = requestForm.querySelector('[name="blood_group"]');
      const units = requestForm.querySelector('[name="units_needed"]');
      const hospital = requestForm.querySelector('[name="hospital_name"]');
      const city = requestForm.querySelector('[name="city"]');
      const phone = requestForm.querySelector('[name="contact_phone"]');

      if (!patient.value.trim()) {
        setFieldError(patient, 'Patient name is required.');
        valid = false;
      }
      if (!bloodGroup.value) {
        setFieldError(bloodGroup, 'Please select the required blood group.');
        valid = false;
      }
      const unitsVal = parseInt(units.value, 10);
      if (isNaN(unitsVal) || unitsVal < 1 || unitsVal > 20) {
        setFieldError(units, 'Units needed must be between 1 and 20.');
        valid = false;
      }
      if (!hospital.value.trim()) {
        setFieldError(hospital, 'Hospital name is required.');
        valid = false;
      }
      if (!city.value.trim()) {
        setFieldError(city, 'City is required.');
        valid = false;
      }
      if (!/^[0-9+\-\s]{8,15}$/.test(phone.value.trim())) {
        setFieldError(phone, 'Enter a valid 8–15 digit contact number.');
        valid = false;
      }

      if (!valid) {
        e.preventDefault();
      }
    });
  }

  function setFieldError(input, message) {
    if (!input) return;
    input.classList.add('is-invalid');
    const group = input.closest('.form-group');
    if (group) {
      const errEl = group.querySelector('.field-error');
      if (errEl) {
        errEl.textContent = message;
      }
    }
  }

  function clearFormErrors(form) {
    form.querySelectorAll('.is-invalid').forEach(function (el) {
      el.classList.remove('is-invalid');
    });
    form.querySelectorAll('.field-error').forEach(function (el) {
      el.textContent = '';
    });
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function escapeAttr(str) {
    return escapeHtml(str);
  }
})();
