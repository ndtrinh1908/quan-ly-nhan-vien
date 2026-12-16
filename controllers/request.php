<?php
if (!defined("WORKLY_ENTRY")) {
    http_response_code(403);
    exit;
}

// Controller: session, kiểm tra quyền, xử lý POST và chuẩn bị dữ liệu cho View.
date_default_timezone_set("Asia/Ho_Chi_Minh");
// 2. Session ghi nhớ người đăng nhập và token của form.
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

require __DIR__ . "/helpers.php";
require __DIR__ . "/modules.php";

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}
$user = false;
if (!empty($_SESSION["uid"])) {
    $user = currentAccount($_SESSION["uid"]);
}

require __DIR__ . "/post.php";
require __DIR__ . "/pages.php";
