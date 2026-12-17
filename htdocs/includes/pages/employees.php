<?php

$edit = isset($_GET['edit']) ? one('SELECT * FROM employees WHERE id=?', [(int)$_GET['edit']]) : null;
$departments = array_column(rows('SELECT * FROM departments ORDER BY name'), 'name', 'id');
$positions = array_column(rows('SELECT * FROM positions ORDER BY name'), 'name', 'id');
$q = trim((string)($_GET['q'] ?? ''));
$department = (int)($_GET['department'] ?? 0);
$status = (string)($_GET['status'] ?? '');
$sort = (string)($_GET['sort'] ?? 'code');
$direction = ($_GET['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$sortColumns = ['code'=>'e.code', 'name'=>'e.full_name', 'department'=>'d.name', 'salary'=>'e.base_salary'];
if (!isset($sortColumns[$sort])) $sort = 'code';
$where = ' WHERE 1=1';
$params = [];
if ($q !== '') { $where .= ' AND (e.full_name LIKE ? OR e.code LIKE ? OR e.email LIKE ?)'; $params = ['%'.$q.'%', '%'.$q.'%', '%'.$q.'%']; }
if ($department) { $where .= ' AND e.department_id=?'; $params[] = $department; }
if (in_array($status, ['active','inactive'], true)) { $where .= ' AND e.status=?'; $params[] = $status; }
$from = ' FROM employees e JOIN departments d ON d.id=e.department_id JOIN positions p ON p.id=e.position_id';
$total = (int)query('SELECT COUNT(*)'.$from.$where, $params)->fetchColumn();
$pageSize = 10;
$totalPages = max(1, (int)ceil($total/$pageSize));
$currentPage = max(1, min($totalPages, (int)($_GET['p'] ?? 1)));
$offset = ($currentPage-1)*$pageSize;
$staff = rows('SELECT e.*,d.name department,p.name position'.$from.$where.' ORDER BY '.$sortColumns[$sort].' '.strtoupper($direction).' LIMIT '.$pageSize.' OFFSET '.$offset, $params);
$baseFilters = ['page'=>'employees','q'=>$q,'department'=>$department,'status'=>$status,'sort'=>$sort,'direction'=>$direction];
$employeeUrl = fn(array $extra) => 'index.php?'.http_build_query(array_merge($baseFilters,$extra));
$activeCount = (int)query('SELECT COUNT(*) FROM employees WHERE status="active"')->fetchColumn();
?>
<div class="module-summary"><div><strong><?= $total ?></strong><span>Nhân viên trong danh sách</span></div><div><strong><?= $activeCount ?></strong><span>Đang làm việc</span></div><div><strong><?= count($departments) ?></strong><span>Phòng ban</span></div><button class="button" type="button" data-open-dialog="employee-dialog-new"><?= icon('plus') ?> Thêm nhân viên</button></div>
<section class="panel employee-panel">
    <div class="module-header"><div><h2>Danh sách nhân viên</h2><p>Hồ sơ và tài khoản của đội ngũ Đồng Hành.</p></div><span class="record-count"><?= $total ?> nhân viên</span></div>
    <form class="filters" method="get">
        <input type="hidden" name="page" value="employees">
        <label class="search-label">Tìm kiếm<div class="search-input"><?= icon('search') ?><input name="q" type="search" value="<?= e($q) ?>" placeholder="Tìm theo tên, mã hoặc email"></div></label>
        <?php options('Phòng ban','department',[0=>'Tất cả phòng ban']+$departments,$department); options('Trạng thái','status',[''=>'Tất cả trạng thái','active'=>'Đang làm việc','inactive'=>'Ngừng hoạt động'],$status); ?>
        <button class="button secondary">Lọc dữ liệu</button><a class="reset-filter" href="index.php?page=employees">Xóa lọc</a>
    </form>
    <div class="table-wrap" tabindex="0" aria-label="Bảng nhân viên, có thể cuộn ngang">
        <table><thead><tr>
            <th aria-sort="<?= $sort==='name'?($direction==='asc'?'ascending':'descending'):'none' ?>"><a href="<?= e($employeeUrl(['sort'=>'name','direction'=>$sort==='name'&&$direction==='asc'?'desc':'asc','p'=>1])) ?>">Nhân viên ↕</a></th>
            <th><a href="<?= e($employeeUrl(['sort'=>'department','direction'=>$sort==='department'&&$direction==='asc'?'desc':'asc','p'=>1])) ?>">Phòng ban / Chức vụ ↕</a></th>
            <th>Liên hệ</th><th class="num" aria-sort="<?= $sort==='salary'?($direction==='asc'?'ascending':'descending'):'none' ?>"><a href="<?= e($employeeUrl(['sort'=>'salary','direction'=>$sort==='salary'&&$direction==='asc'?'desc':'asc','p'=>1])) ?>">Lương cơ bản ↕</a></th><th>Trạng thái</th><th class="actions-heading">Thao tác</th>
        </tr></thead><tbody>
        <?php foreach ($staff as $s): ?>
            <tr><td><div class="person-cell"><?php avatar($s); ?><div><strong><?= e($s['full_name']) ?></strong><small><?= e($s['code']) ?> · <?= $s['role']==='admin'?'Admin':'Nhân viên' ?></small></div></div></td>
            <td><?= e($s['department']) ?><small><?= e($s['position']) ?></small></td><td><?= e($s['email']) ?><small><?= e($s['phone']) ?></small></td><td class="num"><?= money($s['base_salary']) ?></td><td><?= badge($s['status']) ?></td>
            <td><div class="row-actions"><a class="row-action" href="index.php?page=employees&amp;edit=<?= $s['id'] ?>" aria-label="Sửa <?= e($s['full_name']) ?>"><?= icon('edit') ?><span>Sửa</span></a><?php if((int)$s['id']!==(int)$u['id']): formStart('employee_delete','employees'); ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="row-action danger" data-confirm="Xóa nhân viên này? Nhân viên đã có lịch sử chỉ có thể khóa tài khoản."><?= icon('trash') ?><span>Xóa</span></button></form><?php endif; ?></div></td></tr>
        <?php endforeach; if (!$staff) emptyRow(6,'Không tìm thấy nhân viên. Hãy thử thay đổi bộ lọc.'); ?>
        </tbody></table>
    </div>
    <div class="pagination"><p>Hiển thị <?= $total?$offset+1:0 ?>–<?= min($offset+$pageSize,$total) ?> trong <?= $total ?> nhân viên</p><nav aria-label="Phân trang nhân viên"><a class="page-link <?= $currentPage===1?'disabled':'' ?>" href="<?= e($employeeUrl(['p'=>max(1,$currentPage-1)])) ?>" <?= $currentPage===1?'aria-disabled="true" tabindex="-1"':'' ?>>Trước</a><?php for($n=1;$n<=$totalPages;$n++): ?><a class="page-link <?= $n===$currentPage?'current':'' ?>" href="<?= e($employeeUrl(['p'=>$n])) ?>" <?= $n===$currentPage?'aria-current="page"':'' ?>><?= $n ?></a><?php endfor; ?><a class="page-link <?= $currentPage===$totalPages?'disabled':'' ?>" href="<?= e($employeeUrl(['p'=>min($totalPages,$currentPage+1)])) ?>" <?= $currentPage===$totalPages?'aria-disabled="true" tabindex="-1"':'' ?>>Sau</a></nav></div>
</section>
<p class="page-hint">Nhân viên đã có lịch sử chấm công, đề xuất hoặc lương được giữ lại. Chọn “Ngừng hoạt động” trong form sửa để khóa tài khoản.</p>

<?php modalStart('employee-dialog-new','Thêm nhân viên mới',false); formStart('employee_save','employees'); ?>
<input type="hidden" name="id" value="0">
<fieldset><legend>Thông tin cá nhân</legend><div class="form-grid">
<?php input('Mã nhân viên','code',''); input('Họ và tên','full_name',''); options('Giới tính','gender',['Nam'=>'Nam','Nữ'=>'Nữ','Khác'=>'Khác'],'','-- Chọn giới tính --',true); input('Ngày sinh','birthday','','date'); input('Email','email','','email'); input('Điện thoại','phone','','tel'); input('Địa chỉ','address',''); ?>
</div></fieldset><fieldset><legend>Thông tin công việc</legend><div class="form-grid">
<?php options('Phòng ban','department_id',$departments,'','-- Chọn phòng ban --',true); options('Chức vụ','position_id',$positions,'','-- Chọn chức vụ --',true); input('Lương cơ bản (₫)','base_salary','','number'); input('Ngày vào làm','joined_on','','date'); ?>
</div></fieldset><fieldset><legend>Tài khoản & phân quyền</legend><div class="form-grid">
<?php input('Tên đăng nhập','username',''); options('Vai trò','role',['user'=>'Nhân viên','admin'=>'Quản trị viên'],'user','',true); options('Trạng thái','status',['active'=>'Đang làm việc','inactive'=>'Ngừng hoạt động'],'active','',true); input('Mật khẩu ban đầu (từ 8 ký tự)','password','','password'); ?>
</div></fieldset><div class="modal-footer"><button class="button secondary" type="button" data-close-dialog>Hủy bỏ</button><button class="button"><?= icon('check') ?> Lưu nhân viên</button></div></form>
<?php modalEnd(); ?>

<?php if ($edit): modalStart('employee-dialog-edit','Chỉnh sửa nhân viên',true); formStart('employee_save','employees'); ?>
<input type="hidden" name="id" value="<?= e($edit['id']) ?>">
<fieldset><legend>Thông tin cá nhân</legend><div class="form-grid">
<?php input('Mã nhân viên','code',$edit['code']); input('Họ và tên','full_name',$edit['full_name']); options('Giới tính','gender',['Nam'=>'Nam','Nữ'=>'Nữ','Khác'=>'Khác'],$edit['gender'],'',true); input('Ngày sinh','birthday',$edit['birthday'],'date'); input('Email','email',$edit['email'],'email'); input('Điện thoại','phone',$edit['phone'],'tel'); input('Địa chỉ','address',$edit['address']); ?>
</div></fieldset><fieldset><legend>Thông tin công việc</legend><div class="form-grid">
<?php options('Phòng ban','department_id',$departments,$edit['department_id'],'',true); options('Chức vụ','position_id',$positions,$edit['position_id'],'',true); input('Lương cơ bản (₫)','base_salary',$edit['base_salary'],'number'); input('Ngày vào làm','joined_on',$edit['joined_on'],'date'); ?>
</div></fieldset><fieldset><legend>Tài khoản & phân quyền</legend><div class="form-grid">
<?php input('Tên đăng nhập','username',$edit['username']); options('Vai trò','role',['user'=>'Nhân viên','admin'=>'Quản trị viên'],$edit['role']); options('Trạng thái','status',['active'=>'Đang làm việc','inactive'=>'Ngừng hoạt động'],$edit['status']); ?>
</div></fieldset><div class="modal-footer"><a class="button secondary" href="<?= e($employeeUrl(['edit'=>null])) ?>" data-close-dialog>Hủy bỏ</a><button class="button"><?= icon('check') ?> Lưu nhân viên</button></div></form>
<?php modalEnd(); endif; ?>
