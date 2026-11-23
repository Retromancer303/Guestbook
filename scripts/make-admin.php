<?php

// This script must run from a terminal.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Command-line access only.');
}

require __DIR__ . '/../app/database.php';

$username = $argv[1] ?? '';

if ($username === '') {
    exit("Please provide a registered username.\n");
}

$query = $db->prepare(
    "UPDATE users SET role = 'admin' WHERE username = ?"
);

$query->execute([$username]);