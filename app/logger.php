<?php

function logEvent(PDO $db, string $event, ?int $userId = null): void
{
    $query = $db->prepare(
        'INSERT INTO security_logs (event, user_id) VALUES (?, ?)'
    );

    $query->execute([$event, $userId]);
}