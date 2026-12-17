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
