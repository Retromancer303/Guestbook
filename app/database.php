<?php

// Build the path to the INSECURE SQLite database file.
$databasePath = __DIR__ . '/../data/guestbook-insecure.sqlite';

// Open the database connection using PDO.
$db = new PDO('sqlite:' . $databasePath);

// Throw an exception when a database operation fails.
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Return query results as arrays keyed by column name.
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// Enable foreign key checks for this SQLite connection.
$db->exec('PRAGMA foreign_keys = ON');

// Create the users table if needed. Usernames are unique and roles default to 'user'.
$db->exec("
    CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'user'
            CHECK (role IN ('user', 'admin'))
    )
");

// Create the messages table if needed. Each message belongs to an existing user.
$db->exec("
    CREATE TABLE IF NOT EXISTS messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        body TEXT NOT NULL,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )
");

// Create the security logs table if needed. Events can be recorded without a user ID.
$db->exec("
    CREATE TABLE IF NOT EXISTS security_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        event TEXT NOT NULL,
        user_id INTEGER,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )
");