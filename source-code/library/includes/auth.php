<?php
/*
 * Include this at the top of every page that needs a logged-in user.
 */
require_once __DIR__ . '/functions.php';

if (empty($_SESSION['user_id'])) {
    flash('warning', 'Please log in first.');
    redirect('index.php');
}

function is_admin()
{
    return ($_SESSION['role'] ?? '') === 'Admin';
}

/* Use on pages only the Admin may open. */
function admin_only()
{
    if (!is_admin()) {
        flash('danger', 'Only the Administrator can open that page.');
        redirect('dashboard.php');
    }
}
