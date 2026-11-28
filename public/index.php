<?php

// Load the session and database connection.
session_start();

require __DIR__ . '/../app/database.php';
require __DIR__ . '/../app/logger.php';

// Send visitors to the login page if they are not signed in.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$error = '';

// Process the message when the form is submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Remove whitespace from both ends. Use an empty string if the field is missing.
    $body = trim($_POST['body'] ?? '');

    // Reject empty messages and messages longer than 1000 bytes.
    if ($body === '' || strlen($body) > 1000) {
        logEvent(
            $db,
            'message_rejected',
            (int) $_SESSION['user_id']
        );

        $error = 'Enter a message between 1 and 1000 bytes.';
    } else {
        // Use a prepared statement to pass the user ID and message as data.
        $query = $db->prepare(
            'INSERT INTO messages (user_id, body) VALUES (?, ?)'
        );

        $query->execute([$_SESSION['user_id'], $body]);

        // Redirect after saving so refreshing the page does not post the message again.
        header('Location: index.php');
        exit;
    }
}

$search = trim($_GET['search'] ?? '');

// SECURED: Keep search input separate from SQL instructions.
$query = $db->prepare(
    'SELECT messages.body, messages.created_at, users.username
     FROM messages
     JOIN users ON messages.user_id = users.id
     WHERE messages.body LIKE ?
     ORDER BY messages.id DESC'
);

$query->execute(['%' . $search . '%']);

$messages = $query->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guestbook</title>
</head>
<body>
    <h1>Guestbook</h1>

    <?php // Escape the username so the browser displays it as plain text. ?>
    <p>
        Welcome,
        <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>!
    </p>

    <form action="logout.php" method="post">
        <button type="submit">Log out</button>
    </form>

    <h2>Post a message</h2>

    <?php // Display the validation error when a submitted message is rejected. ?>
    <p role="alert">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </p>

    <form action="index.php" method="post">
        <label for="body">Your message:</label>
        <br>

        <textarea
            id="body"
            name="body"
            rows="4"
            cols="40"
            maxlength="1000"
            required
        ></textarea>

        <br><br>

        <button type="submit">Post message</button>
    </form>

    <h2>Messages</h2>

    <form action="index.php" method="get">
    <label for="search">Search messages:</label>

    <input
        type="text"
        id="search"
        name="search"
        value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
    >

    <button type="submit">Search</button>

    <a href="index.php">Clear search</a>
    </form>

    <!-- SECURED: Search phrase is displayed as text instead of HTML-->
    <?php if ($search !== ''): ?>
        <p>
            Results for:
            <?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <?php if (empty($messages)): ?>
        <p>No messages yet.</p>
    <?php endif; ?>

    <?php // Display each message with its author and timestamp. ?>
    <?php foreach ($messages as $message): ?>
        <article>
            <h3>
                <?= htmlspecialchars($message['username'], ENT_QUOTES, 'UTF-8') ?>
            </h3>

            <?php // Escape the message text before converting its line breaks to HTML. ?>
            <p>
                <!--SECURED: Search input is no longer stored as HTML -->
                <?= nl2br(htmlspecialchars($message['body'], ENT_QUOTES, 'UTF-8')) ?>
            </p>

            <small>
                <?= htmlspecialchars($message['created_at'], ENT_QUOTES, 'UTF-8') ?>
                UTC
            </small>

            <hr>
        </article>
    <?php endforeach; ?>

    <h2>Custom greeting</h2>
    <p id="greeting"></p>

    <script>
        //SECURED: URL inputs are stored as plain text.
        const fragment = window.location.hash.substring(1);
        let greeting = fragment;

        // Handle malformed URL encoding without breaking the greeting.
        try {
            greeting = decodeURIComponent(fragment);
        } catch {
            greeting = fragment;
        }

        // Display URL input as plain text.
        document.getElementById("greeting").textContent = greeting;
    </script>

</body>
</html>