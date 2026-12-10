<?php
try {
    $pdo = new PDO("mysql:host=localhost;dbname=ping_db", "root", "");
    echo "SUCCESS: Connected to ping_db\n";
} catch(PDOException $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
}

try {
    $pdo2 = new PDO("mysql:host=127.0.0.1;dbname=ping_db", "root", "");
    echo "SUCCESS with 127.0.0.1\n";
} catch(PDOException $e) {
    echo "FAILED with 127.0.0.1: " . $e->getMessage() . "\n";
}

