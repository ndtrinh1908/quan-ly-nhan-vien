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
    $scope = isAdmin() ? "" : " WHERE id=" . (int) $user["nhan_vien_id"];
    $total = employeeCount($scope);
    $departmentCount = departmentCount();
    $attendanceScope = isAdmin() ? "" : " AND nhan_vien_id=" . (int) $user["nhan_vien_id"];
    $present = presentCount($attendanceScope);
    $late = lateCount($attendanceScope);

    $people = recentEmployees($user);
} elseif ($page === "profile") {
    $profile = employeeProfile($user);
} elseif (isset($tables[$page])) {
    $table = $tables[$page];
    $editing = isAdmin() && (isset($_GET["new"]) || isset($_GET["edit"]));
    if (!isAdmin() && (isset($_GET["new"]) || isset($_GET["edit"]))) {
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
    $options = [];
    $options["gioi_tinh"] = ["Nam" => "Nam", "Nữ" => "Nữ", "Khác" => "Khác"];
    $options["vai_tro"] = ["admin" => "Quản trị viên", "nhan_vien" => "Nhân viên"];
    $statuses = ["Đúng giờ", "Đi muộn", "Nghỉ phép", "Vắng mặt"];
    $options["trang_thai"] = array_combine($statuses, $statuses);
    $options["phong_ban_id"] = departmentOptions();
    if ($page === "employees") {
        $options["ca_lam_id"] = shiftOptions();
    }
    if ($editing || $page === "employees") {
        $options["chuc_vu_id"] = positionOptions();
    }
    if ($editing) {
        $options["nhan_vien_id"] = employeeOptions();
    }

    if (!$editing) {
        extract(getRecords($page, $table, $fields, $user, $_GET));
        if ($page === "attendance" && !isAdmin()) {
            $today = clockToday($user);
            $assignedShift = employeeShift($user["nhan_vien_id"]);
        }
    }
}
