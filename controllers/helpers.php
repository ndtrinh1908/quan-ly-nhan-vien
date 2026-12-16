<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function go($url)
{
    header("Location: " . $url);
    exit();
}

function token()
{
    echo '<input type="hidden" name="csrf" value="' . e($_SESSION["csrf"]) . '">';
}

function isAdmin()
{
    global $user;
    return $user && $user["vai_tro"] === "admin";
}

function validDate($value)
{
    $date = DateTime::createFromFormat("!Y-m-d", $value);
    return $date && $date->format("Y-m-d") === $value;
}

function input($name, $max = 255, $required = true)
{
    $value = trim((string) ($_POST[$name] ?? ""));
    if (($required && $value === "") || mb_strlen($value) > $max) {
        throw new RuntimeException("Kiểm tra trường " . $name . ", tối đa " . $max . " ký tự.");
    }
    return $value;
}
