<?php

declare(strict_types=1);

$config = require __DIR__ . '/database.php';

$dbhost = $config['host'];
$dbuser = $config['username'];
$dbpass = $config['password'];
$dbname = $config['database'];
$dbport = (int) $config['port'];

// establish connection
echo "START establish connection<br>\n";
$dbconnect = mysqli_connect($dbhost, $dbuser, $dbpass, $dbname, $dbport);
if (!$dbconnect) {
    die("connection FAILED: " . mysqli_connect_error());
} else {
    echo "connection SUCCEDED <br>\n";
}
