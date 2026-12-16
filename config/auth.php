<?php
/**
 * Session, Security, CSRF, and Domain Helper Functions
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const VALID_BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
const VALID_GENDERS = ['Male', 'Female', 'Other'];
const VALID_URGENCIES = ['Normal', 'Urgent', 'Critical'];
const VALID_REQUEST_STATUSES = ['Pending', 'Fulfilled', 'Cancelled'];
const DONATION_COOLDOWN_DAYS = 56;

/**
 * Escape output for safe HTML rendering (prevents XSS).
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate or return the current session's CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate submitted CSRF token.
 */
function verify_csrf_token(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Flash message helpers (stored across one redirect).
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Donor authentication helpers.
 */
function is_donor_logged_in(): bool
{
    return !empty($_SESSION['donor_id']);
}

function require_donor_login(): void
{
    if (!is_donor_logged_in()) {
        set_flash('warning', 'Please log in to access your donor dashboard.');
        header('Location: login.php');
        exit;
    }
}

/**
 * Calculate days remaining until donor is eligible again (56-day rule).
 * Returns ['eligible' => bool, 'days_remaining' => int, 'next_date' => ?string].
 */
function get_donation_eligibility(?string $lastDonationDate): array
{
    if (empty($lastDonationDate)) {
        return [
            'eligible' => true,
            'days_remaining' => 0,
            'next_date' => null,
        ];
    }

    try {
        $last = new DateTimeImmutable($lastDonationDate);
        $today = new DateTimeImmutable('today');
        $nextEligible = $last->modify('+' . DONATION_COOLDOWN_DAYS . ' days');

        if ($today >= $nextEligible) {
            return [
                'eligible' => true,
                'days_remaining' => 0,
                'next_date' => $nextEligible->format('Y-m-d'),
            ];
        }

        $diff = (int)$today->diff($nextEligible)->days;
        return [
            'eligible' => false,
            'days_remaining' => $diff,
            'next_date' => $nextEligible->format('Y-m-d'),
        ];
    } catch (Exception $e) {
        return [
            'eligible' => true,
            'days_remaining' => 0,
            'next_date' => null,
        ];
    }
}

/**
 * Return badge CSS suffix for blood urgency or status.
 */
function urgency_badge_class(string $urgency): string
{
    switch ($urgency) {
        case 'Critical':
            return 'badge-critical';
        case 'Urgent':
            return 'badge-urgent';
        default:
            return 'badge-normal';
    }
}

function status_badge_class(string $status): string
{
    switch ($status) {
        case 'Fulfilled':
            return 'badge-success';
        case 'Cancelled':
            return 'badge-muted';
        default:
            return 'badge-urgent';
    }
}
