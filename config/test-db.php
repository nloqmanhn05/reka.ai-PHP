<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';

echo "START establish connection<br>\n";

try {
    $pdo = get_db_connection();
    echo "connection SUCCEEDED";
} catch (Throwable $e) {
    echo "connection failed: " . $e->getMessage();
    exit(1); 
}
