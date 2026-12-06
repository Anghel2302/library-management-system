<?php
/*
 * Shared helper functions used by every page.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../config/database.php';

/* Escape text before printing it in HTML (prevents XSS). */
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect($page)
{
    header("Location: $page");
    exit;
}

/* One-time messages shown after an action (e.g. "Book saved."). */
function flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash()
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show">'
           . e($f['message'])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

/* ---------- CSRF protection for forms ---------- */
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function check_csrf()
{
    if (!isset($_POST['csrf']) || !hash_equals(csrf_token(), $_POST['csrf'])) {
        die('Invalid request. Please go back and try again.');
    }
}

/* ---------- Library settings ---------- */
function settings()
{
    global $pdo;
    static $s = null;
    if ($s === null) {
        $s = $pdo->query('SELECT * FROM settings WHERE id = 1')->fetch();
    }
    return $s;
}

/* Fine for a book: (days late) x (fine per day). */
function compute_fine($due_date, $return_date = null)
{
    $return_date = $return_date ?: date('Y-m-d');
    $days_late = (strtotime($return_date) - strtotime($due_date)) / 86400;
    if ($days_late <= 0) {
        return 0;
    }
    return floor($days_late) * (float)settings()['fine_per_day'];
}

function peso($amount)
{
    return '₱' . number_format((float)$amount, 2);
}

function nice_date($date)
{
    return $date ? date('M d, Y', strtotime($date)) : '—';
}
