<?php
/* Page layout: top bar + sidebar. Set $page_title before including. */
$current = basename($_SERVER['PHP_SELF']);
function nav_link($file, $icon, $label, $current)
{
    $active = ($file === $current) ? ' active' : '';
    echo '<a class="nav-link' . $active . '" href="' . $file . '"><i class="bi bi-' . $icon . '"></i> ' . $label . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title ?? 'Library') ?> | <?= e(settings()['library_name']) ?></title>
    <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="d-flex">
    <nav class="sidebar d-print-none">
        <div class="brand"><i class="bi bi-book-half"></i> <?= e(settings()['library_name']) ?></div>
        <?php
        nav_link('dashboard.php',    'speedometer2',     'Dashboard',     $current);
        nav_link('borrow.php',       'box-arrow-right',  'Borrow Book',   $current);
        nav_link('return.php',       'box-arrow-in-left','Return Book',   $current);
        nav_link('transactions.php', 'clock-history',    'Transactions',  $current);
        nav_link('overdue.php',      'exclamation-triangle', 'Overdue',   $current);
        echo '<div class="nav-heading">Records</div>';
        nav_link('books.php',        'journal-bookmark', 'Books',         $current);
        nav_link('categories.php',   'tags',             'Categories',    $current);
        nav_link('members.php',      'people',           'Members',       $current);
        nav_link('reports.php',      'bar-chart',        'Reports',       $current);
        if (is_admin()) {
            echo '<div class="nav-heading">Admin</div>';
            nav_link('users.php',    'person-gear',      'User Accounts', $current);
            nav_link('settings.php', 'gear',             'Settings',      $current);
        }
        ?>
    </nav>
    <div class="flex-grow-1 main">
        <header class="topbar d-print-none">
            <h5 class="m-0"><?= e($page_title ?? '') ?></h5>
            <div class="dropdown">
                <a href="#" class="dropdown-toggle text-decoration-none text-dark" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle"></i> <?= e($_SESSION['fullname']) ?>
                    <span class="badge bg-secondary"><?= e($_SESSION['role']) ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="profile.php"><i class="bi bi-key"></i> Change Password</a></li>
                    <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-left"></i> Logout</a></li>
                </ul>
            </div>
        </header>
        <main class="p-4">
            <?php show_flash(); ?>
