<?php
/**
 * Authentication Guard
 * Include this file at the top of every protected page
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Redirect to login if not authenticated
if (!isLoggedIn()) {
    setFlash('error', 'Please login to access this page.');
    // Always go to the project root login page
    $loginPath = (strpos($_SERVER['PHP_SELF'], '/dashboard/') !== false
               || strpos($_SERVER['PHP_SELF'], '/expenses/') !== false
               || strpos($_SERVER['PHP_SELF'], '/income/') !== false
               || strpos($_SERVER['PHP_SELF'], '/budget/') !== false
               || strpos($_SERVER['PHP_SELF'], '/savings/') !== false
               || strpos($_SERVER['PHP_SELF'], '/groups/') !== false
               || strpos($_SERVER['PHP_SELF'], '/analytics/') !== false
               || strpos($_SERVER['PHP_SELF'], '/settings/') !== false)
               ? '../login.php' : 'login.php';
    redirect($loginPath);
}