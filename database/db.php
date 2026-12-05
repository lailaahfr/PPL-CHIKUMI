<?php

date_default_timezone_set('Asia/Jakarta');

// Baca kredensial dari .env agar sama dengan Laravel (lokal maupun hosting).
require_once __DIR__.'/../vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

$dbHost = $_ENV['DB_HOST'] ?? '127.0.0.1';
$dbPort = (int) ($_ENV['DB_PORT'] ?? 3306);
$dbName = $_ENV['DB_DATABASE'] ?? 'chikumi';
$dbUser = $_ENV['DB_USERNAME'] ?? 'root';
$dbPass = $_ENV['DB_PASSWORD'] ?? '';

$conn = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
if (! $conn) {
    exit('Koneksi gagal: '.mysqli_connect_error());
}

mysqli_query($conn, "SET time_zone = '+07:00'");

$pdo = new PDO(
    "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
    $dbUser,
    $dbPass,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);
$pdo->exec("SET time_zone = '+07:00'");