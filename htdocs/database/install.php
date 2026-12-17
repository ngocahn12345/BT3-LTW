<?php
// Chỉ cài đặt từ terminal, không mở bộ cài trên web.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('Asia/Ho_Chi_Minh');
$c = require __DIR__ . '/../includes/config.php';
if (!preg_match('/^[a-zA-Z0-9_]+$/', $c['database'])) exit('Invalid database name');
$pdo = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['username'], $c['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$c['database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$c['database']}`");
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
if ($pdo->query('SELECT COUNT(*) FROM employees')->fetchColumn()) exit("Schema OK. Dữ liệu đã có, không ghi đè.\n");
$pdo->beginTransaction();
try {
    $pdo->exec("INSERT INTO departments(name,description) VALUES ('Nhân sự','Quản trị nhân lực và vận hành'),('Công nghệ','Phát triển sản phẩm số'),('Kinh doanh','Phát triển khách hàng'),('Tài chính','Kế toán và tài chính')");
    $pdo->exec("INSERT INTO positions(name,allowance) VALUES ('Trưởng phòng',2000000),('Chuyên viên',1000000),('Nhân viên',500000)");
    $staff = [
        ['NV001','Nguyễn Thị Ngọc Anh','Nữ','ngocanh@donghanh.test',1,1,'admin','admin',22000000],
        ['NV002','Nguyễn Minh Anh','Nữ','anh@donghanh.test',2,2,'user1','user',16000000],
        ['NV003','Trần Hoàng Nam','Nam','nam@donghanh.test',2,3,'hoangnam','user',14000000],
        ['NV004','Lê Thu Hà','Nữ','ha@donghanh.test',3,2,'thuha','user',15000000],
        ['NV005','Phạm Đức Minh','Nam','minh@donghanh.test',4,2,'ducminh','user',17000000],
        ['NV006','Võ Ngọc Linh','Nữ','linh@donghanh.test',1,3,'ngoclinh','user',12000000],
    ];
    $stmt=$pdo->prepare('INSERT INTO employees(code,full_name,gender,email,department_id,position_id,username,role,base_salary,password_hash,birthday,phone,address,joined_on) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    foreach($staff as $s) $stmt->execute([...$s,password_hash($s[7]==='admin'?'admin123':'user123',PASSWORD_DEFAULT),'2000-05-15','0901234567','Thành phố Hồ Chí Minh','2025-01-06']);
    $attendance=$pdo->prepare('INSERT INTO attendance(employee_id,work_date,check_in,check_out,status) VALUES (?,?,?,?,?)');
    for($i=1;$i<=6;$i++) for($n=1;$n<=12;$n++) {
        $d=date('Y-m-d',strtotime("-$n days"));
        if(date('N',strtotime($d))>5) continue;
        $attendance->execute([$i,$d,$n===3?'08:35:00':'08:00:00','17:05:00',$n===3?'late':'on_time']);
    }
    $request=$pdo->prepare('INSERT INTO requests(employee_id,type,reason,start_date,end_date) VALUES (?,?,?,?,?)');
    $request->execute([2,'leave','Nghỉ phép giải quyết công việc gia đình.',date('Y-m-d',strtotime('+2 days')),date('Y-m-d',strtotime('+2 days'))]);
    $request->execute([4,'leave','Khám sức khỏe định kỳ.',date('Y-m-d',strtotime('+5 days')),date('Y-m-d',strtotime('+5 days'))]);
    $pdo->exec("INSERT INTO announcements(title,content,author_id) VALUES ('Chào mừng đến với Đồng Hành','Chấm công khi bắt đầu và kết thúc ngày làm việc. Nếu quên chấm công, hãy gửi đơn bổ sung để quản lý xét duyệt.',1),('Quy trình nghỉ phép','Gửi đơn trước ngày nghỉ. Theo dõi kết quả và ghi chú của người duyệt trong mục Đơn đề xuất.',1)");
    $pdo->commit(); echo "Cài đặt thành công. Admin: admin / admin123; nhân viên: user1 / user123\n";
} catch(Throwable $ex) { $pdo->rollBack(); throw $ex; }
