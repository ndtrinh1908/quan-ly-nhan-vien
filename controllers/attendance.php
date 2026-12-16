<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}

if (isAdmin()) {
    throw new RuntimeException("Admin quản lý bảng công trong danh sách.");
}
$employeeId = $user["nhan_vien_id"];
$db->beginTransaction();
lockEmployee($employeeId);
if (($_POST["direction"] ?? "") === "in") {
    clockIn($employeeId);
} else {
    $result = clockOut($employeeId);
    if (!$result->rowCount()) {
        throw new RuntimeException("Chưa vào ca hoặc đã kết thúc ca.");
    }
}
$db->commit();
$message = "Đã ghi nhận chấm công.";
