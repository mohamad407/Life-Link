<?php
require_once __DIR__ . '/includes/init.php';

// Logout is a POST with a CSRF token, so other sites can't log users out
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
require_csrf_or_back('dashboard.php');

$_SESSION = [];
session_regenerate_id(true);
flash('success', 'You have been logged out.');
redirect('index.php');
