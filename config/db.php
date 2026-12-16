<?php
/**
 * Database Connection Configuration
 * Supports environment variables (for Render / cloud hosting)
 * with local XAMPP defaults as fallback.
 */

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', (int)(getenv('DB_PORT') ?: 3306));
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_NAME', getenv('DB_NAME') ?: 'blood_portal');
define('DB_SSL', strtolower((string)(getenv('DB_SSL') ?: 'false')) === 'true');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function get_db_connection(): mysqli
{
    static $conn = null;

    if ($conn instanceof mysqli) {
        return $conn;
    }

    try {
        $conn = mysqli_init();
        if (!$conn) {
            throw new mysqli_sql_exception('mysqli_init failed');
        }

        if (DB_SSL) {
            $conn->ssl_set(null, null, null, null, null);
            $conn->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT, null, MYSQLI_CLIENT_SSL);
        } else {
            $conn->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        }

        $conn->set_charset('utf8mb4');
        return $conn;
    } catch (mysqli_sql_exception $e) {
        http_response_code(500);
        die(
            '<div style="font-family:sans-serif;max-width:640px;margin:40px auto;padding:24px;border:1px solid #f5c2c7;background:#fff5f5;color:#842029;border-radius:8px;">'
            . '<h2 style="margin-top:0;">Database Connection Error</h2>'
            . '<p>Could not connect to MySQL database <strong>' . htmlspecialchars(DB_NAME) . '</strong>.</p>'
            . '<p>Please ensure MySQL is running, import <code>database.sql</code>, and verify credentials in <code>config/db.php</code> or environment variables.</p>'
            . '</div>'
        );
    }
}
