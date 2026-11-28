<?php

$config = require __DIR__ . '/../../config/database.env.php';

$db_host = $config['host'];
$db_user = $config['user'];
$db_password = $config['password'];
$db_database = $config['database'];
$db_port = $config['port'] ?? 3306;

// Added '@' to suppress raw warnings from breaking your headers, and fixed the error function
$link = @mysqli_connect($db_host, $db_user, $db_password, $db_database, $db_port);

if (!$link) {
    die("Database Connection Failed: " . mysqli_connect_error());
}
