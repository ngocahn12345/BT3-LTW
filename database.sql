CREATE DATABASE IF NOT EXISTS `nhansu_bt3` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `nhansu_bt3`;

CREATE TABLE IF NOT EXISTS departments (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, description VARCHAR(500) NOT NULL DEFAULT ''
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS positions (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, allowance DECIMAL(14,0) NOT NULL DEFAULT 0
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS employees (
 id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(20) NOT NULL UNIQUE, full_name VARCHAR(100) NOT NULL,
 gender ENUM('Nam','Nữ','Khác') NOT NULL DEFAULT 'Khác', birthday DATE NULL, email VARCHAR(150) NOT NULL UNIQUE,
 phone VARCHAR(20) NOT NULL DEFAULT '', address VARCHAR(255) NOT NULL DEFAULT '', base_salary DECIMAL(14,0) NOT NULL DEFAULT 0,
 department_id INT NOT NULL, position_id INT NOT NULL, username VARCHAR(80) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
 role ENUM('user','admin') NOT NULL DEFAULT 'user', status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 joined_on DATE NOT NULL, FOREIGN KEY(department_id) REFERENCES departments(id), FOREIGN KEY(position_id) REFERENCES positions(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS attendance (
 id INT AUTO_INCREMENT PRIMARY KEY, employee_id INT NOT NULL, work_date DATE NOT NULL, check_in TIME NOT NULL, check_out TIME NULL,
 status ENUM('on_time','late') NOT NULL DEFAULT 'on_time', UNIQUE KEY employee_day(employee_id,work_date),
 FOREIGN KEY(employee_id) REFERENCES employees(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS requests (
 id INT AUTO_INCREMENT PRIMARY KEY, employee_id INT NOT NULL, type ENUM('leave','correction') NOT NULL,
 reason VARCHAR(1000) NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL,
 correction_in TIME NULL, correction_out TIME NULL, status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
 review_note VARCHAR(500) NOT NULL DEFAULT '', reviewer_id INT NULL, reviewed_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(employee_id) REFERENCES employees(id), FOREIGN KEY(reviewer_id) REFERENCES employees(id), INDEX(status,start_date)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS payroll (
 id INT AUTO_INCREMENT PRIMARY KEY, employee_id INT NOT NULL, month CHAR(7) NOT NULL,
 base_salary DECIMAL(14,0) NOT NULL, allowance DECIMAL(14,0) NOT NULL, paid_days DECIMAL(5,1) NOT NULL,
 standard_days INT NOT NULL, deduction DECIMAL(14,0) NOT NULL DEFAULT 0, net_salary DECIMAL(14,0) NOT NULL,
 status ENUM('draft','published') NOT NULL DEFAULT 'draft', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY employee_month(employee_id,month), FOREIGN KEY(employee_id) REFERENCES employees(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS announcements (
 id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(150) NOT NULL, content TEXT NOT NULL, author_id INT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(author_id) REFERENCES employees(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS audit_logs (
 id INT AUTO_INCREMENT PRIMARY KEY, employee_id INT NULL, action VARCHAR(100) NOT NULL, detail VARCHAR(500) NOT NULL DEFAULT '',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(employee_id) REFERENCES employees(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS login_attempts (
 id INT AUTO_INCREMENT PRIMARY KEY, identity_hash CHAR(64) NOT NULL, attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX(identity_hash,attempted_at)
) ENGINE=InnoDB;


INSERT INTO departments(name,description) VALUES
('Nhân sự','Quản trị nhân lực và vận hành'),
('Công nghệ','Phát triển sản phẩm số'),
('Kinh doanh','Phát triển khách hàng'),
('Tài chính','Kế toán và tài chính');

INSERT INTO positions(name,allowance) VALUES
('Trưởng phòng',2000000),
('Chuyên viên',1000000),
('Nhân viên',500000);

INSERT INTO employees(code,full_name,gender,email,department_id,position_id,username,role,base_salary,password_hash,birthday,phone,address,joined_on) VALUES
('NV001','Nguyễn Thị Ngọc Anh','Nữ','ngocanh@donghanh.test',1,1,'admin','admin',22000000,'$2y$10$kc4gFygAXb9eObE.U2hSv.VUOqv6jUvl6W1ZlyIDAbQ8e5DPL0qGC','2000-05-15','0901234567','Thành phố Hồ Chí Minh','2025-01-06'),
('NV002','Nguyễn Minh Anh','Nữ','anh@donghanh.test',2,2,'user1','user',16000000,'$2y$10$AEHKFTPIOMyj3qi5lZU/BO8D6UHfHc2zHdRKLfEW71Y4S.t2MXlCW','2000-05-15','0901234567','Thành phố Hồ Chí Minh','2025-01-06'),
('NV003','Trần Hoàng Nam','Nam','nam@donghanh.test',2,3,'hoangnam','user',14000000,'$2y$10$AEHKFTPIOMyj3qi5lZU/BO8D6UHfHc2zHdRKLfEW71Y4S.t2MXlCW','2000-05-15','0901234567','Thành phố Hồ Chí Minh','2025-01-06'),
('NV004','Lê Thu Hà','Nữ','ha@donghanh.test',3,2,'thuha','user',15000000,'$2y$10$AEHKFTPIOMyj3qi5lZU/BO8D6UHfHc2zHdRKLfEW71Y4S.t2MXlCW','2000-05-15','0901234567','Thành phố Hồ Chí Minh','2025-01-06'),
('NV005','Phạm Đức Minh','Nam','minh@donghanh.test',4,2,'ducminh','user',17000000,'$2y$10$AEHKFTPIOMyj3qi5lZU/BO8D6UHfHc2zHdRKLfEW71Y4S.t2MXlCW','2000-05-15','0901234567','Thành phố Hồ Chí Minh','2025-01-06'),
('NV006','Võ Ngọc Linh','Nữ','linh@donghanh.test',1,3,'ngoclinh','user',12000000,'$2y$10$AEHKFTPIOMyj3qi5lZU/BO8D6UHfHc2zHdRKLfEW71Y4S.t2MXlCW','2000-05-15','0901234567','Thành phố Hồ Chí Minh','2025-01-06');

INSERT INTO attendance(employee_id,work_date,check_in,check_out,status) VALUES
(1,'2026-12-14','08:00:00','17:05:00','on_time'),
(1,'2026-12-11','08:00:00','17:05:00','on_time'),
(1,'2026-12-10','08:00:00','17:05:00','on_time'),
(1,'2026-12-09','08:00:00','17:05:00','on_time'),
(1,'2026-12-08','08:00:00','17:05:00','on_time'),
(1,'2026-12-07','08:00:00','17:05:00','on_time'),
(1,'2026-12-04','08:00:00','17:05:00','on_time'),
(1,'2026-12-03','08:00:00','17:05:00','on_time'),
(2,'2026-12-14','08:00:00','17:05:00','on_time'),
(2,'2026-12-11','08:00:00','17:05:00','on_time'),
(2,'2026-12-10','08:00:00','17:05:00','on_time'),
(2,'2026-12-09','08:00:00','17:05:00','on_time'),
(2,'2026-12-08','08:00:00','17:05:00','on_time'),
(2,'2026-12-07','08:00:00','17:05:00','on_time'),
(2,'2026-12-04','08:00:00','17:05:00','on_time'),
(2,'2026-12-03','08:00:00','17:05:00','on_time'),
(3,'2026-12-14','08:00:00','17:05:00','on_time'),
(3,'2026-12-11','08:00:00','17:05:00','on_time'),
(3,'2026-12-10','08:00:00','17:05:00','on_time'),
(3,'2026-12-09','08:00:00','17:05:00','on_time'),
(3,'2026-12-08','08:00:00','17:05:00','on_time'),
(3,'2026-12-07','08:00:00','17:05:00','on_time'),
(3,'2026-12-04','08:00:00','17:05:00','on_time'),
(3,'2026-12-03','08:00:00','17:05:00','on_time'),
(4,'2026-12-14','08:00:00','17:05:00','on_time'),
(4,'2026-12-11','08:00:00','17:05:00','on_time'),
(4,'2026-12-10','08:00:00','17:05:00','on_time'),
(4,'2026-12-09','08:00:00','17:05:00','on_time'),
(4,'2026-12-08','08:00:00','17:05:00','on_time'),
(4,'2026-12-07','08:00:00','17:05:00','on_time'),
(4,'2026-12-04','08:00:00','17:05:00','on_time'),
(4,'2026-12-03','08:00:00','17:05:00','on_time'),
(5,'2026-12-14','08:00:00','17:05:00','on_time'),
(5,'2026-12-11','08:00:00','17:05:00','on_time'),
(5,'2026-12-10','08:00:00','17:05:00','on_time'),
(5,'2026-12-09','08:00:00','17:05:00','on_time'),
(5,'2026-12-08','08:00:00','17:05:00','on_time'),
(5,'2026-12-07','08:00:00','17:05:00','on_time'),
(5,'2026-12-04','08:00:00','17:05:00','on_time'),
(5,'2026-12-03','08:00:00','17:05:00','on_time'),
(6,'2026-12-14','08:00:00','17:05:00','on_time'),
(6,'2026-12-11','08:00:00','17:05:00','on_time'),
(6,'2026-12-10','08:00:00','17:05:00','on_time'),
(6,'2026-12-09','08:00:00','17:05:00','on_time'),
(6,'2026-12-08','08:00:00','17:05:00','on_time'),
(6,'2026-12-07','08:00:00','17:05:00','on_time'),
(6,'2026-12-04','08:00:00','17:05:00','on_time'),
(6,'2026-12-03','08:00:00','17:05:00','on_time');

INSERT INTO requests(employee_id,type,reason,start_date,end_date) VALUES
(2,'leave','Nghỉ phép giải quyết công việc gia đình.','2026-12-17','2026-12-17'),
(4,'leave','Khám sức khỏe định kỳ.','2026-12-20','2026-12-20');

INSERT INTO announcements(title,content,author_id) VALUES
('Chào mừng đến với Đồng Hành','Chấm công khi bắt đầu và kết thúc ngày làm việc. Nếu quên chấm công, hãy gửi đơn bổ sung để quản lý xét duyệt.',1),
('Quy trình nghỉ phép','Gửi đơn trước ngày nghỉ. Theo dõi kết quả và ghi chú của người duyệt trong mục Đơn đề xuất.',1);
