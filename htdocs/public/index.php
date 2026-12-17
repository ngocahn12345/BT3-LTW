<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/layout.php';
$page=(string)($_GET['page']??'home');
if($page==='home') { require __DIR__.'/../includes/landing.php'; exit; }
if($page==='login') {
    if(user()) redirect('index.php?page=dashboard');
    require __DIR__.'/../includes/login.php'; exit;
}
$u=requireUser();
$titles=['dashboard'=>'Tổng quan','employees'=>'Nhân viên','catalog'=>'Phòng ban & chức vụ','attendance'=>'Chấm công','requests'=>'Đơn đề xuất','payroll'=>'Bảng lương','profile'=>'Hồ sơ cá nhân','announcements'=>'Thông báo','audit'=>'Nhật ký thao tác'];
if(!isset($titles[$page])) { http_response_code(404); exit('Không tìm thấy trang.'); }
if(in_array($page,['employees','catalog','audit'],true)) requireAdmin();
try {
    if($page==='attendance' && isset($_GET['export'])) { requireAdmin(); require __DIR__.'/../includes/export.php'; exit; }
    pageStart($u,$page,$titles[$page]);
    require __DIR__.'/../includes/pages/'.$page.'.php';
    pageEnd();
} catch(PDOException $ex) { error_log($ex->getMessage()); http_response_code(503); echo '<p class="notice error">Không thể kết nối dữ liệu. Hãy kiểm tra MySQL và chạy database/install.php theo README.</p>'; }
