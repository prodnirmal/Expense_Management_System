<?php
session_start();
require_once 'includes/functions.php';

// Clear all session data
$_SESSION = [];

// Set flash message before redirecting
setFlash('success', 'You have been logged out successfully.');

redirect('login.php');