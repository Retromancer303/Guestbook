<?php

// Start or resume the user's session.
session_start();

// Load the database connection.
require __DIR__ . '/../app/database.php';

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

    // Check that the user exists and the password matches the stored hash.
    if ($user && password_verify($password, $user['password_hash'])) {
        // Replace the session ID after login to help prevent session fixation.
        session_regenerate_id(true);

        // Store the user's details so other pages can recognise them.
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];

        // Send the user to the guestbook and stop running this page.
        header('Location: index.php');
        exit;
    } else {
        // Use the same error for an unknown username and an incorrect password.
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