# Bloodcare — Blood Search & Donation Portal (IWT Project)

A full-stack web application built using **HTML5, CSS3, JavaScript (ES6 + Fetch API), PHP, and MySQL** demonstrating core Internet & Web Technology (IWT) concepts.

## Key Features
- **Home Portal (`index.php`)**: Quick donor search bar, live MySQL blood bank inventory across all 8 ABO/Rh groups, interactive JavaScript blood compatibility checker, and active urgent requests feed.
- **Real-Time Donor Search (`search.php` + `api/search_donors.php`)**: Filter donors by blood group, city, and availability using live AJAX (`fetch`) updates with a full server-side PHP fallback and contact modal.
- **Donor Registration & Auth (`register.php`, `login.php`, `logout.php`)**: Client-side JavaScript validation + server-side PHP validation, `password_hash()` / `password_verify()`, session management, and CSRF protection.
- **Donor Dashboard (`dashboard.php`)**: Update phone, city, state, availability toggle, last donation date, automatic 56-day donation cooldown calculation, and matching pending blood requests.
- **Blood Request Board (`request_blood.php`)**: Post new patient/hospital blood requests and filter existing requests by blood group or status.

## Project Structure
```text
blood-donation-portal/
├── api/
│   └── search_donors.php      # JSON AJAX endpoint for live donor search
├── assets/
│   ├── css/style.css          # Responsive CSS3 design system
│   └── js/main.js             # Form validation, AJAX search, compatibility checker, modal
├── config/
│   ├── auth.php               # Sessions, CSRF, XSS escaping, 56-day eligibility helper
│   └── db.php                 # MySQLi connection (env vars + XAMPP local defaults)
├── includes/
│   ├── header.php             # Shared responsive navbar & flash alerts
│   └── footer.php             # Shared footer & contact modal markup
├── dashboard.php              # Authenticated donor dashboard
├── database.sql               # MySQL schema & sample seed data
├── Dockerfile                 # PHP 8.2 + Apache container for Render
├── index.php                  # Home page
├── login.php                  # Donor login
├── logout.php                 # Donor logout
├── register.php               # Donor registration
├── render.yaml                # Render Blueprint config
├── request_blood.php          # Post & browse blood requests
└── search.php                 # Search blood donors
```

## Local Setup (XAMPP)
1. Copy `blood-donation-portal` into `C:\xampp\htdocs\blood-donation-portal`.
2. Start **Apache** and **MySQL** in XAMPP.
3. Open `http://localhost/phpmyadmin`, create/import `database.sql`.
4. Open `http://localhost/blood-donation-portal/` in your browser.

## Deploying on Render
Render runs PHP apps using Docker (`Dockerfile` included). Since Render does not provide a built-in managed MySQL service, pair this web service with an external MySQL database (for example, Aiven for MySQL, TiDB Cloud, or Railway MySQL):

1. Import `database.sql` into your cloud MySQL instance.
2. Push this project folder to a GitHub repository.
3. In the [Render Dashboard](https://dashboard.render.com/), click **New +** -> **Web Service**, connect your GitHub repo, and choose **Docker** runtime (auto-detected from `Dockerfile`).
4. Add these **Environment Variables** in Render:
   - `DB_HOST` — your MySQL host
   - `DB_PORT` — your MySQL port (e.g. `3306` or provider port)
   - `DB_USER` — your MySQL username
   - `DB_PASS` — your MySQL password
   - `DB_NAME` — `blood_portal` (or your cloud database name)
   - `DB_SSL` — `true` if your cloud MySQL requires SSL (otherwise `false`)
5. Click **Create Web Service** and Render will build and launch your **Bloodcare** portal.
