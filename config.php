<?php
// Giữ dữ liệu ngoài thư mục web. Mỗi thư mục dự án có một tệp riêng.
$home = getenv("LOCALAPPDATA") ?: getenv("HOME") ?: sys_get_temp_dir();
$folder = $home . "/WorklyHR";
$database = $folder . "/" . substr(sha1(__DIR__), 0, 12) . ".sqlite";
