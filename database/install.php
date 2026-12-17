<?php
// Khởi tạo nguyên tử trong lần mở đầu tiên, không ghi đè dữ liệu lần sau.
if (!defined("WORKLY_ENTRY")) {
    if (PHP_SAPI !== "cli") {
        http_response_code(403);
        exit;
    }
    define("WORKLY_ENTRY", true);
    require dirname(__DIR__) . "/models/database.php";
    echo "SQLite: $database\n";
    exit;
}

$db->beginTransaction();
$db->exec(file_get_contents(__DIR__ . "/schema.sql"));
if ((int) $db->query("PRAGMA user_version")->fetchColumn() === 0) {
    $adminPassword = getenv("ADMIN_PASSWORD") ?: "Admin@12345";
    if (mb_strlen($adminPassword) < 10 || strlen($adminPassword) > 72) {
        throw new RuntimeException("ADMIN_PASSWORD cần từ 10 ký tự và tối đa 72 byte.");
    }
    if ((int) $db->query("SELECT COUNT(*) FROM ca_lam")->fetchColumn() === 0) {
        $db->exec(
            "INSERT INTO ca_lam (ten_ca, gio_bat_dau, gio_ket_thuc)
             VALUES ('Ca sáng', '08:00:00', '17:00:00')"
        );
    }

    $pb = $db->prepare("INSERT INTO phong_ban(ten_phong_ban,mo_ta) VALUES (?,?)");
    foreach (
        [
            ["Ban giám đốc", "Điều hành doanh nghiệp"],
            ["Nhân sự", "Con người và văn hóa"],
            ["Kỹ thuật", "Phát triển sản phẩm"],
            ["Kinh doanh", "Phát triển khách hàng"]
        ]
        as $r
    ) {
        $pb->execute($r);
    }
    $ids = $db->query("SELECT id FROM phong_ban ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
    $cv = $db->prepare("INSERT INTO chuc_vu(ten_chuc_vu,mo_ta) VALUES (?,?)");
    foreach (
        [
            ["Giám đốc", "Điều hành"],
            ["Trưởng phòng", "Quản lý bộ phận"],
            ["Nhân viên", "Chuyên viên nghiệp vụ"]
        ]
        as $r
    ) {
        $cv->execute($r);
    }
    $roles = $db->query("SELECT id FROM chuc_vu ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
    $nv = $db->prepare(
        "INSERT INTO nhan_vien(ma_nhan_vien,ho_ten,gioi_tinh,ngay_sinh,so_dien_thoai,email,dia_chi,phong_ban_id,chuc_vu_id,ngay_vao_lam,ca_lam_id) VALUES (?,?,?,?,?,?,?,?,?,?,(SELECT MIN(id) FROM ca_lam))"
    );
    $people = [
        ["Nguyễn Đức Trình", "Nam", 0, 0],
        ["Trần Hoàng Nam", "Nam", 2, 1],
        ["Lê Thu Hà", "Nữ", 1, 1],
        ["Phạm Đức Huy", "Nam", 2, 2],
        ["Vũ Ngọc Linh", "Nữ", 3, 2],
        ["Đặng Quang Minh", "Nam", 2, 2],
        ["Bùi Thanh Mai", "Nữ", 1, 2],
        ["Đỗ Tuấn Kiệt", "Nam", 3, 2]
    ];
    $employeeIds = [];
    foreach ($people as $i => $p) {
        $nv->execute([
            sprintf("NV%03d", $i + 1),
            $p[0],
            $p[1],
            "1995-05-15",
            "09012345" . sprintf("%02d", $i),
            "nhanvien" . ($i + 1) . "@example.com",
            "TP. Hồ Chí Minh",
            $ids[$p[2]],
            $roles[$p[3]],
            "2024-01-15"
        ]);
        $employeeIds[] = (int) $db->lastInsertId();
    }
    $tk = $db->prepare(
        "INSERT INTO tai_khoan(ten_dang_nhap,mat_khau,vai_tro,nhan_vien_id) VALUES (?,?,?,?)"
    );
    $tk->execute([
        "admin",
        password_hash($adminPassword, PASSWORD_DEFAULT),
        "admin",
        $employeeIds[0]
    ]);
    $tk->execute([
        "nhanvien",
        password_hash("Nhanvien@12345", PASSWORD_DEFAULT),
        "nhan_vien",
        $employeeIds[3]
    ]);
    $db->exec("PRAGMA user_version = 1");
}
$db->commit();
