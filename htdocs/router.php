<?php
// Chỉ public/ được phục vụ trực tiếp, không lộ config và mã nguồn nội bộ.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$public = realpath(__DIR__ . '/public');
$file = realpath($public . $path);
if ($file && str_starts_with($file, $public . DIRECTORY_SEPARATOR) && is_file($file) && pathinfo($file, PATHINFO_EXTENSION) !== 'php') {
    $types = ['css'=>'text/css','js'=>'application/javascript','png'=>'image/png','jpg'=>'image/jpeg','svg'=>'image/svg+xml','woff2'=>'font/woff2','ttf'=>'font/ttf'];
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    if (!isset($types[$ext])) { http_response_code(404); exit; }
    header('Content-Type: ' . $types[$ext]); readfile($file); return true;
}
if (in_array($path, ['/', '/index.php'], true)) { require __DIR__ . '/public/index.php'; return true; }
if ($path === '/action.php') { require __DIR__ . '/public/action.php'; return true; }
http_response_code(404); echo 'Không tìm thấy trang.';
