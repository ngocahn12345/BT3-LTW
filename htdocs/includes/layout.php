<?php
/** Thành phần dùng chung; dữ liệu động luôn đi qua e(). */
function icon(string $name): string {
    $paths = [
        'dashboard'=>'<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'employees'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.87M16 3a4 4 0 0 1 0 8"/><circle cx="9" cy="7" r="4"/>',
        'catalog'=>'<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h1m4 0h1M9 11h1m4 0h1M9 15h1m4 0h1M10 21v-3h4v3"/>',
        'attendance'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'requests'=>'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h5"/>',
        'payroll'=>'<rect x="2" y="5" width="20" height="15" rx="2"/><path d="M2 10h20m-5 5h1M6 5V3h12v2"/>',
        'announcements'=>'<path d="m3 11 18-6v14L3 13v-2zm4 3 2 6h3l-2-5M21 9l2 1v4l-2 1"/>',
        'profile'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
        'audit'=>'<path d="M3 12a9 9 0 1 0 2.7-6.4M3 3v6h6m3-2v5l3 2"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'arrow'=>'<path d="M5 12h14m-5-5 5 5-5 5"/>',
        'logout'=>'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 14 5-5-5-5M21 12H9"/>',
        'search'=>'<circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5"/>',
        'edit'=>'<path d="m16 3 5 5-13 13H3v-5zM14 5l5 5"/>',
        'trash'=>'<path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/>',
        'close'=>'<path d="m6 6 12 12M6 18 18 6"/>',
        'check'=>'<path d="m5 12 4 4L19 6"/>',
        'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
        'download'=>'<path d="M12 3v12m-4-4 4 4 4-4M4 16v5h16v-5"/>',
        'home'=>'<path d="m3 10 9-7 9 7v11h-6v-7H9v7H3z"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name]??$paths['dashboard']).'</svg>';
}
function brand(): void { ?>
<a class="brand" href="index.php" aria-label="Đồng Hành — trang chủ"><svg class="brand-symbol" viewBox="0 0 36 36" fill="none" aria-hidden="true"><path d="M4 11h8v18H4zm10-5h8v23h-8zm10 9h8v14h-8z" fill="currentColor"/><path d="M4 33h28" stroke="currentColor" stroke-width="2"/></svg><span>Đồng Hành<small>Quản lý nhân sự</small></span></a>
<?php }
function head(string $title,string $class=''): void { ?>
<!DOCTYPE html><html lang="vi"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> · Đồng Hành</title>
<link rel="icon" href="favicon.svg" type="image/svg+xml">
<link rel="preload" href="fonts/be-vietnam-regular.ttf" as="font" type="font/ttf" crossorigin>
<link rel="stylesheet" href="css/style.css?v=2"><script src="js/app.js?v=2" defer></script>
</head><body class="<?= e($class) ?>"><a class="skip-link" href="#main-content">Đến nội dung chính</a>
<?php }
function notice(): void {
    if(!isset($_SESSION['flash'])) return;
    [$message,$type]=$_SESSION['flash']; unset($_SESSION['flash']);
    echo '<div class="notice '.e($type).'" role="'.($type==='error'?'alert':'status').'">'.icon($type==='error'?'close':'check').'<span>'.e($message).'</span></div>';
}
funtion formStart(string $action,string $back): void {
    echo '<form method="post" action="action.php">'; csrfField();
    echo '<input type="hidden" name="action" value="'.e($action).'"><input type="hidden" name="back" value="'.e($back).'">';
}c
function input(string $label,string $name,$value='',string $type='text',bool $required=true): void { ?>
<label><?= e($label) ?><?= $required?'<span class="required-mark" aria-hidden="true"> *</span>':'' ?><input name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e($value) ?>" <?= $required?'required':'' ?> <?= $type==='number'?'min="0" max="1000000000" step="1"':'' ?> <?= $name==='username'?'autocomplete="username"':'' ?>></label>
<?php }
function options(string $label,string $name,array $items,$selected='',string $placeholder='',bool $required=false): void { ?>
<label><?= e($label) ?><?= $required?'<span class="required-mark" aria-hidden="true"> *</span>':'' ?><select name="<?= e($name) ?>" <?= $required?'required':'' ?>><?php if($placeholder!==''): ?><option value="" <?= (string)$selected===''?'selected':'' ?> disabled><?= e($placeholder) ?></option><?php endif; ?><?php foreach($items as $id=>$text): ?><option value="<?= e($id) ?>" <?= (string)$id===(string)$selected?'selected':'' ?>><?= e($text) ?></option><?php endforeach; ?></select></label>
<?php }
function initials(string $name): string {
    $words=preg_split('/\s+/',trim($name));
    return mb_substr($words[count($words)-2]??'',0,1).mb_substr(end($words),0,1);
}
function avatar(array $person,string $class=''): void { ?>
<span class="avatar avatar-<?= (int)($person['id']??0)%4 ?> <?= e($class) ?>"><?= e(initials($person['full_name'])) ?></span>
<?php }
function pageStart(array $u,string $page,string $title): void {
    head($title,'application'); $admin=$u['role']==='admin';
    $nav=['dashboard'=>'Tổng quan','attendance'=>'Chấm công','requests'=>'Đơn đề xuất','payroll'=>'Bảng lương','announcements'=>'Thông báo','profile'=>'Hồ sơ cá nhân'];
    if($admin) $nav=['dashboard'=>'Tổng quan','employees'=>'Nhân viên','catalog'=>'Phòng ban & chức vụ','attendance'=>'Chấm công','requests'=>'Duyệt đề xuất','payroll'=>'Quản lý lương','announcements'=>'Thông báo','audit'=>'Nhật ký','profile'=>'Hồ sơ cá nhân'];
    $descriptions=['dashboard'=>'Nắm bắt công việc và những cập nhật mới nhất.','employees'=>'Quản lý hồ sơ, tài khoản và thông tin công việc.','catalog'=>'Tổ chức đội ngũ và chính sách phụ cấp chức vụ.','attendance'=>'Ghi nhận thời gian, đối chiếu từng ngày làm việc.','requests'=>'Theo dõi và xử lý các đề xuất của đội ngũ.','payroll'=>'Tổng hợp ngày công, đối chiếu và chốt lương tháng.','announcements'=>'Kết nối đội ngũ bằng những thông tin chung.','audit'=>'Theo dõi lịch sử hoạt động trong hệ thống.','profile'=>'Thông tin cá nhân và bảo mật tài khoản.']; ?>
<aside class="sidebar" id="navigation">
<div class="sidebar-brand"><?php brand(); ?></div>
<div class="workspace-label"><span class="workspace-dot"></span><?= $admin?'Không gian quản trị':'Không gian nhân viên' ?></div>
<nav aria-label="Điều hướng chính"><?php foreach($nav as $key=>$text): ?>
<?php if($key==='announcements'): ?><p class="nav-group-label">Cá nhân & hệ thống</p><?php endif; ?>
<a href="index.php?page=<?= $key ?>" class="<?= $key===$page?'selected':'' ?>" <?= $key===$page?'aria-current="page"':'' ?>><?= icon($key) ?><span><?= e($text) ?></span></a>
<?php endforeach; ?></nav>
<div class="sidebar-account"><?php avatar($u); ?><div><strong><?= e($u['full_name']) ?></strong><small><?= $admin?'Quản trị viên':e($u['position_name']) ?></small></div></div>
</aside>
<button class="nav-scrim" aria-label="Đóng menu" tabindex="-1" hidden></button>
<div class="workspace"><header class="topbar">
<div class="topbar-left"><button class="menu-button icon-button" aria-controls="navigation" aria-expanded="false" aria-label="Mở menu"><?= icon('menu') ?></button><span>Không gian làm việc <span class="breadcrumb-separator">/</span> <strong><?= e($title) ?></strong></span></div>
<div class="topbar-actions"><span class="today-label"><?= date('d/m/Y') ?></span><a class="icon-button" href="index.php?page=announcements" aria-label="Thông báo"><?= icon('announcements') ?></a><span class="topbar-avatar"><?php avatar($u); ?></span><?php formStart('logout',$page); ?><button class="logout-button" aria-label="Đăng xuất"><?= icon('logout') ?><span>Đăng xuất</span></button></form></div>
</header><main class="sheet" id="main-content"><header class="page-title"><div><h1><?= e($title) ?></h1><p><?= e($descriptions[$page]??'') ?></p></div><span class="role-label"><?= $admin?'Quản trị viên':e($u['code']) ?></span></header><?php notice();
}
function pageEnd(): void { echo '</main><footer class="app-footer"><span>Đồng Hành · Quản lý nhân sự</span><span>Rõ thông tin. Trọn ngày làm việc.</span></footer></div></body></html>'; }
function emptyRow(int $columns,string $text='Chưa có dữ liệu trong bộ lọc này.'): void { echo '<tr><td class="empty" colspan="'.$columns.'">'.e($text).'</td></tr>'; }
function modalStart(string $id,string $title,bool $open=false): void { ?>
<dialog class="form-dialog" id="<?= e($id) ?>" aria-labelledby="<?= e($id) ?>-title" <?= $open?'data-auto-open':'' ?>>
<div class="modal-header"><div><h2 id="<?= e($id) ?>-title"><?= e($title) ?></h2><p>Điền thông tin bên dưới để lưu vào hệ thống.</p></div><button type="button" class="icon-button" data-close-dialog aria-label="Đóng biểu mẫu"><?= icon('close') ?></button></div><div class="modal-body">
<?php }
function modalEnd(): void { echo '</div></dialog>'; }
