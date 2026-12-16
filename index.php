<?php
// Điểm vào chung của các trang và form trong Workly.
define("WORKLY_ENTRY", true);
date_default_timezone_set("Asia/Ho_Chi_Minh");

// Khởi động phiên để ghi nhớ tài khoản giữa các yêu cầu.
ini_set("session.use_strict_mode", "1");
session_set_cookie_params([
    "httponly" => true,
    "samesite" => "Lax",
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off"
]);
session_start();
header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");

// Model kết nối MySQL và nạp các hàm truy vấn.
require __DIR__ . "/models/database.php";
require __DIR__ . "/controllers/helpers.php";
require __DIR__ . "/controllers/modules.php";

// Mỗi phiên có một mã CSRF để kiểm tra khi gửi form.
if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

// Đọc lại tài khoản để lấy quyền hiện tại của người dùng.
$user = false;
if (!empty($_SESSION["uid"])) {
    $user = currentAccount($_SESSION["uid"]);
}

// POST xử lý thao tác rồi trả JSON cho AJAX hoặc chuyển trang.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require __DIR__ . "/controllers/post.php";
    exit;
}

// Xác định trang cần mở và kiểm tra quyền truy cập.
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

// Lấy thông báo và dữ liệu form từ lần gửi trước.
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

// Dựng khung HTML và hiển thị nội dung của trang đã chọn.
?>
<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title><?php echo e($titles[$page]); ?> · Workly</title>
        <link rel="stylesheet" href="assets/style.css?v=4" />
        <script src="assets/app.js" defer></script>
    </head>
    <body>
        <?php if ($user): ?>
            <aside>
                <a class="brand" href="index.php">
                    <b>w</b>
                    workly.
                </a>
                <small class="menu-label">KHÔNG GIAN LÀM VIỆC</small>
                <nav>
                    <?php foreach ([
                        "dashboard",
                        "employees",
                        "departments",
                        "positions",
                        "shifts",
                        "attendance",
                        "accounts",
                        "profile"
                    ] as $item): ?>
                        <?php
                        if (!isAdmin() && in_array($item, ["departments", "positions", "shifts", "accounts"])) {
                            continue;
                        }
                        ?>
                        <a class="<?php echo $page === $item ? "active" : ""; ?>" href="index.php?page=<?php echo $item; ?>">
                            <?php echo e($item === "shifts" ? "Quản lý ca" : $titles[$item]); ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
                <div class="sidebar-note">
                    Workly HR
                    <small>Quản lý nhân viên</small>
                </div>
            </aside>
        <?php endif; ?>
        <div class="<?php echo $user ? "workspace" : "guest"; ?>">
            <header>
                <span><?php echo $user ? e($titles[$page]) : "Workly · Kết nối đội ngũ"; ?></span>
                <?php if ($user): ?>
                    <div class="account">
                        <div>
                            <strong><?php echo e($user["ho_ten"]); ?></strong>
                            <small><?php echo isAdmin() ? "Quản trị viên" : "Nhân viên"; ?></small>
                        </div>
                        <form method="post" action="index.php">
                            <?php token(); ?>
                            <input type="hidden" name="action" value="logout" />
                            <button class="link-button">Đăng xuất</button>
                        </form>
                    </div>
                <?php else: ?>
                    <a class="button" href="index.php?page=login">Đăng nhập →</a>
                <?php endif; ?>
            </header>
            <main id="content">
                <?php if ($message): ?>
                    <div class="notice success" role="status"><?php echo e($message); ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="notice error" role="alert"><?php echo e($error); ?></div>
                <?php endif; ?>
                <?php if ($page === "public" || $page === "login"): ?>
                    <?php require __DIR__ . "/views/guest.php"; ?>
                <?php elseif ($page === "dashboard"): ?>
                    <?php require __DIR__ . "/views/dashboard.php"; ?>
                <?php elseif ($page === "profile"): ?>
                    <?php require __DIR__ . "/views/profile.php"; ?>
                <?php else: ?>
                    <?php require __DIR__ . "/views/management.php"; ?>
                <?php endif; ?>
            </main>
            <footer>Workly HR · Quản lý nhân viên</footer>
        </div>
    </body>
</html>
