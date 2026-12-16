<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}

if ($action === "login") {
    $attempt = $_SESSION["attempt"] ?? ["count" => 0, "start" => time()];
    if (time() - $attempt["start"] > 300) {
        $attempt = ["count" => 0, "start" => time()];
    }
    if ($attempt["count"] >= 10) {
        throw new RuntimeException("Thử quá nhiều lần. Vui lòng đợi.");
    }
    $attempt["count"]++;
    $_SESSION["attempt"] = $attempt;
    $account = findAccount(input("ten_dang_nhap", 60));
    if (!$account || !password_verify($_POST["mat_khau"] ?? "", $account["mat_khau"])) {
        throw new RuntimeException("Tên đăng nhập hoặc mật khẩu không đúng.");
    }
    session_regenerate_id(true);
    $_SESSION["uid"] = $account["id"];
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
    unset($_SESSION["attempt"]);
    go("index.php?page=dashboard");
}
if (!$user) {
    throw new RuntimeException("Bạn cần đăng nhập.");
}
if ($action === "logout") {
    $_SESSION = [];
    session_destroy();
    go("index.php?page=login");
}
if ($action === "password") {
    $hash = passwordHash($user);
    if (!password_verify($_POST["old_password"] ?? "", $hash)) {
        throw new RuntimeException("Mật khẩu hiện tại không đúng.");
    }
    $new = input("new_password", 72);
    if (
        mb_strlen($new) < 10 ||
        strlen($new) > 72 ||
        $new !== ($_POST["confirm_password"] ?? "")
    ) {
        throw new RuntimeException(
            "Mật khẩu cần ít nhất 10 ký tự, tối đa 72 byte và xác nhận đúng."
        );
    }
    changePassword($new, $user);
    session_regenerate_id(true);
    $message = "Đã đổi mật khẩu.";
}
