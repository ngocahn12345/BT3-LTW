# KỊCH BẢN THUYẾT TRÌNH BẰNG LỜI (KÈM CODE CHỈ TRỰC TIẾP)
**Dự án: Hệ thống Quản lý Nhân sự Đồng Hành**

> **Cách học & thuyết trình với tài liệu này:**
> Bạn chỉ cần đọc theo các đoạn **`🎤 Lời nói:`**. Mỗi khi đến đoạn **`👉 Chỉ vào file ...`**, bạn mở đúng file và dòng code đó trên màn hình rồi đọc tiếp phần giải thích ngay bên dưới. Mọi bước nối tiếp nhau liên tục từ lúc người dùng bấm nút đến khi dữ liệu lưu vào MySQL và tải lại trang.

---

## PHẦN 1: MỞ ĐẦU & CẤU TRÚC THƯ MỤC DỰ ÁN (TỔNG QUÁT)

> 🎤 **Lời nói:**
> *"Em chào thầy/cô ạ. Sau đây em xin trình bày tổng quan cấu trúc mã nguồn và đi sâu vào từng luồng Thêm – Sửa – Xóa trong dự án Quản lý Nhân sự Đồng Hành.*
>
> *Trước hết, về mặt tổ chức thư mục, toàn bộ mã nguồn web được đặt trong thư mục `htdocs/` và chia làm 3 tầng tách biệt rất rõ ràng:"*

```text
htdocs/
├── index.php              # Chuyển hướng vào public/index.php
├── router.php             # Định tuyến khi chạy PHP server, chặn lộ code nội bộ
├── public/                # Tầng công khai (duy nhất trình duyệt gọi tới)
│   ├── index.php          # Cổng nhận GET (hiển thị mọi trang)
│   ├── action.php         # Cổng nhận POST (xử lý mọi Thêm / Sửa / Xóa)
│   └── css/, js/, fonts/, images/
├── includes/              # Tầng mã nguồn nội bộ (trình duyệt không mở trực tiếp được)
│   ├── config.php, db.php, bootstrap.php, domain.php, layout.php
│   ├── handlers/          # Chứa actions.php xử lý toàn bộ Thêm / Sửa / Xóa
│   └── pages/             # Chứa giao diện hiển thị của từng chức năng
└── database/              # Chứa schema.sql tạo bảng & install.php nạp dữ liệu mẫu qua CLI
```

> 🎤 **Lời nói tiếp:**
> *"Cụ thể, `htdocs/public/` là tầng công khai duy nhất mà trình duyệt gọi tới, gồm `index.php` lo phần hiển thị giao diện và `action.php` lo nhận dữ liệu gửi lên. Toàn bộ logic xử lý, kết nối database và file giao diện từng trang được giấu vào `htdocs/includes/` để tránh lộ cấu hình, trong đó thư mục `handlers/` chuyên xử lý ghi dữ liệu và `pages/` chuyên đọc dữ liệu để vẽ bảng. Cuối cùng, `htdocs/database/` chứa file thiết kế 9 bảng `schema.sql` và script cài đặt `install.php` chỉ chạy được từ dòng lệnh.*
>
> *Từ cấu trúc đó, mọi luồng Thêm – Sửa – Xóa trong dự án đều đi qua một đường ống chung rất chặt chẽ theo mô hình **PRG (Post – Redirect – Get)**. Em xin chỉ vào phần khung xương chung này trước ạ."*

---

## PHẦN 2: ĐƯỜNG ỐNG DÙNG CHUNG (MÔ HÌNH PRG)

> 🎤 **Lời nói:**
> *"Thưa thầy/cô, ở bất kỳ trang nào trong `includes/pages/`, khi cần tạo một biểu mẫu Thêm, Sửa hay Xóa, hệ thống không viết thẻ `<form>` thủ công mà gọi hàm `formStart()`."*

**👉 Chỉ vào file `htdocs/includes/layout.php` (dòng 45–48) và `htdocs/includes/bootstrap.php` (dòng 26–27):**
```php
// htdocs/includes/layout.php (dòng 45–48)
function formStart(string $action,string $back): void {
    echo '<form method="post" action="action.php">'; csrfField();
    echo '<input type="hidden" name="action" value="'.e($action).'"><input type="hidden" name="back" value="'.e($back).'">';
}

// htdocs/includes/bootstrap.php (dòng 26–27)
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrfField(): void { echo '<input type="hidden" name="csrf" value="' . e(csrf()) . '">'; }
```

> 🎤 **Lời nói tiếp:**
> *"Hàm `formStart($action, $back)` luôn trỏ form gửi `POST` về một địa chỉ duy nhất là `action.php`. Bên trong nó gọi `csrfField()` để nhúng một thẻ ẩn chứa mã bảo mật ngẫu nhiên 64 ký tự lưu trong `$_SESSION['csrf']` nhằm chống giả mạo yêu cầu CSRF. Đồng thời nó tạo 2 thẻ ẩn: `action` để báo cho server biết người dùng muốn làm gì, và `back` để biết nếu xảy ra lỗi thì quay lại trang nào.*
>
> *Ngay khi người dùng bấm nút gửi biểu mẫu, dữ liệu POST sẽ đi thẳng vào cổng tiếp nhận `htdocs/public/action.php`."*

**👉 Chỉ vào file `htdocs/public/action.php` (toàn bộ dòng 1–19):**
```php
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
```

> 🎤 **Lời nói tiếp:**
> *"Thầy/cô thấy file `action.php` làm 4 việc nối tiếp nhau rất rõ: Dòng 3 chặn mọi truy cập không phải `POST` với mã `405`. Dòng 5 dùng `hash_equals()` so sánh mã `csrf` gửi lên với mã trong session, sai sẽ trả `403`. Dòng 7–9 lấy biến `$action` và lọc biến `$back` theo danh sách trang cho phép. Sau đó dòng 11 gọi hàm `processAction($action)` nằm trong `includes/handlers/actions.php`.*
>
> *Bên trong `processAction()`, mọi thao tác đọc ghi cơ sở dữ liệu đều đi qua bộ hàm PDO ở `htdocs/includes/db.php`."*

**👉 Chỉ vào file `htdocs/includes/db.php` (dòng 2–18):**
```php
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $c = require __DIR__ . '/config.php';
        $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4", $c['username'], $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
function query(string $sql, array $params = []): PDOStatement {
    $stmt = db()->prepare($sql); $stmt->execute($params); return $stmt;
}
function rows(string $sql, array $params = []): array { return query($sql, $params)->fetchAll(); }
function one(string $sql, array $params = []): ?array { return query($sql, $params)->fetch() ?: null; }
```

> 🎤 **Lời nói tiếp:**
> *"Hàm `db()` tạo một kết nối `PDO` duy nhất, tắt chế độ giả lập prepare (`ATTR_EMULATE_PREPARES => false`) để dùng Prepared Statement thật chống SQL Injection, và bật chế độ ném ngoại lệ khi lỗi. Các hàm `query()`, `rows()`, `one()` dùng chung kết nối này để thực thi SQL bằng tham số dấu `?`.*
>
> *Khi `processAction()` chạy thành công, quay lại `action.php` dòng 12–14: nếu bên trong chưa đặt thông báo riêng vào `$_SESSION['flash']`, nó gọi `flash('Thao tác thành công.')`. Ngược lại, nếu có lỗi nghiệp vụ (`DomainException` dòng 15) hoặc lỗi trùng khóa/vướng khóa ngoại (`PDOException` mã `'23000'` dòng 16–17), khối `catch` sẽ lưu thông báo lỗi màu đỏ và gán `$page = $back`. Cuối cùng dòng 19 gọi `redirect('index.php?page='.$page)` chuyển trình duyệt sang yêu cầu `GET`.*
>
> *Trình duyệt tự động tải lại `htdocs/public/index.php`:"*

**👉 Chỉ vào file `htdocs/public/index.php` (dòng 10–18) và `htdocs/includes/layout.php` (dòng 40–44):**
```php
// htdocs/public/index.php (dòng 10–18)
$u=requireUser();
$titles=['dashboard'=>'Tổng quan','employees'=>'Nhân viên','catalog'=>'Phòng ban & chức vụ','attendance'=>'Chấm công','requests'=>'Đơn đề xuất','payroll'=>'Bảng lương','profile'=>'Hồ sơ cá nhân','announcements'=>'Thông báo','audit'=>'Nhật ký thao tác'];
if(!isset($titles[$page])) { http_response_code(404); exit('Không tìm thấy trang.'); }
if(in_array($page,['employees','catalog','audit'],true)) requireAdmin();
try {
    if($page==='attendance' && isset($_GET['export'])) { requireAdmin(); require __DIR__.'/../includes/export.php'; exit; }
    pageStart($u,$page,$titles[$page]);
    require __DIR__.'/../includes/pages/'.$page.'.php';
    pageEnd();
} ...

// htdocs/includes/layout.php (dòng 40–44)
function notice(): void {
    if(!isset($_SESSION['flash'])) return;
    [$message,$type]=$_SESSION['flash']; unset($_SESSION['flash']);
    echo '<div class="notice '.e($type).'" role="'.($type==='error'?'alert':'status').'">'.icon($type==='error'?'close':'check').'<span>'.e($message).'</span></div>';
}
```

> 🎤 **Lời nói tiếp:**
> *"Ở đây `index.php` kiểm tra đăng nhập bằng `requireUser()`, kiểm tra quyền quản trị bằng `requireAdmin()`, rồi gọi `pageStart()` — bên trong `pageStart()` gọi hàm `notice()` để lấy thông báo trong `$_SESSION['flash']` in ra màn hình và `unset` xóa ngay lập tức để F5 không bị hiện lại, sau đó `require` lại trang tương ứng để tải dữ liệu mới nhất từ MySQL. Đó là toàn bộ khung xương chung."*

---

## PHẦN 3: KỊCH BẢN LUỒNG QUẢN LÝ NHÂN VIÊN (`employees`)

> 🎤 **Lời nói:**
> *"Bây giờ em xin demo và giải thích liền mạch 3 luồng Thêm – Sửa – Xóa trên module đầy đủ nhất là **Quản lý Nhân viên**."*

### 3.1. Luồng THÊM nhân viên mới (`employee_save` với `id = 0`)

> 🖥️ **Thao tác demo:** Vào trang Nhân viên → bấm nút **"+ Thêm nhân viên"** → điền thông tin → bấm **"Lưu nhân viên"**.

> 🎤 **Lời nói:**
> *"Đầu tiên, khi quản trị viên bấm nút **Thêm nhân viên** trên giao diện, nút đó được tạo tại `htdocs/includes/pages/employees.php` dòng 29:"*

**👉 Chỉ vào file `htdocs/includes/pages/employees.php` (dòng 29):**
```php
<button class="button" type="button" data-open-dialog="employee-dialog-new"><?= icon('plus') ?> Thêm nhân viên</button>
```

> 🎤 **Lời nói tiếp:**
> *"Nút này mang thuộc tính `data-open-dialog="employee-dialog-new"`. Ngay khi người dùng click vào, đoạn JavaScript ở `htdocs/public/js/app.js` dòng 31–48 lập tức chạy:"*

**👉 Chỉ vào file `htdocs/public/js/app.js` (dòng 24–30 và 31–49):**
```javascript
function clearEditParam() {
  if (window.location.search.includes("edit=")) {
    const url = new URL(window.location.href);
    url.searchParams.delete("edit");
    window.history.replaceState({}, "", url.pathname + (url.search ? url.search : ""));
  }
}
document.querySelectorAll("[data-open-dialog]").forEach((button) => {
  button.addEventListener("click", () => {
    const dialogId = button.dataset.openDialog;
    const dialog = document.getElementById(dialogId);
    if (!dialog) return;
    if (dialogId === "employee-dialog-new") {
      const form = dialog.querySelector("form");
      if (form) {
        form.reset();
        form.querySelectorAll("select").forEach((sel) => {
          const firstOpt = sel.options[0];
          if (firstOpt && firstOpt.disabled) sel.selectedIndex = 0;
        });
      }
      clearEditParam();
    }
    dialog.showModal();
  });
});
```

> 🎤 **Lời nói tiếp:**
> *"Ở đây biến `dialogId` lấy chuỗi `"employee-dialog-new"`, biến `dialog` tìm đúng thẻ `<dialog>` có ID đó. Vì là hộp thoại thêm mới, JS gọi `form.reset()` để xóa sạch chữ cũ nếu trước đó người dùng nhập dở, đưa các ô `<select>` về lựa chọn đầu tiên, gọi `clearEditParam()` xóa tham số `?edit=` trên URL nếu có, rồi gọi `dialog.showModal()` bật hộp thoại Thêm nhân viên lên.*
>
> *Nội dung bên trong hộp thoại vừa bật lên nằm ở `htdocs/includes/pages/employees.php` dòng 55–64:"*

**👉 Chỉ vào file `htdocs/includes/pages/employees.php` (dòng 4–5 và 55–64):**
```php
// Lấy danh sách phòng ban và chức vụ ở đầu trang (dòng 4–5)
$departments = array_column(rows('SELECT * FROM departments ORDER BY name'), 'name', 'id');
$positions = array_column(rows('SELECT * FROM positions ORDER BY name'), 'name', 'id');

// Form Thêm mới (dòng 55–64)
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
```

> 🎤 **Lời nói tiếp:**
> *"Thầy/cô chú ý dòng 55 gọi `formStart('employee_save', 'employees')`, và ngay dòng 56 có thẻ `<input type="hidden" name="id" value="0">`. Giá trị `id = 0` này chính là dấu hiệu để server biết đây là thao tác **Thêm mới**. Các ô chọn phòng ban và chức vụ được đổ từ biến `$departments` và `$positions` lấy ở đầu file, kèm ô nhập mật khẩu ban đầu ở dòng 62.*
>
> *Khi người dùng điền xong và bấm nút **Lưu nhân viên**, trình duyệt gửi `POST` vào `action.php`, qua kiểm tra `POST` và `csrf`, rồi gọi `processAction('employee_save')` trong `htdocs/includes/handlers/actions.php`. Trước khi vào nhánh `employee_save`, dòng 28 gọi `$u = requireUser()` và dòng 67 gọi `requireAdmin()` để chắc chắn người thao tác là quản trị viên. Sau đó luồng chạy vào đoạn code từ dòng 103 đến 121:"*

**👉 Chỉ vào file `htdocs/includes/handlers/actions.php` (dòng 103–121):**
```php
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
```

> 🎤 **Lời nói tiếp:**
> *"Ở dòng 104, biến `$id` ép kiểu số nguyên nhận giá trị `0`. Từ dòng 104 đến 112 là bước kiểm tra toàn bộ dữ liệu đầu vào: `requiredText()` cắt khoảng trắng và kiểm tra rỗng/độ dài; `filter_var()` kiểm tra định dạng email; `enumInput()` khóa giá trị `role`, `status`, `gender` trong danh sách cho phép; `dateInput()` gọi `validDate()` ở `domain.php` kiểm tra ngày sinh không được lớn hơn hoặc bằng hôm nay; `amountInput()` kiểm tra lương cơ bản từ `0` đến `1 tỷ`. Tất cả 14 giá trị sạch được gom vào mảng `$values` ở dòng 112.*
>
> *Đến dòng 114, `if($id)` kiểm tra sai vì `$id === 0`, nên code rẽ xuống nhánh `else` ở dòng 116–119: dòng 117 kiểm tra mật khẩu phải từ 8 ký tự trở lên, rồi dòng 118 gọi `query('INSERT INTO employees(...) VALUES (...)', [...$values, password_hash($password, PASSWORD_DEFAULT)])`. Toán tử `...$values` trải 14 giá trị ra và nối thêm mật khẩu đã băm một chiều bằng `password_hash()`. Nếu mã nhân viên, email hoặc tên đăng nhập bị trùng (`UNIQUE`), MySQL báo lỗi `23000` để `action.php` bắt lại thông báo cho người dùng.*
>
> *Nếu chèn thành công, dòng 120 gọi `audit('Lưu nhân viên', $values[0])` ghi vết vào bảng `audit_logs` và trả về `'employees'`. Quay lại `action.php` dòng 12–19, hệ thống đặt `flash('Thao tác thành công.')`, redirect về `index.php?page=employees`, trang tải lại bảng và hiện nhân viên mới ở danh sách."*

---

### 3.2. Luồng SỬA nhân viên (`GET ?edit=id` → `POST employee_save` với `id > 0`)

> 🖥️ **Thao tác demo:** Bấm nút **"Sửa"** ở một dòng nhân viên → hộp thoại tự mở lên với thông tin cũ → sửa lương hoặc phòng ban → bấm **"Lưu nhân viên"**.

> 🎤 **Lời nói:**
> *"Tiếp theo là luồng **Sửa nhân viên**. Luồng này gồm 2 chặng nối tiếp nhau: Chặng 1 nạp dữ liệu cũ lên hộp thoại, và Chặng 2 gửi dữ liệu mới về cập nhật.*
>
> *Ở Chặng 1, khi người dùng bấm vào nút **Sửa** trên bảng nhân viên tại `htdocs/includes/pages/employees.php` dòng 47:"*

**👉 Chỉ vào file `htdocs/includes/pages/employees.php` (dòng 47, dòng 3 và dòng 66–75):**
```php
// Nút Sửa ở từng dòng (dòng 47)
<a class="row-action" href="index.php?page=employees&amp;edit=<?= $s['id'] ?>" aria-label="Sửa <?= e($s['full_name']) ?>"><?= icon('edit') ?><span>Sửa</span></a>

// Đầu trang truy vấn nhân viên cần sửa (dòng 3)
$edit = isset($_GET['edit']) ? one('SELECT * FROM employees WHERE id=?', [(int)$_GET['edit']]) : null;

// Cuối trang dựng sẵn Modal Sửa nếu có $edit (dòng 66–75)
<?php if ($edit): modalStart('employee-dialog-edit','Chỉnh sửa nhân viên',true); formStart('employee_save','employees'); ?>
<input type="hidden" name="id" value="<?= e($edit['id']) ?>">
...
<?php input('Mã nhân viên','code',$edit['code']); input('Họ và tên','full_name',$edit['full_name']); ... input('Lương cơ bản (₫)','base_salary',$edit['base_salary'],'number'); ... ?>
...
<div class="modal-footer"><a class="button secondary" href="<?= e($employeeUrl(['edit'=>null])) ?>" data-close-dialog>Hủy bỏ</a><button class="button"><?= icon('check') ?> Lưu nhân viên</button></div></form>
<?php modalEnd(); endif; ?>
```

> 🎤 **Lời nói tiếp:**
> *"Thẻ `<a>` ở dòng 47 gửi yêu cầu `GET` mang theo `edit=<id>` lên `index.php`. Khi `employees.php` chạy lại, dòng 3 thấy có `$_GET['edit']` nên gọi `one()` lấy toàn bộ thông tin nhân viên đó vào biến `$edit`. Xuống dòng 66, vì `$edit` có dữ liệu nên nó vẽ ra modal `employee-dialog-edit`, đổ toàn bộ giá trị cũ vào từng ô nhập, và ở dòng 67 đặt `<input type="hidden" name="id" value="<?= e($edit['id']) ?>">` — lần này `id` lớn hơn `0`. Đặc biệt tham số thứ 3 của `modalStart()` là `true`, làm `layout.php:85` gắn thuộc tính `data-auto-open` vào thẻ `<dialog>`.*
>
> *Ngay khi trình duyệt tải xong HTML, đoạn JS ở `htdocs/public/js/app.js` dòng 56–58 tự động chạy:"*

**👉 Chỉ vào file `htdocs/public/js/app.js` (dòng 56–58):**
```javascript
document
  .querySelectorAll("dialog[data-auto-open]")
  .forEach((dialog) => dialog.showModal());
```

> 🎤 **Lời nói tiếp:**
> *"Nó tìm tất cả thẻ dialog có `data-auto-open` và gọi `showModal()`, giúp hộp thoại Sửa tự bật lên ngay lập tức với đầy đủ thông tin cũ.*
>
> *Sang Chặng 2, khi người dùng sửa thông tin và bấm **Lưu nhân viên**, form gửi `POST` với `action="employee_save"` và `id` thật qua `action.php` vào lại `htdocs/includes/handlers/actions.php` dòng 103–115:"*

**👉 Chỉ vào file `htdocs/includes/handlers/actions.php` (dòng 107 và 114–115):**
```php
if($id===$u['id'] && ($role!=='admin'||$status!=='active')) throw new DomainException('Không thể tự khóa hoặc hạ quyền chính mình.');
...
if($id) {
    query('UPDATE employees SET code=?,full_name=?,gender=?,birthday=?,email=?,phone=?,address=?,base_salary=?,department_id=?,position_id=?,username=?,role=?,status=?,joined_on=? WHERE id=?',[...$values,$id]);
}
```

> 🎤 **Lời nói tiếp:**
> *"Lần này `$id > 0` nên có 2 điểm khác so với Thêm: Thứ nhất, ở dòng 107, nếu `$id === $u['id']` (tức Admin đang sửa chính mình) mà cố chuyển vai trò khỏi `admin` hoặc chuyển trạng thái khỏi `active` thì hệ thống chặn ngay để tránh tự khóa quyền quản trị. Thứ hai, ở dòng 114–115, `if($id)` đúng nên chạy câu lệnh `UPDATE employees SET ... WHERE id=?` với 14 giá trị mới và `$id` ở cuối, còn cột `password_hash` giữ nguyên. Sau đó dòng 120 ghi `audit`, `action.php` redirect về `index.php?page=employees` (URL sạch không còn `&edit=`), hoàn tất luồng Sửa."*

---

### 3.3. Luồng XÓA nhân viên (`employee_delete` — Xóa mềm vs Xóa cứng có Transaction)

> 🖥️ **Thao tác demo:** Bấm nút **"Xóa"** trên 1 nhân viên đã có công/lương (hệ thống tự khóa mềm) và 1 nhân viên mới tạo nhầm chưa có dữ liệu (hệ thống xóa hẳn).

> 🎤 **Lời nói:**
> *"Cuối cùng ở module Nhân viên là luồng **Xóa nhân viên** — đây là luồng có xử lý nghiệp vụ bảo toàn dữ liệu kế toán rất quan trọng.*
>
> *Trên giao diện `htdocs/includes/pages/employees.php` dòng 47, nút Xóa được đặt trong một form nhỏ:"*

**👉 Chỉ vào file `htdocs/includes/pages/employees.php` (dòng 47) và `htdocs/public/js/app.js` (dòng 80–84):**
```php
// htdocs/includes/pages/employees.php (dòng 47)
<?php if((int)$s['id']!==(int)$u['id']): formStart('employee_delete','employees'); ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="row-action danger" data-confirm="Xóa nhân viên này? Nhân viên đã có lịch sử chỉ có thể khóa tài khoản."><?= icon('trash') ?><span>Xóa</span></button></form><?php endif; ?>
```
```javascript
// htdocs/public/js/app.js (dòng 80–84)
document.querySelectorAll("[data-confirm]").forEach((button) => {
  button.addEventListener("click", (event) => {
    if (!window.confirm(button.dataset.confirm)) event.preventDefault();
  });
});
```

> 🎤 **Lời nói tiếp:**
> *"Ngay từ giao diện, điều kiện `if((int)$s['id'] !== (int)$u['id'])` đã ẩn nút Xóa ở dòng của chính Admin đang đăng nhập. Khi Admin bấm nút Xóa ở một nhân viên khác, JS ở `app.js` dòng 80–84 đọc dòng cảnh báo trong `data-confirm` để bật hộp thoại `window.confirm()`. Nếu người dùng bấm Hủy, `event.preventDefault()` chặn không cho gửi form; nếu bấm OK, form gửi `POST` với `action="employee_delete"` vào `action.php`, qua kiểm tra `csrf` và `requireAdmin()`, rồi đi vào `htdocs/includes/handlers/actions.php` dòng 69–102:"*

**👉 Chỉ vào file `htdocs/includes/handlers/actions.php` (dòng 69–102):**
```php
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
```

> 🎤 **Lời nói tiếp:**
> *"Thầy/cô xem luồng xử lý bên trong: Dòng 71 kiểm tra lại lần nữa ở server `if ($id === (int)$u['id'])` để chặn tuyệt đối việc tự xóa kể cả khi có người dùng F12 giả mạo nút bấm. Dòng 72–73 kiểm tra nhân viên có tồn tại không. Sau đó dòng 76–79 dùng câu SQL `UNION ... LIMIT 1` gán vào biến `$hasHistory` để dò xem nhân viên này đã từng có dữ liệu trong bảng chấm công `attendance`, bảng đơn `requests` (cả người tạo lẫn người duyệt), hoặc bảng lương `payroll` hay chưa.*
>
> *Từ kết quả `$hasHistory`, hệ thống rẽ làm 2 nhánh:*
> - *Nếu `$hasHistory` có dữ liệu (dòng 81–86 — **Xóa mềm**): hệ thống không xóa khỏi bảng mà chạy `UPDATE employees SET status="inactive"` để khóa tài khoản (người này không đăng nhập được nữa nhưng toàn bộ lịch sử công – lương được giữ nguyên), ghi `audit` và tự đặt thông báo `flash()` giải thích rõ lý do.*
> - *Nếu chưa có lịch sử nào (dòng 86–100 — **Xóa cứng có Transaction**): hệ thống mở `db()->beginTransaction()` ở dòng 88, lần lượt xóa thông báo do người này đăng (dòng 90), gỡ `employee_id = NULL` ở bảng `audit_logs` để giữ nhật ký (dòng 91), rồi mới `DELETE FROM employees` (dòng 92) và `db()->commit()` (dòng 93). Nếu lỗi bất kỳ bước nào, khối `catch` gọi `rollBack()` hoàn tác toàn bộ để không bị xóa dở dang.*
>
> *Cuối cùng khi trả về `'employees'`, ở `action.php` dòng 12 vì `$_SESSION['flash']` đã được đặt chi tiết ở đây rồi nên không bị ghi đè, và dòng 19 redirect về trang nhân viên hiển thị thông báo tương ứng."*

---

## PHẦN 4: KỊCH BẢN LUỒNG PHÒNG BAN & CHỨC VỤ (`catalog`)

> 🎤 **Lời nói:**
> *"Tiếp theo là luồng Thêm – Sửa – Xóa ở trang **Phòng ban & Chức vụ**. Điểm hay của trang này là gộp cả 2 bảng `departments` và `positions` vào chung một giao diện `catalog.php` và xử lý bằng 2 action dùng chung là `catalog_save` và `catalog_delete`."*

### 4.1. Luồng THÊM & SỬA Phòng ban / Chức vụ (`catalog_save`)

> 🖥️ **Thao tác demo:** Bấm **"Thêm mới"** hoặc icon **Sửa** trên 1 phòng ban / chức vụ → nhập tên, mô tả hoặc phụ cấp → bấm **"Lưu thông tin"**.

**👉 Chỉ vào file `htdocs/includes/pages/catalog.php` (dòng 1–10):**
```php
<?php $catalogs=['departments'=>'Phòng ban','positions'=>'Chức vụ']; ?>
<div class="catalog-grid">
<?php foreach($catalogs as $kind=>$label): $items=rows('SELECT * FROM '.$kind.' ORDER BY id'); $isDepartment=$kind==='departments'; ?>
<section class="panel"><div class="module-header"><div><h2><?= $label ?></h2>...</div><button class="button compact" type="button" data-open-dialog="<?= $kind ?>-new"><?= icon('plus') ?> Thêm mới</button></div>
...
<button class="row-action" type="button" data-open-dialog="<?= $kind ?>-<?= $item['id'] ?>" aria-label="Sửa <?= e($item['name']) ?>"><?= icon('edit') ?></button>
...
<?php foreach(array_merge([['id'=>0,'name'=>'','description'=>'','allowance'=>0]],$items) as $item): $dialogId=$kind.'-'.($item['id']?:'new'); modalStart($dialogId,($item['id']?'Chỉnh sửa ':'Thêm ').mb_strtolower($label)); formStart('catalog_save','catalog'); ?>
<input type="hidden" name="kind" value="<?= $kind ?>"><input type="hidden" name="id" value="<?= $item['id'] ?>">
<?php input('Tên '.mb_strtolower($label),'name',$item['name']); if($isDepartment): ?><label>Mô tả<textarea name="description" rows="3" maxlength="500"><?= e($item['description']) ?></textarea></label><?php else: input('Phụ cấp chức vụ (₫)','allowance',$item['allowance'],'number'); endif; ?>
<div class="modal-footer"><button class="button secondary" type="button" data-close-dialog>Hủy bỏ</button><button class="button">Lưu thông tin</button></div></form><?php modalEnd(); endforeach; endforeach; ?>
```

> 🎤 **Lời nói:**
> *"Ở `catalog.php`, vòng lặp `foreach` chạy qua 2 bảng `'departments'` và `'positions'`. Khác với trang Nhân viên, dòng 7 dùng `array_merge()` ghép một phần tử rỗng `id = 0` với toàn bộ `$items` để dựng sẵn các thẻ `<dialog>` cho cả Thêm mới (`departments-new`) lẫn từng dòng Sửa (`departments-1`, `positions-2`...). Vì vậy khi người dùng bấm nút Thêm hoặc Sửa, đoạn JS ở `app.js` dòng 31–48 tìm đúng `dialogId` và mở ngay hộp thoại có sẵn dữ liệu mà không cần tải lại trang.*
>
> *Bên trong form có `formStart('catalog_save', 'catalog')` cùng 2 thẻ ẩn `kind` và `id`. Khi bấm **Lưu thông tin**, dữ liệu POST qua `action.php` (kiểm tra POST + CSRF) rồi đi vào `htdocs/includes/handlers/actions.php` dòng 123–132:"*

**👉 Chỉ vào file `htdocs/includes/handlers/actions.php` (dòng 123–132):**
```php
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
```

> 🎤 **Lời nói tiếp:**
> *"Ở dòng 124, hàm `enumInput('kind', ['departments', 'positions'])` ép biến `$kind` chỉ được là một trong hai tên bảng hợp lệ, đồng thời lấy `$id` và kiểm tra `$name` tối đa 100 ký tự. Sau đó code rẽ nhánh theo `$kind`: nếu là phòng ban thì kiểm tra mô tả tối đa 500 ký tự; nếu là chức vụ thì kiểm tra phụ cấp qua `amountInput('allowance')`. Trong mỗi nhánh, `if($id)` sẽ quyết định chạy `UPDATE` (khi sửa) hoặc `INSERT` (khi `$id === 0`). Nếu tên bị trùng với dòng đã có (`UNIQUE`), `action.php` bắt mã lỗi `23000` để báo trùng dữ liệu. Xong xuôi, dòng 131 ghi `audit` và trả về `'catalog'` để PRG redirect tải lại trang."*

### 4.2. Luồng XÓA Phòng ban / Chức vụ (`catalog_delete`)

> 🖥️ **Thao tác demo:** Bấm nút thùng rác **Xóa** ở 1 phòng ban đang có nhân viên (bị chặn) và 1 phòng ban trống (xóa thành công).

**👉 Chỉ vào file `htdocs/includes/pages/catalog.php` (dòng 6) và `htdocs/includes/handlers/actions.php` (dòng 133–136):**
```php
// htdocs/includes/pages/catalog.php (dòng 6)
<?php formStart('catalog_delete','catalog'); ?><input type="hidden" name="kind" value="<?= $kind ?>"><input type="hidden" name="id" value="<?= $item['id'] ?>"><button class="row-action danger" data-confirm="Xóa danh mục này? Chỉ xóa được khi chưa có nhân viên sử dụng." aria-label="Xóa <?= e($item['name']) ?>"><?= icon('trash') ?></button></form>

// htdocs/includes/handlers/actions.php (dòng 133–136)
    if($action==='catalog_delete') {
        $kind=enumInput('kind',['departments','positions']);
        query('DELETE FROM '.$kind.' WHERE id=?',[(int)($_POST['id']??0)]); audit('Xóa danh mục',$kind); return 'catalog';
    }
```

> 🎤 **Lời nói tiếp:**
> *"Khi người dùng bấm nút Xóa ở `catalog.php` dòng 6, JS ở `app.js:80-84` hiện hộp thoại xác nhận `data-confirm`. Bấm OK sẽ gửi `POST` qua `action.php` vào `actions.php` dòng 133–136. Ở đây có 2 điểm kỹ thuật cần lưu ý: Thứ nhất, dòng 134 bắt buộc lọc `$kind` qua `enumInput()` trước khi ghép chuỗi vào câu lệnh `'DELETE FROM '.$kind` ở dòng 135, nên không bao giờ bị SQL Injection. Thứ hai, nhờ ràng buộc khóa ngoại `FOREIGN KEY(department_id)` và `FOREIGN KEY(position_id)` ở `htdocs/database/schema.sql:13`, nếu phòng ban hay chức vụ đó đang có nhân viên sử dụng thì MySQL tự động từ chối xóa và ném `PDOException` mã `'23000'` — khi đó `action.php:16-17` bắt lại và hiển thị thông báo đỏ `'Dữ liệu trùng hoặc đang được sử dụng. Vui lòng kiểm tra lại.'`. Còn nếu chưa có nhân viên nào dùng thì xóa thành công, ghi `audit` và redirect về `catalog`."*

---

## PHẦN 5: KỊCH BẢN CÁC LUỒNG THÊM / SỬA / HỦY CỦA CÁC MODULE NGHIỆP VỤ KHÁC

> 🎤 **Lời nói:**
> *"Thưa thầy/cô, ngoài 2 module quản trị trên, toàn bộ các nghiệp vụ hằng ngày như Đơn đề xuất, Chấm công, Bảng lương, Hồ sơ và Thông báo đều đi qua đúng đường ống `action.php` → `actions.php` → PRG. Em xin trình bày ngắn gọn điểm xử lý cốt lõi của từng luồng."*

### 5.1. Module Đơn đề xuất (`requests`: Thêm đơn, Duyệt/Từ chối đơn, Hủy đơn)

> 🎤 **Lời nói:**
> *"Ở trang Đơn đề xuất (`htdocs/includes/pages/requests.php`), có 3 luồng nối tiếp nhau: Nhân viên **Tạo đơn**, Nhân viên **Hủy đơn**, và Quản trị viên **Duyệt / Từ chối đơn**."*

**👉 Chỉ vào file `htdocs/includes/pages/requests.php` (dòng 2), `htdocs/public/js/app.js` (dòng 124–132) và `htdocs/includes/handlers/actions.php` (dòng 41–56):**
```javascript
// app.js (dòng 124–132): Ẩn/hiện cặp ô Giờ vào - Giờ ra theo loại đơn
const typeSelect = document.querySelector('select[name="type"]');
if (typeSelect) {
  const update = () => {
    document.querySelector(".correction-fields").hidden =
      typeSelect.value !== "correction";
  };
  typeSelect.addEventListener("change", update);
  update();
}
```
```php
// actions.php (dòng 41–56): Tạo đơn (request_create) & Hủy đơn (request_cancel)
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
```

> 🎤 **Lời nói tiếp:**
> *"Khi nhân viên mở mục **Tạo đơn đề xuất** ở `requests.php:2`, JS ở `app.js:124-132` lắng nghe sự kiện `change` trên `select[name="type"]` để tự động hiện cặp ô giờ vào/giờ ra khi chọn đơn bổ sung công (`correction`) và ẩn đi khi chọn nghỉ phép (`leave`). Bấm **Gửi đề xuất**, luồng chạy vào `request_create` (`actions.php:41-52`): kiểm tra khoảng ngày tối đa 60 ngày; nếu là bổ sung công thì bắt buộc cùng 1 ngày không ở tương lai và giờ ra > giờ vào; nếu là nghỉ phép thì gọi `workDays()` (`domain.php:7-14`) kiểm tra có ít nhất 1 ngày làm việc (T2–T6). Sau đó dòng 49 kiểm tra không được trùng ngày với đơn khác đang chờ duyệt hoặc đã duyệt, rồi dòng 50 chạy `INSERT INTO requests` và PRG về `requests`.*
>
> *Nếu muốn hủy đơn khi đang `pending`, nhân viên bấm **Hủy đơn** (`requests.php:6`), xác nhận qua `app.js:80-84`, rồi `request_cancel` (`actions.php:53-56`) chạy `UPDATE requests SET status="cancelled"` có điều kiện `employee_id=? AND status="pending"` và kiểm tra `->rowCount()` để đảm bảo chỉ chính chủ đơn mới hủy được.*
>
> *Còn khi Admin bấm **Duyệt đơn** hoặc **Từ chối** tại `requests.php:5`, luồng chạy vào `request_review` (`actions.php:137-157`):"*

**👉 Chỉ vào file `htdocs/includes/handlers/actions.php` (dòng 137–156):**
```php
    if($action==='request_review') {
        $id=(int)($_POST['id']??0); $status=enumInput('status',['approved','rejected']);
        db()->beginTransaction();
        try {
            $r=one('SELECT * FROM requests WHERE id=? FOR UPDATE',[$id]);
            if(!$r || $r['status']!=='pending') throw new DomainException('Đơn đã xử lý hoặc không tồn tại.');
            if((int)$r['employee_id']===(int)$u['id']) throw new DomainException('Không được tự duyệt đơn của mình.');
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
```

> 🎤 **Lời nói tiếp:**
> *"Đoạn này mở `beginTransaction()` và dùng `SELECT ... FOR UPDATE` (dòng 141) để khóa dòng đơn đang duyệt, cấm tự duyệt đơn mình (dòng 143) và kiểm tra tháng đó chưa chốt lương (dòng 146, 150). Điểm liên kết dữ liệu ở dòng 151: nếu duyệt đơn bổ sung công (`correction`), hệ thống tự động chạy `INSERT ... ON DUPLICATE KEY UPDATE` cập nhật thẳng vào bảng `attendance` cho nhân viên, rồi dòng 154 mới cập nhật trạng thái bảng `requests` và `commit()`."*

---

### 5.2. Module Chấm công (`attendance`: Chấm công vào & Chấm công ra)

> 🎤 **Lời nói:**
> *"Ở trang Chấm công (`htdocs/includes/pages/attendance.php`), dòng 9 truy vấn bản ghi hôm nay vào biến `$today`. Dựa vào biến này, dòng 10 gọi `formStart($today?'check_out':'check_in','attendance')` để cùng một nút bấm tự chuyển giữa **Chấm công vào** và **Chấm công ra**."*

**👉 Chỉ vào file `htdocs/includes/handlers/actions.php` (dòng 30–40) và `htdocs/includes/domain.php` (dòng 15–19):**
```php
// actions.php (dòng 30–40)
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

// domain.php (dòng 15–19): Tính ngày công khi hiển thị và tính lương
function attendanceCredit(?string $in, ?string $out): float {
    if (!$in || !$out) return 0.0;
    $hours = (strtotime($out) - strtotime($in)) / 3600;
    return $hours >= 8 ? 1.0 : ($hours >= 4 ? 0.5 : 0.0);
}
```

> 🎤 **Lời nói tiếp:**
> *"Khi bấm **Chấm công vào**, `check_in` kiểm tra ngày trong tuần từ Thứ 2 đến Thứ 6 (`date('N') <= 5`), kiểm tra hôm nay chưa chấm lần nào rồi `INSERT` vào `attendance` với trạng thái `'late'` nếu sau `08:15` hoặc `'on_time'`. Khi bấm **Chấm công ra**, `check_out` chạy `UPDATE attendance SET check_out=?` cập nhật giờ ra cho dòng hôm nay. Sau khi PRG tải lại `attendance.php` (dòng 12), hàm `attendanceCredit()` trong `domain.php` tự tính số giờ làm để quy đổi thành `1.0` công (≥ 8h) hoặc `0.5` công (4–8h)."*

---

### 5.3. Module Bảng lương (`payroll`: Tính lương nháp & Chốt lương)

> 🎤 **Lời nói:**
> *"Ở trang Bảng lương (`htdocs/includes/pages/payroll.php`), Admin có 2 thao tác là **Tính lương** (tạo/cập nhật bản nháp) tại dòng 3 và **Chốt lương** tại dòng 5."*

**👉 Chỉ vào file `htdocs/includes/handlers/actions.php` (dòng 158–183) và `htdocs/includes/domain.php` (dòng 20–23):**
```php
// actions.php (dòng 158–183)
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

// domain.php (dòng 20–23)
function payrollAmount(float $base, float $allowance, float $days, int $standard, float $deduction): int {
    if ($standard < 1 || min($base, $allowance, $days, $deduction) < 0) throw new InvalidArgumentException('Dữ liệu lương không hợp lệ.');
    return (int)round(max(0, ($base + $allowance) * min($days / $standard, 1) - $deduction));
}
```

> 🎤 **Lời nói tiếp:**
> *"Khi Admin bấm **Tính lương**, `payroll_generate` mở `beginTransaction()`, tính công chuẩn tháng qua `workDays()` và duyệt từng nhân viên `active`. Nếu nhân viên đó đã có bảng lương `published` thì `continue` bỏ qua. Với người chưa chốt, hệ thống dùng mảng `$credits` theo từng ngày: nạp công thực tế từ `attendanceCredit()` và ghi `1.0` công cho những ngày nghỉ phép đã duyệt — dùng ngày `$d` làm khóa mảng giúp không bị cộng trùng ngày. Sau đó `payrollAmount()` ở `domain.php` tính thực lĩnh và dòng 175 chạy `INSERT ... ON DUPLICATE KEY UPDATE` để thêm mới hoặc cập nhật bản nháp.*
>
> *Khi bấm **Chốt lương** (`payroll.php:5`), JS bật xác nhận `data-confirm`, bấm OK sẽ chạy `payroll_publish` (`actions.php:182`) cập nhật `status="published"`. Lúc này điều kiện lọc ở `payroll.php:1` mới mở cho nhân viên thường xem được phiếu lương của mình."*

---

### 5.4. Module Hồ sơ cá nhân (`profile`, `password`) & Thông báo (`announcements`)

**👉 Chỉ vào file `htdocs/includes/handlers/actions.php` (dòng 57–66 và dòng 184–186):**
```php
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
...
    if($action==='announcement') {
        query('INSERT INTO announcements(title,content,author_id) VALUES (?,?,?)',[requiredText('title',150),requiredText('content',5000),$u['id']]); audit('Đăng thông báo'); return 'announcements';
    }
```

> 🎤 **Lời nói tiếp:**
> *"Cuối cùng ở trang Hồ sơ (`pages/profile.php:1`): khi bấm **Lưu hồ sơ**, nhánh `profile` (dòng 57–60) kiểm tra email và chạy `UPDATE employees` cho chính `$u['id']`. Khi bấm **Đổi mật khẩu**, nhánh `password` (dòng 61–66) đối chiếu mật khẩu hiện tại bằng `password_verify()`, kiểm tra mật khẩu mới 8–72 ký tự khớp xác nhận, băm bằng `password_hash()` cập nhật vào DB và gọi `session_regenerate_id(true)` để làm mới phiên đăng nhập. Còn ở trang Thông báo (`pages/announcements.php:1`), Admin bấm **Đăng thông báo** sẽ chạy nhánh `announcement` (dòng 184–186) chèn bản ghi vào bảng `announcements`, ghi `audit` rồi PRG quay lại hiển thị bảng tin mới."*

---

## PHẦN 6: LỜI KẾT & 4 CÂU HỎI PHẢN BIỆN HAY GẶP

> 🎤 **Lời kết bài thuyết trình:**
> *"Thưa thầy/cô, toàn bộ các luồng Thêm – Sửa – Xóa trong dự án đều được chuẩn hóa đi qua một cửa kiểm soát bảo mật là `action.php`, tách lớp rõ giữa giao diện (`pages/`), xử lý nghiệp vụ (`handlers/actions.php`) và truy vấn an toàn (`db.php`), kết hợp mô hình PRG và Transaction ở những chỗ cập nhật nhiều bảng. Phần trình bày của em đến đây là hết, em xin cảm ơn thầy/cô đã lắng nghe ạ."*

### 4 câu hỏi phản biện giảng viên hay hỏi & cách trả lời ngắn gọn

1. **Vì sao sau khi Thêm/Sửa/Xóa ở `action.php` không in kết quả ra luôn mà phải `redirect('index.php?page=...')`?**
   - *Trả lời:* Để áp dụng mô hình **PRG (Post – Redirect – Get)**. Nếu trả HTML trực tiếp sau POST, khi người dùng nhấn F5 tải lại trang, trình duyệt sẽ gửi lại đúng form POST vừa rồi (gây thêm trùng dữ liệu hoặc xóa lại). Nhờ redirect kèm `$_SESSION['flash']` (đọc 1 lần rồi `unset` tại `layout.php:42`), thao tác an toàn tuyệt đối.

2. **Tại sao xóa nhân viên lại tách thành Xóa mềm và Xóa cứng?**
   - *Trả lời:* Nếu nhân viên đã có chấm công, đơn từ hoặc bảng lương thì đó là dữ liệu kế toán lịch sử không được phép xóa mất. Hệ thống tự động chuyển `status="inactive"` để khóa đăng nhập nhưng vẫn giữ toàn vẹn lịch sử. Chỉ những hồ sơ mới tạo nhầm chưa có dữ liệu phát sinh mới xóa hẳn bên trong `Transaction` (`actions.php:88-97`).

3. **Dòng `query('DELETE FROM '.$kind.' WHERE id=?', ...)` tại `actions.php:135` nối chuỗi `$kind` có bị SQL Injection không?**
   - *Trả lời:* Không, vì ngay dòng 134 biến `$kind` đã bị kiểm tra qua `enumInput('kind', ['departments', 'positions'])` (`actions.php:14` dùng `in_array(..., true)` so sánh chặt). Mọi giá trị ngoài 2 tên bảng cho phép đều bị chặn bằng `DomainException` trước khi tới câu SQL, còn `id` thì đi qua Prepared Statement `?`.

4. **Nếu người dùng dùng F12 sửa HTML (hiện nút Xóa ở dòng chính mình, hoặc dùng tài khoản nhân viên thường gửi POST lên `employee_delete`) thì sao?**
   - *Trả lời:* JS và HTML chỉ hỗ trợ trải nghiệm, mọi kiểm tra quyền nằm ở server PHP: `action.php:5` kiểm tra token `csrf`, `actions.php:67` gọi `requireAdmin()` chặn tài khoản thường với mã `403`, và `actions.php:71` kiểm tra `$id === (int)$u['id']` chặn tự xóa.
