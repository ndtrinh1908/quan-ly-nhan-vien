<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . "/config.php";
if (!extension_loaded("pdo_sqlite") || !extension_loaded("mbstring")) {
    http_response_code(503);
    exit("Cần bật pdo_sqlite và mbstring trong php.ini.");
}
try {
    if (!is_dir($folder) && !@mkdir($folder, 0700, true) && !is_dir($folder)) {
        throw new RuntimeException("Không tạo được thư mục dữ liệu.");
    }
    $db = new PDO("sqlite:" . $database);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec("PRAGMA busy_timeout = 5000");
    $db->exec("PRAGMA foreign_keys = ON");
    $db->sqliteCreateFunction("viet", "searchText", 1);
    if ((int) $db->query("PRAGMA user_version")->fetchColumn() === 0) {
        require dirname(__DIR__) . "/database/install.php";
    }
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log($error->getMessage());
    http_response_code(503);
    exit("Không mở được SQLite. Kiểm tra quyền ghi thư mục WorklyHR.");
}

// Chuẩn hóa từ khóa và dữ liệu để tìm tên tiếng Việt không phân biệt dấu.
function searchText($text)
{
    $groups = [
        "a" => "áàảãạăắằẳẵặâấầẩẫậ", "e" => "éèẻẽẹêếềểễệ",
        "i" => "íìỉĩị", "o" => "óòỏõọôốồổỗộơớờởỡợ",
        "u" => "úùủũụưứừửữự", "y" => "ýỳỷỹỵ", "d" => "đ"
    ];
    $text = mb_strtolower((string) $text, "UTF-8");
    foreach ($groups as $letter => $chars) {
        $text = preg_replace("/[$chars]/u", $letter, $text);
    }
    return $text;
}

// Lấy quyền ghi SQLite trước khi đọc dữ liệu cần cập nhật.
// UPDATE không khớp dòng nào, không thay đổi hồ sơ.
function beginWrite()
{
    global $db;
    $db->beginTransaction();
    $db->exec("UPDATE nhan_vien SET id=id WHERE 0");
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
require __DIR__ . "/attendance.php";
require __DIR__ . "/dashboard.php";
