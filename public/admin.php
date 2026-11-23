<?php

// Resume the session to identify the current user.
session_start();

// Load the database connection and the security logging function.
require __DIR__ . '/../app/database.php';
require __DIR__ . '/../app/logger.php';

// Check whether someone is logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Read their current role from the database.
$query = $db->prepare(
    'SELECT role FROM users WHERE id = ?'
);

$query->execute([$_SESSION['user_id']]);

$user = $query->fetch();

// Only administrators can continue.
if (!$user || $user['role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied. Administrators only.');
}

// Delete the selected message.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read the submitted message ID and validate it as an integer.
    $messageId = filter_input(
        INPUT_POST,
        'message_id',
        FILTER_VALIDATE_INT
    );

    if ($messageId !== false && $messageId !== null && $messageId > 0) {
        // Bind the ID as a parameter in the delete query.
        $query = $db->prepare(
            'DELETE FROM messages WHERE id = ?'
        );

        $query->execute([$messageId]);

        // Log the deletion only if a message was actually removed.
        if ($query->rowCount() > 0) {
            logEvent($db, 'message_deleted', (int) $_SESSION['user_id']);
        }
        
    }

    // Redirect so refreshing the page does not repeat the form submission.
    header('Location: admin.php');
    exit;
}

// Get all messages and their authors.
$query = $db->query(
    'SELECT messages.id, messages.body, users.username
     FROM messages
     JOIN users ON messages.user_id = users.id
     ORDER BY messages.id DESC'
);

$messages = $query->fetchAll();

// Fetch the latest 100 events. A LEFT JOIN keeps events with no associated user.
$query = $db->query(
    'SELECT security_logs.event,
            security_logs.created_at,
            users.username
     FROM security_logs
     LEFT JOIN users ON security_logs.user_id = users.id
     ORDER BY security_logs.id DESC
     LIMIT 100'
);

$logs = $query->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Guestbook</title>
</head>
<body>
    <h1>Admin page</h1>

    <a href="index.php">Back to guestbook</a>

    <h2>Manage messages</h2>

    <?php if (empty($messages)): ?>
        <p>No messages found.</p>
    <?php endif; ?>

    <?php /* Escape usernames and message text before displaying them. Preserve message line breaks. */ ?>
    <?php foreach ($messages as $message): ?>
        <article>
            <h3>
                <?= htmlspecialchars($message['username'], ENT_QUOTES, 'UTF-8') ?>
            </h3>

            <p>
                <?= nl2br(htmlspecialchars($message['body'], ENT_QUOTES, 'UTF-8')) ?>
            </p>

            <?php /* Send the ID of this message when the administrator clicks Delete message. */ ?>
            <form action="admin.php" method="post">
                <input
                    type="hidden"
                    name="message_id"
                    value="<?= (int) $message['id'] ?>"
                >

                <button type="submit">Delete message</button>
            </form>

            <hr>
        </article>
    <?php endforeach; ?>

    <h2>Recent security events</h2>

    <table>
        <thead>
            <tr>
                <th>Time (UTC)</th>
                <th>Event</th>
                <th>User</th>
            </tr>
        </thead>

        <tbody>
            <?php /* Display each event in a table row and use Unknown when no username is available. */ ?>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($log['created_at'], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($log['event'], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($log['username'] ?? 'Unknown', ENT_QUOTES, 'UTF-8') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>