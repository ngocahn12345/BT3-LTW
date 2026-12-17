<?php
/** Đổi đúng hai tài khoản demo theo yêu cầu, giữ toàn bộ dữ liệu nhân sự. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/db.php';
db()->beginTransaction();
try {
    foreach ([['NV001', 'admin', 'admin123', 'admin'], ['NV002', 'user1', 'user123', 'user']] as [$code, $name, $password, $role]) {
        $employee = one('SELECT id FROM employees WHERE code=?', [$code]);
        if (!$employee) throw new RuntimeException("Không tìm thấy nhân viên demo $code");
        query('UPDATE employees SET username=?, password_hash=?, role=?, status="active" WHERE id=?', [
            $name, password_hash($password, PASSWORD_DEFAULT), $role, $employee['id'],
        ]);
    }
    db()->commit();
    echo "Đã cập nhật admin/admin123 và user1/user123.\n";
} catch (Throwable $exception) {
    db()->rollBack();
    throw $exception;
}
