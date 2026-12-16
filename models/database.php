<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . "/config.php";
try {
    $db = new PDO(
        "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $error) {
    http_response_code(503);
    exit("Chưa kết nối được MySQL. Kiểm tra MySQL và cấu hình trong config.php.");
}

// Chuẩn bị và thực thi câu SQL với dữ liệu truyền vào, rồi trả đối tượng truy vấn.
function query($sql, $values = [])
{
    global $db;
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return $statement;
}

require __DIR__ . "/accounts.php";
require __DIR__ . "/records.php";
require __DIR__ . "/lists.php";
require __DIR__ . "/attendance.php";
require __DIR__ . "/dashboard.php";
