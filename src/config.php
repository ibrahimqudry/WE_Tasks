<?php
//Basic PDO connection settings. Adjust to your local MySQL.

$DB_HOST = getenv('DB_HOST') ?: '127.0.0.1';
$DB_NAME = getenv('DB_NAME') ?: 'we_tasks';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '';

try {
    $pdo = new PDO("mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo '<h3 style="font-family:Tahoma">فشل الاتصال بقاعدة البيانات</h3>';
    echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
    exit;
}

// Common helpers
function require_login(array $roles = []) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
    if ($roles && !in_array($_SESSION['role'] ?? '', $roles, true)) {
        http_response_code(403);
        echo '<div style="font-family:Tahoma;padding:20px">غير مصرح بالدخول</div>';
        exit;
    }
}

function h($str){ return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8'); }