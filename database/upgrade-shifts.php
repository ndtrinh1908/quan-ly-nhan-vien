<?php
// Chạy một lần khi nâng cấp; có thể chạy lại mà không ghi đè ca hoặc lịch sử đã lưu.
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Chỉ chạy bằng dòng lệnh.");
}
require_once dirname(__DIR__) . "/models/database.php";
$db->exec("CREATE TABLE IF NOT EXISTS ca_lam (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten_ca VARCHAR(120) NOT NULL UNIQUE,
    gio_bat_dau TIME NOT NULL,
    gio_ket_thuc TIME NOT NULL,
    CHECK (gio_ket_thuc <> gio_bat_dau)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
if (!(int) query("SELECT COUNT(*) FROM ca_lam")->fetchColumn()) {
    query(
        "INSERT INTO ca_lam(ten_ca,gio_bat_dau,gio_ket_thuc) VALUES ('Ca sáng','08:00:00','17:00:00')"
    );
}
$columns = query("SHOW COLUMNS FROM nhan_vien LIKE 'ca_lam_id'")->fetch();
if (!$columns) {
    $db->exec("ALTER TABLE nhan_vien ADD ca_lam_id INT UNSIGNED NULL,
        ADD CONSTRAINT fk_nv_ca FOREIGN KEY (ca_lam_id) REFERENCES ca_lam(id) ON DELETE RESTRICT");
}
// Chỉ gán ca mặc định cho hồ sơ cũ chưa có ca.
query("UPDATE nhan_vien SET ca_lam_id=(SELECT MIN(id) FROM ca_lam) WHERE ca_lam_id IS NULL");
foreach (
    ["ten_ca" => "VARCHAR(120)", "ca_bat_dau" => "TIME", "ca_ket_thuc" => "TIME"]
    as $column => $type
) {
    if (
        !query(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cham_cong' AND COLUMN_NAME=?",
            [$column]
        )->fetch()
    ) {
        $db->exec("ALTER TABLE cham_cong ADD $column $type NULL");
    }
}
// Bảng công cũ dùng mốc 08:00–17:00; giữ nguyên giờ vào, giờ ra và trạng thái đã có.
query("UPDATE cham_cong SET ten_ca='Ca sáng',ca_bat_dau='08:00:00',ca_ket_thuc='17:00:00'
    WHERE ten_ca IS NULL OR ca_bat_dau IS NULL OR ca_ket_thuc IS NULL");
echo "Đã cập nhật quản lý ca. Không thay đổi giờ chấm công hiện có.\n";

// Thay các ràng buộc giờ cũ bằng ràng buộc cho phép ca qua đêm.
$isMariaDB = stripos($db->getAttribute(PDO::ATTR_SERVER_VERSION), "MariaDB") !== false;
foreach (["ca_lam", "cham_cong"] as $table) {
    $checks = query(
        "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME=? AND CONSTRAINT_TYPE='CHECK'",
        [$table]
    )->fetchAll(PDO::FETCH_COLUMN);
    foreach ($checks as $name) {
        if (
            ($table === "ca_lam" && $name !== "ck_ca_khac_gio") ||
            ($table === "cham_cong" && $name === "ck_gio")
        ) {
            $name = str_replace("`", "``", $name);
            $drop = $isMariaDB ? "DROP CONSTRAINT" : "DROP CHECK";
            $db->exec("ALTER TABLE $table $drop `$name`");
        }
    }
}
if (
    !query(
        "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='ca_lam' AND CONSTRAINT_NAME='ck_ca_khac_gio'"
    )->fetch()
) {
    $db->exec(
        "ALTER TABLE ca_lam ADD CONSTRAINT ck_ca_khac_gio CHECK (gio_bat_dau <> gio_ket_thuc)"
    );
}
foreach (["vao_luc", "ra_luc"] as $column) {
    if (
        !query(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cham_cong' AND COLUMN_NAME=?",
            [$column]
        )->fetch()
    ) {
        $db->exec("ALTER TABLE cham_cong ADD $column DATETIME NULL");
    }
}
// Bổ sung ngày giờ đầy đủ từ giờ cũ; không thay đổi cột giờ hoặc bản sao ca đã có.
query(
    "UPDATE cham_cong SET vao_luc=TIMESTAMP(DATE_ADD(ngay_lam, INTERVAL IF(ca_ket_thuc<ca_bat_dau AND gio_vao<ca_bat_dau,1,0) DAY),gio_vao) WHERE vao_luc IS NULL AND gio_vao IS NOT NULL"
);
query(
    "UPDATE cham_cong SET ra_luc=TIMESTAMP(DATE_ADD(ngay_lam, INTERVAL IF(ca_ket_thuc<ca_bat_dau AND gio_ra<ca_bat_dau,1,0) DAY),gio_ra) WHERE ra_luc IS NULL AND gio_ra IS NOT NULL"
);
if (
    !query(
        "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='cham_cong' AND CONSTRAINT_NAME='ck_cc_ngay_gio'"
    )->fetch()
) {
    $db->exec(
        "ALTER TABLE cham_cong ADD CONSTRAINT ck_cc_ngay_gio CHECK (ra_luc IS NULL OR (vao_luc IS NOT NULL AND ra_luc>=vao_luc))"
    );
}
echo "Đã hỗ trợ ca qua đêm và lưu ngày giờ chấm công đầy đủ.\n";
