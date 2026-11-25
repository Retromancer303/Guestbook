<?php

function logEvent(PDO $db, string $event, ?int $userId = null): void
{
    // Only accept fixed event names, never raw submitted input.
    $allowedEvents = [
        'login_success',
        'login_failed',
        'message_rejected',
        'admin_access_denied',
        'message_deleted',
        'delete_input_rejected'
    ];

    if (!in_array($event, $allowedEvents, true)) {
        return;
    }

    try {
        $query = $db->prepare(
            'INSERT INTO security_logs (event, user_id) VALUES (?, ?)'
        );

        $query->execute([$event, $userId]);
    } catch (PDOException $exception) {
        // Report logging failure without exposing database details or secrets.
        error_log('Guestbook security logging failed.');
    }
}