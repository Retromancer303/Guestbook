<?php

// Start or resume the user's session.
session_start();

// Load the database connection.
require __DIR__ . '/../app/database.php';
require __DIR__ . '/../app/logger.php';

$message = '';

// Check the login details when the form is submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Look up the username using a prepared statement.
    $query = $db->prepare(
        'SELECT id, username, password_hash FROM users WHERE username = ?'
    );

    $query->execute([$username]);

    $user = $query->fetch();

    // SECURED: Check the submitted password against the stored password hash.
    if ($user && password_verify($password, $user['password_hash'])) {
        // Replace the session ID to help prevent session fixation.
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];

        // Record the successful login without storing the password.
        logEvent($db, 'login_success', (int) $user['id']);

        header('Location: index.php');
        exit;
    } else {
        // Record the failed login. Unknown users have a NULL user ID.
        logEvent(
            $db,
            'login_failed',
            $user ? (int) $user['id'] : null
        );

        // Keep the same error for unknown users and incorrect passwords.
        $message = 'Invalid username or password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Guestbook</title>
</head>
<body>
    <h1>Guestbook</h1>
    <h2>Log in</h2>

    <?php // Escape the login error before displaying it as text. ?>
    <p role="alert">
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </p>

    <?php // Submit the username and password back to this page using POST. ?>
    <form action="login.php" method="post">
        <label for="username">Username:</label>
        <input
            type="text"
            id="username"
            name="username"
            required
            autocomplete="username"
        >

        <br><br>

        <label for="password">Password:</label>
        <input
            type="password"
            id="password"
            name="password"
            required
            autocomplete="current-password"
        >

        <br><br>

        <button type="submit">Log in</button>
    </form>

    <p>No account? <a href="register.php">Register</a></p>
</body>
</html>