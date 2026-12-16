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

// Đếm số hồ sơ nhân viên trong phạm vi điều kiện được truyền vào.
function employeeCount($scope)
{
    return query("SELECT COUNT(*) FROM nhan_vien" . $scope)->fetchColumn();
}

// Đếm tổng số phòng ban trong công ty.
function departmentCount()
{
    return query("SELECT COUNT(*) FROM phong_ban")->fetchColumn();
}

// Đếm bản ghi đã vào ca hôm nay trong phạm vi được truyền vào.
function presentCount($attendanceScope)
{
    return query(
        "SELECT COUNT(*) FROM cham_cong WHERE vao_luc>=? AND vao_luc<?" . $attendanceScope,
        [date("Y-m-d") . " 00:00:00", date("Y-m-d", strtotime("tomorrow")) . " 00:00:00"]
    )->fetchColumn();
}

// Đếm bản ghi đi muộn hôm nay trong phạm vi được truyền vào.
function lateCount($attendanceScope)
{
    return query(
        "SELECT COUNT(*) FROM cham_cong WHERE vao_luc>=? AND vao_luc<? AND trang_thai='Đi muộn'" .
            $attendanceScope,
        [date("Y-m-d") . " 00:00:00", date("Y-m-d", strtotime("tomorrow")) . " 00:00:00"]
    )->fetchColumn();
}

// Lấy tối đa 5 hồ sơ thêm gần đây cho admin hoặc hồ sơ của nhân viên đăng nhập.
function recentEmployees($user)
{
    return query(
        "SELECT n.ma_nhan_vien,n.ho_ten,p.ten_phong_ban FROM nhan_vien n JOIN phong_ban p ON p.id=n.phong_ban_id" .
            (isAdmin() ? "" : " WHERE n.id=" . (int) $user["nhan_vien_id"]) .
            " ORDER BY n.id DESC LIMIT 5"
    )->fetchAll();
}

// Lấy hồ sơ nhân viên đăng nhập kèm tên phòng ban và chức vụ.
function employeeProfile($user)
{
    return query(
        "SELECT n.*,p.ten_phong_ban,c.ten_chuc_vu,CONCAT(s.ten_ca,' · ',TIME_FORMAT(s.gio_bat_dau,'%H:%i'),'–',TIME_FORMAT(s.gio_ket_thuc,'%H:%i'),IF(s.gio_ket_thuc<s.gio_bat_dau,' (hôm sau)','')) AS ca_lam FROM nhan_vien n JOIN phong_ban p ON p.id=n.phong_ban_id JOIN chuc_vu c ON c.id=n.chuc_vu_id LEFT JOIN ca_lam s ON s.id=n.ca_lam_id WHERE n.id=?",
        [$user["nhan_vien_id"]]
    )->fetch();
}
