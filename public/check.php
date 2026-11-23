<?php

// Load the database setup, which opens the connection and creates any missing tables.
require __DIR__ . '/../app/database.php';

// Print a confirmation if the setup finishes successfully.
echo 'Database connected and tables created.';