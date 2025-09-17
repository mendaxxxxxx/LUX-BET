<?php
// --- ERROR REPORTING (FOR DEBUGGING) ---
// On a live server, you should set display_errors to 0 after fixing any issues.
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

// --- DATABASE CONNECTION SETTINGS ---
// Replace with your actual database credentials
define('DB_HOST', 'localhost'); // Usually 'localhost', but check with your host if it fails
define('DB_USER', 'biterada_luxbet');    // The user you created in cPanel/phpMyAdmin
define('DB_PASS', '1857Secure!'); // The password you set for that user
define('DB_NAME', 'biterada_luxbet');    // The name of the database

// --- TIMEZONE ---
// Set to your target audience's timezone
date_default_timezone_set('Australia/Sydney');

?>

