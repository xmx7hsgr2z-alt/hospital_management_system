<?php
/**
 * Shared configuration and helper functions for the Hospital Management System.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'hms_db');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_ROOT', dirname(__DIR__));
define('APP_FOLDER', basename(APP_ROOT));
define('SITE_NAME', 'ApexCare Hospital Management System');
define('SITE_SHORT_NAME', 'ApexCare HMS');
define('CURRENCY_SYMBOL', '₹');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_URL', detectBaseUrl());

function detectBaseUrl() {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $segments = array_values(array_filter(explode('/', trim($scriptName, '/'))));
    $appIndex = array_search(APP_FOLDER, $segments, true);
    $basePath = $appIndex === false
        ? '/' . APP_FOLDER
        : '/' . implode('/', array_slice($segments, 0, $appIndex + 1));

    return rtrim($scheme . '://' . $host . $basePath, '/');
}

function getDBConnection() {
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    try {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log('Database Connection Error: ' . $e->getMessage());
        die('Database connection failed. Please confirm that MySQL is running in XAMPP and `config/database.php` has the correct credentials.');
    }
}

function redirect($url) {
    header('Location: ' . $url);
    exit();
}

function appUrl($path = '') {
    return BASE_URL . ($path ? '/' . ltrim($path, '/') : '');
}

function isLoggedIn() {
    return !empty($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['role'] ?? '';
}

function hasPermission($requiredRole) {
    $roles = ['staff' => 1, 'doctor' => 2, 'admin' => 3];
    $userRole = getUserRole();

    if (!isset($roles[$userRole], $roles[$requiredRole])) {
        return false;
    }

    return $roles[$userRole] >= $roles[$requiredRole];
}

function requireLogin($requiredRole = null) {
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in to continue.');
        redirect(appUrl('pages/login.php'));
    }

    if ($requiredRole && !hasPermission($requiredRole)) {
        setFlash('danger', 'You do not have permission to access that page.');
        redirect(appUrl('pages/dashboard.php'));
    }
}

function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }

    return htmlspecialchars(trim((string) $input), ENT_QUOTES, 'UTF-8');
}

function old($key, $default = '') {
    return sanitize($_POST[$key] ?? $default);
}

function selected($current, $value) {
    return (string) $current === (string) $value ? 'selected' : '';
}

function checked($current, $value) {
    return (string) $current === (string) $value ? 'checked' : '';
}

function setFlash($type, $message) {
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function getFlashMessages() {
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

function redirectWithFlash($url, $type, $message) {
    setFlash($type, $message);
    redirect($url);
}

function generateID($prefix) {
    try {
        $token = strtoupper(bin2hex(random_bytes(3)));
    } catch (Exception $e) {
        $token = strtoupper(substr(uniqid(), -6));
    }

    return $prefix . '-' . $token;
}

function formatDate($date, $format = 'd M Y') {
    if (empty($date)) {
        return '-';
    }

    return date($format, strtotime($date));
}

function formatDateTime($date, $format = 'd M Y h:i A') {
    if (empty($date)) {
        return '-';
    }

    return date($format, strtotime($date));
}

function formatTimeValue($time, $format = 'h:i A') {
    if (empty($time)) {
        return '-';
    }

    return date($format, strtotime($time));
}

function formatCurrency($amount) {
    return CURRENCY_SYMBOL . number_format((float) $amount, 2);
}

function calculateAge($dateOfBirth) {
    if (empty($dateOfBirth)) {
        return '-';
    }

    $dob = new DateTime($dateOfBirth);
    $today = new DateTime();
    return $today->diff($dob)->y;
}

function initials($name) {
    $parts = preg_split('/\s+/', trim((string) $name));
    $letters = '';

    foreach ($parts as $part) {
        if ($part !== '') {
            $letters .= strtoupper(substr($part, 0, 1));
        }
    }

    return substr($letters ?: 'U', 0, 2);
}

function alertIcon($type) {
    $icons = [
        'success' => 'check-circle',
        'danger' => 'exclamation-circle',
        'warning' => 'triangle-exclamation',
        'info' => 'circle-info',
    ];

    return $icons[$type] ?? 'circle-info';
}

function appointmentBadgeClass($status) {
    switch ($status) {
        case 'completed':
            return 'success';
        case 'cancelled':
            return 'danger';
        default:
            return 'info';
    }
}

function paymentBadgeClass($status) {
    switch ($status) {
        case 'paid':
            return 'success';
        case 'partial':
            return 'warning';
        default:
            return 'danger';
    }
}
