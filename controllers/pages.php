<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}

$page = (string) ($_GET["page"] ?? ($user ? "dashboard" : "public"));
if (!isset($titles[$page])) {
    http_response_code(404);
    exit("Không tìm thấy trang.");
}
if (!$user && !in_array($page, ["public", "login"])) {
    go("index.php?page=login");
}
if ($user && $page === "login") {
    go("index.php?page=dashboard");
}
if (!isAdmin() && in_array($page, ["departments", "positions", "shifts", "accounts"])) {
    http_response_code(403);
    exit("Bạn không có quyền truy cập.");
}
$message = $_SESSION["message"] ?? "";
$error = $_SESSION["error"] ?? "";
$old = $_SESSION["old"] ?? [];
unset($_SESSION["message"], $_SESSION["error"], $_SESSION["old"]);

// Chọn dữ liệu của trang đang xem.
if ($page === "public") {
    $departments = publicDepartments();
} elseif ($page === "dashboard") {
    // Admin xem toàn bộ, nhân viên chỉ xem dữ liệu của mình.
    $employeeId = isAdmin() ? null : (int) $user["nhan_vien_id"];
    $total = employeeCount($employeeId);
    $departmentCount = departmentCount();
    $todayCounts = attendanceCounts($employeeId);
    $present = $todayCounts["present"];
    $late = $todayCounts["late"];
    $people = recentEmployees($employeeId);
} elseif ($page === "profile") {
    $profile = employeeProfile($user);
} elseif (isset($tables[$page])) {
    $table = $tables[$page];
    $editing = isset($_GET["new"]) || isset($_GET["edit"]);
    if ($editing && !isAdmin()) {
        http_response_code(403);
        exit("Chỉ admin có quyền chỉnh sửa.");
    }
    $id = max(0, (int) ($_GET["edit"] ?? 0));
    $record = [];
    if ($editing && $id) {
        $record = findRecord($table, $id);
        if (!$record) {
            http_response_code(404);
            exit("Bản ghi không tồn tại.");
        }
    }
    if ($old && $editing) {
        $record = array_merge($record, $old);
    }
    // Danh sách nhân viên và form dùng chung bộ chọn phòng ban, chức vụ.
    $options = [];
    if ($page === "employees") {
        $options["phong_ban_id"] = departmentOptions();
        $options["chuc_vu_id"] = positionOptions();
        if ($editing) {
            $options["ca_lam_id"] = shiftOptions();
            $options["gioi_tinh"] = ["Nam" => "Nam", "Nữ" => "Nữ", "Khác" => "Khác"];
        }
    }
    if ($editing && in_array($page, ["accounts", "attendance"])) {
        $options["nhan_vien_id"] = employeeOptions();
        $options["vai_tro"] = ["admin" => "Quản trị viên", "nhan_vien" => "Nhân viên"];
        $statuses = ["Đúng giờ", "Đi muộn", "Nghỉ phép", "Vắng mặt"];
        $options["trang_thai"] = array_combine($statuses, $statuses);
    }

    if (!$editing) {
        extract(getRecords($page, $table, $fields, $user, $_GET));
        if ($page === "attendance" && !isAdmin()) {
            $today = clockToday($user);
            $assignedShift = employeeShift($user["nhan_vien_id"]);
        }
    }
}
