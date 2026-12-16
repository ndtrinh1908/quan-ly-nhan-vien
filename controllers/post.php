<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $ajax = ($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "XMLHttpRequest";
    $page = (string) ($_POST["page"] ?? ($_POST["module"] ?? "dashboard"));
    if (!isset($titles[$page])) {
        $page = "dashboard";
    }
    $url = "index.php?page=" . $page;

    $action = (string) ($_POST["action"] ?? "");
    try {
        if (
            $_SERVER["REQUEST_METHOD"] !== "POST" ||
            !hash_equals($_SESSION["csrf"], (string) ($_POST["csrf"] ?? ""))
        ) {
            throw new RuntimeException("Phiên làm việc hết hạn. Tải lại trang rồi thử lại.");
        }
        $message = "Đã lưu thông tin.";

        if ($action === "login" || $action === "logout" || $action === "password") {
            require __DIR__ . "/accounts.php";
        } else {
            if (!$user) {
                throw new RuntimeException("Bạn cần đăng nhập.");
            }

            if ($action === "clock") {
                require __DIR__ . "/attendance.php";
            } elseif (in_array($action, ["save", "delete"])) {
                require __DIR__ . "/records.php";
            } else {
                throw new RuntimeException("Thao tác không hợp lệ.");
            }
        }
        if ($ajax) {
            header("Content-Type: application/json; charset=utf-8");
            echo json_encode(
                ["ok" => true, "message" => $message, "url" => $url],
                JSON_UNESCAPED_UNICODE
            );
            exit();
        }
        $_SESSION["message"] = $message;
        go($url);
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $message = $error->getMessage();
        if ($error instanceof PDOException) {
            error_log($message);
            $message = "Dữ liệu không hợp lệ, bị trùng hoặc đang được sử dụng.";
        }
        if ($ajax) {
            header("Content-Type: application/json; charset=utf-8");
            echo json_encode(["ok" => false, "message" => $message], JSON_UNESCAPED_UNICODE);
            exit();
        }
        $_SESSION["error"] = $message;
        $_SESSION["old"] = $_POST;
        unset(
            $_SESSION["old"]["mat_khau"],
            $_SESSION["old"]["old_password"],
            $_SESSION["old"]["new_password"],
            $_SESSION["old"]["confirm_password"]
        );
        if ($action === "save") {
            $url .= "&edit=" . (int) ($_POST["id"] ?? 0);
        }
        go($url);
    }
}
