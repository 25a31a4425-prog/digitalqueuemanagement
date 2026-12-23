<?php
declare(strict_types=1);
/** @var string $pageTitle */
/** @var string $activePage */
$pageTitle = $pageTitle ?? 'Royal Palace – Digital Queue Management';
$activePage = $activePage ?? 'home';
$loggedIn = function_exists('isAdminLoggedIn') && isAdminLoggedIn();
$customerLoggedIn = function_exists('isCustomerLoggedIn') && isCustomerLoggedIn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="nav-container">
        <a href="index.php" class="brand">
            <span class="brand-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 18h18"></path>
                    <path d="M5 18l1-9 6 4 6-4 1 9"></path>
                    <circle cx="12" cy="5" r="1.5"></circle>
                </svg>
            </span>
            <span class="brand-text">
                <strong>ROYAL PALACE</strong>
                <small>Digital Queue System</small>
            </span>
        </a>
        <nav class="nav-links" aria-label="Primary Navigation">
            <?php if ($customerLoggedIn || $loggedIn): ?>
                <a href="index.php" class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>">
                    <span class="nav-num">1</span> Get Token
                </a>
                <a href="admin.php" class="nav-link <?= $activePage === 'admin' ? 'active' : '' ?>">
                    <span class="nav-num">2</span> Admin Dashboard
                </a>
                <a href="display.php" class="nav-link <?= $activePage === 'display' ? 'active' : '' ?>">
                    <span class="nav-num">3</span> Display Board
                </a>
                <a href="whatsapp.php" class="nav-link <?= $activePage === 'whatsapp' ? 'active' : '' ?>">
                    <span class="nav-num">4</span> WhatsApp Alert
                </a>
                <a href="logout.php" class="nav-link nav-logout">Logout</a>
            <?php else: ?>
                <a href="customer_login.php" class="nav-link <?= $activePage === 'customer_login' ? 'active' : '' ?>">Customer Login</a>
                <a href="login.php" class="nav-link nav-login <?= $activePage === 'login' ? 'active' : '' ?>">Admin Login</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="main-wrapper">
