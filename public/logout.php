<?php

// Load the current session so it can be cleared.
session_start();

// Only accept POST requests from the logout form.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('POST required.');
}

// Clear the session variables and delete the stored session data.
$_SESSION = [];

session_destroy();

// Redirect the user to the login page and stop running this script.
header('Location: login.php');
exit;