<?php
$month=(string)($_GET['month']??date('Y-m')); if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$month)) $month=date('Y-m');
$sql='SELECT e.code,e.full_name,d.name department,a.work_date,a.check_in,a.check_out,a.status FROM attendance a JOIN employees e ON e.id=a.employee_id JOIN departments d ON d.id=e.department_id WHERE a.work_date LIKE ?'; $params=[$month.'%'];
if((int)($_GET['department']??0)) { $sql.=' AND e.department_id=?'; $params[]=(int)$_GET['department']; }
if(trim((string)($_GET['q']??''))!=='') { $sql.=' AND (e.full_name LIKE ? OR e.code LIKE ?)'; $params[]='%'.trim($_GET['q']).'%'; $params[]='%'.trim($_GET['q']).'%'; }
header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="cham-cong-'.$month.'.csv"');
$out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF"); fputcsv($out,['Mã NV','Họ tên','Phòng ban','Ngày','Giờ vào','Giờ ra','Trạng thái']);
foreach(rows($sql.' ORDER BY a.work_date DESC,e.code',$params) as $row) {
    $safe=array_map(function($v) { $v=(string)($v??''); return preg_match('/^[=+@\-\t\r]/',$v)?"'".$v:$v; },array_values($row)); fputcsv($out,$safe);
}
fclose($out);
