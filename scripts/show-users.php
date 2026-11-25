
<?php
// PHP Script to fetch the usernames and passwords from the database using the Terminal.
if (PHP_SAPI !== 'cli') {
    exit('Command-line access only.');
}

require __DIR__ . '/../app/database.php';

echo 'Database: ' . $databasePath . PHP_EOL;

$query = $db->query(
    'SELECT username, password_hash FROM users'
);

$users = $query->fetchAll();

if (empty($users)) {
    exit("No users found in this database.\n");
}

foreach ($users as $user) {
    echo 'Username: ' . $user['username'] . PHP_EOL;
    echo 'Password: ' . $user['password_hash'] . PHP_EOL;
    echo '--------------------' . PHP_EOL;
}