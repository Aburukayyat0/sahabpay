<?php
if (!defined('INSTANTIPE')) {
    define('INSTANTIPE', true);
    require_once __DIR__ . '/config.php';
}
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($pageTitle ?? SITE_NAME) ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<header class="site-header">
    <div class="container header-inner">
        <a href="/" class="logo">Instant<span>IPE</span></a>
        <button class="mobile-menu-btn" id="mobileMenuBtn">&#9776;</button>
        <nav class="main-nav" id="mainNav">
            <a href="/">Home</a>
            <a href="/services.php">Services</a>
            <a href="/contact.php">Contact</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="/dashboard/index.php">Dashboard</a>
                <a href="/logout.php" class="btn btn-outline btn-sm">Logout</a>
            <?php else: ?>
                <a href="/login.php" class="btn btn-outline btn-sm">Login</a>
                <a href="/register.php" class="btn btn-primary btn-sm">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main>
