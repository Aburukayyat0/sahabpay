<?php
define('SAHABDATA', true);
require_once __DIR__ . '/includes/auth.php';

// Redirect: landing page removed
if (isLoggedIn()) {
    header('Location: /dashboard/index.php');
} else {
    header('Location: /login.php');
}
exit;
