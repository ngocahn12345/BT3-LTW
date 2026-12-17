<?php
/** POST -> xác thực -> kiểm tra dữ liệu -> truy vấn -> flash -> redirect. */
function requiredText(string $key, int $max = 255): string {
    $v = trim((string)($_POST[$key] ?? ''));
    if ($v === '' || mb_strlen($v) > $max) throw new DomainException('Vui lòng nhập đầy đủ thông tin, đúng độ dài cho phép.');
    return $v;
}
function dateInput(string $key): string { $v=requiredText($key,10); if(!validDate($v)) throw new DomainException('Ngày không hợp lệ.'); return $v; }
function amountInput(string $key): float {
    $v=$_POST[$key]??'';
    if(!is_numeric($v) || (float)$v<0 || (float)$v>1000000000) throw new DomainException('Số tiền phải từ 0 đến 1 tỷ đồng.');
    return (float)$v;
}
function enumInput(string $key,array $allowed): string { $v=requiredText($key); if(!in_array($v,$allowed,true)) throw new DomainException('Lựa chọn không hợp lệ.'); return $v; }
function processAction(string $action): string {
    if ($action === 'login') {
        $identity=strtolower(requiredText('username',150));
        $hash=hash('sha256',$identity.'|'.($_SERVER['REMOTE_ADDR']??''));
        if((int)query('SELECT COUNT(*) FROM login_attempts WHERE identity_hash=? AND attempted_at > DATE_SUB(NOW(),INTERVAL 15 MINUTE)',[$hash])->fetchColumn()>=8) throw new DomainException('Quá nhiều lần đăng nhập. Vui lòng thử lại sau 15 phút.');
        $u=one('SELECT * FROM employees WHERE username=? OR email=?',[$identity,$identity]);
        if(!$u || $u['status']!=='active' || !password_verify((string)($_POST['password']??''),$u['password_hash'])) {
            query('INSERT INTO login_attempts(identity_hash) VALUES (?)',[$hash]); throw new DomainException('Tài khoản hoặc mật khẩu không đúng.');
        }
        query('DELETE FROM login_attempts WHERE identity_hash=?',[$hash]);
        session_regenerate_id(true); $_SESSION['user_id']=$u['id']; $_SESSION['csrf']=bin2hex(random_bytes(32));
        audit('Đăng nhập'); return 'dashboard';
    }
    $u=requireUser();
    if($action==='logout') { $_SESSION=[]; session_regenerate_id(true); return 'login'; }
    if($action==='check_in') {
        if(date('N')>5) throw new DomainException('Chấm công áp dụng từ thứ Hai đến thứ Sáu.');
        if(one('SELECT id FROM attendance WHERE employee_id=? AND work_date=?',[$u['id'],date('Y-m-d')])) throw new DomainException('Bạn đã chấm công vào hôm nay.');
        query('INSERT INTO attendance(employee_id,work_date,check_in,status) VALUES (?,?,?,?)',[$u['id'],date('Y-m-d'),date('H:i:s'),date('H:i')>'08:15'?'late':'on_time']);
        audit('Chấm công vào'); return 'attendance';
    }
    if($action==='check_out') {
        $a=one('SELECT * FROM attendance WHERE employee_id=? AND work_date=?',[$u['id'],date('Y-m-d')]);
        if(!$a || $a['check_out']) throw new DomainException('Cần chấm công vào và chưa chấm công ra.');
        query('UPDATE attendance SET check_out=? WHERE id=?',[date('H:i:s'),$a['id']]); audit('Chấm công ra'); return 'attendance';
    }
    if($action==='request_create') {
        $type=enumInput('type',['leave','correction']); $start=dateInput('start_date'); $end=dateInput('end_date');
        if($end<$start || (strtotime($end)-strtotime($start))/86400>60) throw new DomainException('Khoảng ngày không hợp lệ, tối đa 60 ngày.');
        $in=$out=null;
        if($type==='correction') {
            $in=requiredText('correction_in',5); $out=requiredText('correction_out',5);
            if($start!==$end || $start>date('Y-m-d') || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$in) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$out) || $out<=$in) throw new DomainException('Bổ sung công cần một ngày đã qua, giờ ra sau giờ vào.');
        } elseif(workDays($start,$end)===0) throw new DomainException('Đơn nghỉ cần có ngày làm việc.');
        if(one('SELECT id FROM requests WHERE employee_id=? AND status IN ("pending","approved") AND start_date<=? AND end_date>=?',[$u['id'],$end,$start])) throw new DomainException('Đã có đơn chờ duyệt hoặc được duyệt trong khoảng ngày này.');
        query('INSERT INTO requests(employee_id,type,reason,start_date,end_date,correction_in,correction_out) VALUES (?,?,?,?,?,?,?)',[$u['id'],$type,requiredText('reason',1000),$start,$end,$in,$out]);
        audit('Tạo đơn đề xuất',$type); return 'requests';
    }
    if($action==='request_cancel') {
        $n=query('UPDATE requests SET status="cancelled" WHERE id=? AND employee_id=? AND status="pending"',[(int)($_POST['id']??0),$u['id']])->rowCount();
        if(!$n) throw new DomainException('Chỉ hủy được đơn của bạn đang chờ duyệt.'); return 'requests';
    }
    if($action==='profile') {
        $email=requiredText('email',150); if(!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Email không hợp lệ.');
        query('UPDATE employees SET email=?,phone=?,address=? WHERE id=?',[$email,requiredText('phone',20),requiredText('address',255),$u['id']]); audit('Cập nhật hồ sơ'); return 'profile';
    }
    if($action==='password') {
        if(!password_verify((string)($_POST['current_password']??''),$u['password_hash'])) throw new DomainException('Mật khẩu hiện tại không đúng.');
        $new=requiredText('new_password',72);
        if(strlen($new)<8 || $new!==($_POST['confirm_password']??'')) throw new DomainException('Mật khẩu mới ít nhất 8 ký tự và xác nhận phải khớp.');
        query('UPDATE employees SET password_hash=? WHERE id=?',[password_hash($new,PASSWORD_DEFAULT),$u['id']]); session_regenerate_id(true); audit('Đổi mật khẩu'); return 'profile';
    }
    requireAdmin();
    //xoa
    if ($action === 'employee_delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$u['id']) throw new DomainException('Không thể xóa tài khoản đang sử dụng.');
        $employee = one('SELECT id,code FROM employees WHERE id=?', [$id]);
        if (!$employee) throw new DomainException('Nhân viên không tồn tại.');
        
        // Kiểm tra xem nhân viên đã phát sinh dữ liệu lịch sử chưa
        $hasHistory = one('SELECT id FROM attendance WHERE employee_id=? 
                           UNION SELECT id FROM requests WHERE employee_id=? OR reviewer_id=? 
                           UNION SELECT id FROM payroll WHERE employee_id=? 
                           LIMIT 1', [$id, $id, $id, $id]);
                           
        if ($hasHistory) {
            // Đã có dl - Chuyển sang "Ngừng hoạt động" 
            query('UPDATE employees SET status="inactive" WHERE id=?', [$id]);
            audit('Khóa nhân viên (nghỉ việc)', $employee['code']);
            flash('Nhân viên ' . $employee['code'] . ' đã có lịch sử công/lương. Hệ thống đã tự động chuyển sang trạng thái "Ngừng hoạt động" để bảo lưu dữ liệu kế toán.');
        } else {
            // Nếu là hồ sơ mới tạo nhầm -> XÓA HẲN khỏi CSDL
            db()->beginTransaction();
            try {
                query('DELETE FROM announcements WHERE author_id=?', [$id]);
                query('UPDATE audit_logs SET employee_id=NULL WHERE employee_id=?', [$id]);
                query('DELETE FROM employees WHERE id=?', [$id]);
                db()->commit();
            } catch (Throwable $ex) {
                db()->rollBack();
                throw $ex;
            }
            audit('Xóa hoàn toàn nhân viên', $employee['code']);
            flash('Đã xóa hoàn toàn nhân viên ' . $employee['code'] . ' khỏi hệ thống.');
        }
        return 'employees';
    }
    if($action==='employee_save') {
        $id=(int)($_POST['id']??0); $email=requiredText('email',150);
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Email không hợp lệ.');
        $role=enumInput('role',['admin','user']); $status=enumInput('status',['active','inactive']);
        if($id===$u['id'] && ($role!=='admin'||$status!=='active')) throw new DomainException('Không thể tự khóa hoặc hạ quyền chính mình.');
        $birthday=dateInput('birthday'); $joined=dateInput('joined_on');
        if($birthday>=date('Y-m-d')) throw new DomainException('Ngày sinh phải trước hôm nay.');
        $deptId=(int)($_POST['department_id']??0); $posId=(int)($_POST['position_id']??0);
        if($deptId<=0 || $posId<=0) throw new DomainException('Vui lòng chọn phòng ban và chức vụ.');
        $values=[requiredText('code',20),requiredText('full_name',100),enumInput('gender',['Nam','Nữ','Khác']),$birthday,$email,requiredText('phone',20),requiredText('address'),amountInput('base_salary'),$deptId,$posId,requiredText('username',80),$role,$status,$joined];
        //ham xu ly
        if($id) {
            query('UPDATE employees SET code=?,full_name=?,gender=?,birthday=?,email=?,phone=?,address=?,base_salary=?,department_id=?,position_id=?,username=?,role=?,status=?,joined_on=? WHERE id=?',[...$values,$id]);
        } else {
            $password=requiredText('password',72); if(strlen($password)<8) throw new DomainException('Mật khẩu ít nhất 8 ký tự.');
            query('INSERT INTO employees(code,full_name,gender,birthday,email,phone,address,base_salary,department_id,position_id,username,role,status,joined_on,password_hash) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[...$values,password_hash($password,PASSWORD_DEFAULT)]);
        }
        audit('Lưu nhân viên',$values[0]); return 'employees';
    }
    //luu sua phong ban, chuc vu
    if($action==='catalog_save') {
        $kind=enumInput('kind',['departments','positions']); $id=(int)($_POST['id']??0); $name=requiredText('name',100);
        if($kind==='departments') {
            $description=trim((string)($_POST['description']??'')); if(mb_strlen($description)>500) throw new DomainException('Mô tả tối đa 500 ký tự.');
            if($id) query('UPDATE departments SET name=?,description=? WHERE id=?',[$name,$description,$id]); else query('INSERT INTO departments(name,description) VALUES (?,?)',[$name,$description]);
        } else {
            $amount=amountInput('allowance'); if($id) query('UPDATE positions SET name=?,allowance=? WHERE id=?',[$name,$amount,$id]); else query('INSERT INTO positions(name,allowance) VALUES (?,?)',[$name,$amount]);
        }
        audit('Lưu danh mục',$kind.': '.$name); return 'catalog';
    }
    if($action==='catalog_delete') {
        $kind=enumInput('kind',['departments','positions']);
        query('DELETE FROM '.$kind.' WHERE id=?',[(int)($_POST['id']??0)]); audit('Xóa danh mục',$kind); return 'catalog';
    }
    if($action==='request_review') {
        $id=(int)($_POST['id']??0); $status=enumInput('status',['approved','rejected']);
        db()->beginTransaction();
        try {
            $r=one('SELECT * FROM requests WHERE id=? FOR UPDATE',[$id]);
            if(!$r || $r['status']!=='pending') throw new DomainException('Đơn đã xử lý hoặc không tồn tại.');
            if((int)$r['employee_id']===(int)$u['id']) throw new DomainException('Không được tự duyệt đơn của mình.');
            // Mọi loại đơn được duyệt đều có thể ảnh hưởng công hưởng lương.
            // Khóa cả nghỉ phép và bổ sung công sau khi bảng lương đã chốt.
            if($status==='approved' && one('SELECT id FROM payroll WHERE employee_id=? AND month BETWEEN ? AND ? AND status="published"',[$r['employee_id'],substr($r['start_date'],0,7),substr($r['end_date'],0,7)])) {
                throw new DomainException('Khoảng ngày này đã chốt lương, không thể duyệt thay đổi công.');
            }
            if($status==='approved' && $r['type']==='correction') {
                if(one('SELECT id FROM payroll WHERE employee_id=? AND month=? AND status="published"',[$r['employee_id'],substr($r['start_date'],0,7)])) throw new DomainException('Tháng này đã chốt lương, không thể sửa công.');
                query('INSERT INTO attendance(employee_id,work_date,check_in,check_out,status) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE check_in=VALUES(check_in),check_out=VALUES(check_out),status=VALUES(status)',[$r['employee_id'],$r['start_date'],$r['correction_in'],$r['correction_out'],$r['correction_in']>'08:15:00'?'late':'on_time']);
            }
            $note=trim((string)($_POST['review_note']??'')); if(mb_strlen($note)>500) throw new DomainException('Ghi chú tối đa 500 ký tự.');
            query('UPDATE requests SET status=?,review_note=?,reviewer_id=?,reviewed_at=NOW() WHERE id=?',[$status,$note,$u['id'],$id]); audit('Xét duyệt đơn','#'.$id.' '.$status); db()->commit();
        } catch(Throwable $ex) { db()->rollBack(); throw $ex; }
        return 'requests';
    }
    if($action==='payroll_generate') {
        $month=requiredText('month',7); if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$month)) throw new DomainException('Tháng không hợp lệ.');
        $first=$month.'-01'; $last=date('Y-m-t',strtotime($first)); $standard=workDays($first,$last); $deduction=amountInput('deduction');
        db()->beginTransaction();
        try {
            foreach(rows('SELECT e.*,p.allowance FROM employees e JOIN positions p ON p.id=e.position_id WHERE e.status="active" AND e.joined_on<=?',[$last]) as $staff) {
                $existing=one('SELECT * FROM payroll WHERE employee_id=? AND month=? FOR UPDATE',[$staff['id'],$month]);
                if($existing && $existing['status']==='published') continue;
                $credits=[];
                foreach(rows('SELECT * FROM attendance WHERE employee_id=? AND work_date BETWEEN ? AND ?',[$staff['id'],$first,$last]) as $a) {
                    if($a['work_date'] >= $staff['joined_on'] && date('N',strtotime($a['work_date']))<=5) $credits[$a['work_date']]=attendanceCredit($a['check_in'],$a['check_out']);
                }
                foreach(rows('SELECT * FROM requests WHERE employee_id=? AND type="leave" AND status="approved" AND start_date<=? AND end_date>=?',[$staff['id'],$last,$first]) as $r) {
                    $start=max($first,$r['start_date'],$staff['joined_on']); $end=min($last,$r['end_date']);
                    for($d=$start;$d<=$end;$d=date('Y-m-d',strtotime($d.' +1 day'))) if(date('N',strtotime($d))<=5) $credits[$d]=1.0;
                }
                $days=array_sum($credits); $net=payrollAmount((float)$staff['base_salary'],(float)$staff['allowance'],$days,$standard,$deduction);
                query('INSERT INTO payroll(employee_id,month,base_salary,allowance,paid_days,standard_days,deduction,net_salary) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE base_salary=VALUES(base_salary),allowance=VALUES(allowance),paid_days=VALUES(paid_days),standard_days=VALUES(standard_days),deduction=VALUES(deduction),net_salary=VALUES(net_salary)',[$staff['id'],$month,$staff['base_salary'],$staff['allowance'],$days,$standard,$deduction,$net]);
            }
            audit('Tính lương',$month); db()->commit();
        } catch(Throwable $ex) { db()->rollBack(); throw $ex; }
        return 'payroll';
    }
    if($action==='payroll_publish') {
        query('UPDATE payroll SET status="published" WHERE id=? AND status="draft"',[(int)($_POST['id']??0)]); audit('Chốt lương','#'.(int)($_POST['id']??0)); return 'payroll';
    }
    if($action==='announcement') {
        query('INSERT INTO announcements(title,content,author_id) VALUES (?,?,?)',[requiredText('title',150),requiredText('content',5000),$u['id']]); audit('Đăng thông báo'); return 'announcements';
    }
    throw new DomainException('Thao tác không hợp lệ.');
}
