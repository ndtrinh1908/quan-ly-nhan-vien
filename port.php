<?php
if (PHP_SAPI !== "cli") exit;
if (isset($argv[1])) {
    $port = (int) $argv[1];
    for ($i = 0; $i < 80; $i++) {
        usleep(100000);
        $html = @file_get_contents("http://127.0.0.1:$port/index.php?page=public");
        if ($html && str_contains($html, "Workly")) {
            exec("start \"\" http://127.0.0.1:$port/");
            break;
        }
    }
    exit;
}
for ($port = 8080; $port < 8180; $port++) {
    $socket = @stream_socket_server("tcp://127.0.0.1:$port");
    if ($socket) {
        fclose($socket);
        echo $port;
        break;
    }
}
