<?php

// Load the database connection.
require __DIR__ . '/../app/database.php';

$message = '';

// Process the registration form when it is submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Trim the username and keep the password exactly as entered.
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Allow 3–30 letters, numbers or underscores in the username.
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $message = 'Username must contain 3–30 letters, numbers or underscores.';
    // strlen() measures the password length in bytes.
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $message = 'Password must contain between 8 and 72 bytes.';
    } else {
        // Use a prepared statement to check whether the username is taken.
        $query = $db->prepare(
            'SELECT id FROM users WHERE username = ?'
        );

        $query->execute([$username]);

        if ($query->fetch()) {
            $message = 'That username is already taken.';
        } else {
            // Hash the password before saving the account.
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // Save the username and password hash using a prepared statement.
            $query = $db->prepare(
                'INSERT INTO users (username, password_hash) VALUES (?, ?)'
            );

            $query->execute([$username, $passwordHash]);

            $message = 'Account created. You can now log in.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Guestbook</title>
</head>
<body>
    <h1>Guestbook</h1>
    <h2>Create an account</h2>

    <?php // Escape the registration message before displaying it as text. ?>
    <p role="status">
    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </p>

    <?php // Submit the registration details back to this page using POST. ?>
    <form action="register.php" method="post">
        <label for="username">Username:</label>
        <input
            type="text"
            id="username"
            name="username"
            required
            minlength="3"
            maxlength="30"
        >

        <br><br>

        <label for="password">Password:</label>
        <input
            type="password"
            id="password"
            name="password"
            required
            minlength="8"
            autocomplete="new-password"
        >

        <br><br>

        <button type="submit">Register</button>
    </form>

    <p>Already have an account? <a href="login.php">Log in</a></p>
</body>
</html>