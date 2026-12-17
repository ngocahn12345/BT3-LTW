<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Ho_Chi_Minh');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; img-src 'self' data: https:; frame-src 'self' https://www.openstreetmap.org https://*.openstreetmap.org https://www.google.com https://maps.google.com https://*.google.com; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/domain.php';
set_exception_handler(function(Throwable $exception): void {
    error_log($exception->getMessage());
    http_response_code(503);
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><title>Chưa thể tải dữ liệu</title><p>Chưa thể tải dữ liệu. Vui lòng kiểm tra MySQL và chạy database/install.php theo README.</p></html>';
});
function e($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
function money($amount): string { return number_format((float)$amount, 0, ',', '.') . ' ₫'; }
function redirect(string $to): never { header('Location: ' . $to); exit; }
function user(): ?array {
    return isset($_SESSION['user_id']) ? one('SELECT e.*, d.name department_name, p.name position_name, p.allowance FROM employees e JOIN departments d ON d.id=e.department_id JOIN positions p ON p.id=e.position_id WHERE e.id=? AND e.status="active"', [$_SESSION['user_id']]) : null;
}
function requireUser(): array { $u = user(); if (!$u) redirect('index.php?page=login'); return $u; }
function requireAdmin(): array { $u = requireUser(); if ($u['role'] !== 'admin') { http_response_code(403); exit('Bạn không có quyền quản trị.'); } return $u; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrfField(): void { echo '<input type="hidden" name="csrf" value="' . e(csrf()) . '">'; }
function flash(string $message, string $type = 'success'): void { $_SESSION['flash'] = [$message, $type]; }
function audit(string $action, string $detail = ''): void { query('INSERT INTO audit_logs (employee_id,action,detail) VALUES (?,?,?)', [$_SESSION['user_id'] ?? null, $action, $detail]); }
function badge(string $status): string {
    $labels = ['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Từ chối','cancelled'=>'Đã hủy','active'=>'Đang làm việc','inactive'=>'Ngừng hoạt động','draft'=>'Bản nháp','published'=>'Đã chốt','on_time'=>'Đúng giờ','late'=>'Đi muộn'];
    return '<span class="badge ' . e($status) . '">' . e($labels[$status] ?? $status) . '</span>';
}
