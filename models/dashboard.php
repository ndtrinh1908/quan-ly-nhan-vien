<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}

// Lấy tên và mô tả phòng ban để hiển thị trên trang công khai.
function publicDepartments()
{
    return query("SELECT ten_phong_ban,mo_ta FROM phong_ban ORDER BY ten_phong_ban")->fetchAll();
}

// ID rỗng cho phép thống kê toàn bộ hồ sơ.
function employeeCount($employeeId)
{
    if ($employeeId === null) {
        return query("SELECT COUNT(*) FROM nhan_vien")->fetchColumn();
    }
    return query("SELECT COUNT(*) FROM nhan_vien WHERE id=?", [$employeeId])->fetchColumn();
}

// Đếm tổng số phòng ban trong công ty.
function departmentCount()
{
    return query("SELECT COUNT(*) FROM phong_ban")->fetchColumn();
}

// Đếm số lượt vào ca và đi muộn trong cùng một truy vấn.
function attendanceCounts($employeeId)
{
    $sql = "SELECT COUNT(*) AS present,
                   COUNT(CASE WHEN trang_thai = 'Đi muộn' THEN 1 END) AS late
            FROM cham_cong
            WHERE vao_luc >= ? AND vao_luc < ?";
    $values = [date("Y-m-d"), date("Y-m-d", strtotime("tomorrow"))];

    if ($employeeId !== null) {
        $sql .= " AND nhan_vien_id = ?";
        $values[] = $employeeId;
    }
    return query($sql, $values)->fetch();
}

// Lấy tối đa 5 hồ sơ mới nhất trong phạm vi được xem.
function recentEmployees($employeeId)
{
    $sql = "SELECT n.ma_nhan_vien, n.ho_ten, p.ten_phong_ban
            FROM nhan_vien n
            JOIN phong_ban p ON p.id = n.phong_ban_id";
    $values = [];
    if ($employeeId !== null) {
        $sql .= " WHERE n.id = ?";
        $values[] = $employeeId;
    }
    return query($sql . " ORDER BY n.id DESC LIMIT 5", $values)->fetchAll();
}

// Lấy hồ sơ nhân viên đăng nhập kèm tên phòng ban và chức vụ.
function employeeProfile($user)
{
    return query(
        "SELECT n.*,p.ten_phong_ban,c.ten_chuc_vu,s.ten_ca || ' · ' || substr(s.gio_bat_dau,1,5) || '–' || substr(s.gio_ket_thuc,1,5) || CASE WHEN s.gio_ket_thuc<s.gio_bat_dau THEN ' (hôm sau)' ELSE '' END AS ca_lam FROM nhan_vien n JOIN phong_ban p ON p.id=n.phong_ban_id JOIN chuc_vu c ON c.id=n.chuc_vu_id LEFT JOIN ca_lam s ON s.id=n.ca_lam_id WHERE n.id=?",
        [$user["nhan_vien_id"]]
    )->fetch();
}
