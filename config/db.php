<?php
/**
 * GreenLeaf - Database Configuration & Connection
 */

require_once __DIR__ . '/init_db.php';

$host = 'localhost';
$db   = 'greenleaf_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    // Attempt standard connection
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // If database missing, attempt to create greenleaf_db automatically
    try {
        $rootPdo = new PDO("mysql:host=$host;charset=$charset", $user, $pass, $options);
        $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (\PDOException $ex) {
        error_log("Database connection failed: " . $ex->getMessage());
        $pdo = null;
    }
}

// Automatically create tables & seed initial data if connected
if ($pdo) {
    initGreenLeafDatabase($pdo);
}
?>

