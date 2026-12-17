<?php
require_once __DIR__.'/../includes/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); exit('Chỉ chấp nhận POST.'); }
//kiem tra ma bao mat chong tan cong gia mao csrf
if(!hash_equals(csrf(),(string)($_POST['csrf']??''))) { http_response_code(403); exit('Phiên biểu mẫu đã hết hạn. Hãy tải lại trang.'); }
require_once __DIR__.'/../includes/handlers/actions.php';
$action=(string)($_POST['action']??'');
$back=(string)($_POST['back']??'dashboard');
if(!in_array($back,['login','dashboard','attendance','requests','profile','employees','catalog','payroll','announcements'],true)) $back='dashboard';
try {
    $page=processAction($action); 
    if(!isset($_SESSION['flash'])) {
        flash($action==='logout'?'Đã đăng xuất.':'Thao tác thành công.');
    }
} catch(DomainException $ex) { flash($ex->getMessage(),'error'); $page=$back;
} catch(PDOException $ex) {
    error_log($ex->getMessage()); flash($ex->getCode()==='23000'?'Dữ liệu trùng hoặc đang được sử dụng. Vui lòng kiểm tra lại.':'Chưa thể lưu dữ liệu. Vui lòng thử lại.','error'); $page=$back;
} catch(Throwable $ex) { error_log($ex->getMessage()); flash('Không thể thực hiện thao tác. Vui lòng thử lại.','error'); $page=$back; }
redirect('index.php?page='.$page);
