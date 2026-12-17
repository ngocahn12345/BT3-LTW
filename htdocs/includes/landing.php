<?php head('Đồng hành cùng đội ngũ', 'landing'); ?>
<header class="marketing-nav">
    <?php brand(); ?>
    <nav aria-label="Điều hướng giới thiệu"><a href="#features">Giải pháp</a><a href="#workspace">Không gian làm việc</a><a href="#questions">Hỏi đáp</a><a href="#location">Vị trí &amp; Liên hệ</a></nav>
    <a class="button" href="index.php?page=login">Đăng nhập <?= icon('arrow') ?></a>
</header>
<main id="main-content">
    <section class="people-hero">
        <div class="hero-heading">
            <h1>Đồng hành<br>cùng đội ngũ.</h1>
        </div>
        <div class="hero-image-wrap"><img src="images/team.jpg" alt="Đội ngũ trao đổi và cộng tác trong văn phòng" width="1600" height="1067" fetchpriority="high"><div class="image-caption"><span>Con người là trung tâm.</span><span>Công việc luôn kết nối.</span></div></div>
    </section>
    <section class="solutions section-wrap" id="features">
        <div class="section-heading"><h2>Gọn việc quản lý.<br>Thêm thời gian cho người.</h2><p>Những việc thường ngày được đặt vào một luồng thống nhất, để thông tin không bị bỏ lại giữa các phòng ban.</p></div>
        <div class="solution-list">
            <article><h3>Ngày công được ghi nhận</h3><p>Chấm công vào, ra và đối chiếu lịch sử theo tháng. Quên chấm công? Gửi đề xuất bổ sung ngay.</p><a href="index.php?page=login">Xem chấm công</a></article>
            <article><h3>Đề xuất có phản hồi</h3><p>Đơn nghỉ phép, bổ sung công đều có trạng thái, người duyệt và ghi chú. Không cần hỏi lại nhiều lần.</p><a href="index.php?page=login">Theo dõi đề xuất</a></article>
            <article><h3>Quyền lợi được rõ ràng</h3><p>Công thực tế, ngày phép và phụ cấp được đối chiếu trước khi chốt. Nhân viên xem bảng lương của mình.</p><a href="index.php?page=login">Tra cứu bảng lương</a></article>
        </div>
    </section>
    <section class="workspace-showcase section-wrap" id="workspace">
        <div class="section-heading"><h2>Một nơi để<br>bắt đầu ngày mới.</h2><p>Đủ thông tin cần biết, đúng thao tác cần làm. Trải nghiệm một ngày công ngay bên dưới.</p></div>
        <div class="product-stage">
            <div class="preview-nav"><span class="preview-brand">Đồng Hành</span><span>Tổng quan</span><span class="preview-current">Chấm công</span><span>Đề xuất</span></div>
            <div class="product-preview" data-ui>
                <div class="preview-greeting"><div><h3>Ngày làm việc của Minh Anh</h3><p>Chuyên viên · Phòng Công nghệ</p></div><span class="preview-avatar">MA</span></div>
                <div class="preview-panels">
                    <div class="demo-attendance-panel"><div class="demo-time" id="demo-clock">08:00</div><p>Ca làm việc 08:00 – 17:00</p><div class="demo-attendance"><div><span>Giờ vào</span><strong id="demo-in">Chưa ghi nhận</strong></div><div><span>Giờ ra</span><strong id="demo-out">Chưa ghi nhận</strong></div></div><button type="button" class="button" id="demo-check">Thử chấm công vào <?= icon('arrow') ?></button><p class="demo-disclaimer" id="demo-message" aria-live="polite">Minh họa tương tác, không ghi dữ liệu thực.</p></div>
                    <div class="preview-activity"><h3>Trong không gian của bạn</h3><div class="preview-activity-row"><?= icon('requests') ?><div><strong>Nghỉ phép ngày thứ Sáu</strong><p>Theo dõi từng phản hồi của quản lý</p></div></div><div class="preview-activity-row"><?= icon('payroll') ?><div><strong>Bảng lương theo tháng</strong><p>Đối chiếu ngày công và thực lĩnh</p></div></div><div class="preview-activity-row"><?= icon('announcements') ?><div><strong>Thông báo từ đội ngũ</strong><p>Không bỏ lỡ những cập nhật chung</p></div></div><a href="index.php?page=login">Vào không gian thực tế <?= icon('arrow') ?></a></div>
                </div>
            </div>
        </div>
    </section>
    <section class="process-section section-wrap">
        <div class="section-heading"><h2>Rõ từng bước.<br>Trọn một tháng làm việc.</h2><p>Thông tin đi từ nhân viên đến quản lý và trở lại bằng một kết quả có thể theo dõi.</p></div>
        <div class="process-grid"><article><h3>Ghi nhận</h3><div class="process-fragment" data-ui><span>Nhân viên</span><strong>08:00 → 17:00</strong><p>Đủ 8 giờ làm việc</p><span class="badge approved">1 ngày công</span></div></article><article><h3>Đối chiếu</h3><div class="process-fragment" data-ui><span>Quản lý</span><strong>Đề xuất nghỉ phép</strong><p>Có ghi chú và người xét duyệt</p><span class="badge approved">Đã duyệt</span></div></article><article><h3>Chốt lương</h3><div class="process-fragment" data-ui><span>Nhân viên & quản lý</span><strong>22 / 22 ngày</strong><p>Công hưởng lương / công chuẩn</p><span class="badge published">Đã đối chiếu</span></div></article></div>
        <p class="sample-note">Các đoạn giao diện sử dụng dữ liệu minh họa cho quy trình.</p>
    </section>
    <section class="faq section-wrap" id="questions"><div><h2>Bạn có thể<br>muốn biết.</h2><p>Một vài điều trước khi bắt đầu.</p></div><div class="faq-items"><details open><summary>Tôi nhận tài khoản từ đâu?</summary><p>Quản trị viên tạo tài khoản và gán phòng ban, chức vụ. Sau khi đăng nhập, bạn có thể cập nhật liên hệ và đổi mật khẩu trong hồ sơ.</p></details><details><summary>Quên chấm công thì xử lý thế nào?</summary><p>Tạo đơn bổ sung công, chọn ngày và giờ thực tế. Quản lý kiểm tra, ghi chú và duyệt để cập nhật lịch sử.</p></details><details><summary>Khi nào nhân viên xem được lương?</summary><p>Khi quản lý hoàn tất đối chiếu và chốt bảng lương tháng. Mỗi nhân viên chỉ xem được bảng lương của chính mình.</p></details></div></section>
    <section class="company-location section-wrap" id="location">
        <div class="section-heading">
            <h2>Vị trí &amp; Văn phòng.<br>Trung tâm kết nối.</h2>
            <p>Trụ sở làm việc và tiếp nhận thông tin hỗ trợ thành viên đội ngũ, đối tác.</p>
        </div>
        <div class="location-grid">
            <div class="location-map">
                <div class="map-header">
                    <span><?= icon('catalog') ?> Học viện Công nghệ Bưu chính Viễn thông</span>
                    <a href="https://maps.google.com/?q=H%E1%BB%8Dc+vi%E1%BB%87n+C%C3%B4ng+ngh%E1%BB%87+B%C6%B0u+ch%C3%ADnh+Vi%E1%BB%85n+th%C3%B4ng" target="_blank" rel="noopener noreferrer">Mở Google Maps ↗</a>
                </div>
                <iframe 
                    src="https://www.openstreetmap.org/export/embed.html?bbox=105.7810%2C20.9760%2C105.7940%2C20.9850&amp;layer=mapnik&amp;marker=20.9806%2C105.7877" 
                    width="100%" 
                    height="100%" 
                    style="border:0;" 
                    loading="lazy" 
                    title="Bản đồ vị trí Học viện Công nghệ Bưu chính Viễn thông">
                </iframe>
            </div>
            <div class="location-card">
                <div class="location-item">
                    <span class="location-icon"><?= icon('catalog') ?></span>
                    <div>
                        <strong>Địa điểm làm việc &amp; Đào tạo</strong>
                        <p>Học viện Công nghệ Bưu chính Viễn thông (PTIT)<br>Km10, Đường Nguyễn Trãi, Phường Mộ Lao, Quận Hà Đông, TP. Hà Nội</p>
                    </div>
                </div>
                <div class="location-item">
                    <span class="location-icon"><?= icon('attendance') ?></span>
                    <div>
                        <strong>Giờ làm việc &amp; Tiếp nhận</strong>
                        <p>Thứ Hai – Thứ Sáu: 08:00 – 17:30<br><small style="color:var(--muted)">Nghỉ Thứ Bảy, Chủ Nhật và ngày Lễ Tết</small></p>
                    </div>
                </div>
                <div class="location-item">
                    <span class="location-icon"><?= icon('profile') ?></span>
                    <div>
                        <strong>Đường dây nóng &amp; Hỗ trợ</strong>
                        <p>Hotline: (024) 3756 2186 · 0912 345 678<br>Email hỗ trợ: nhansu@donghanh.vn</p>
                    </div>
                </div>
                <div class="location-note">
                    <small>Quản trị viên phụ trách hệ thống: <strong>Nguyễn Thị Ngọc Anh</strong></small>
                </div>
            </div>
        </div>
    </section>
</main>
<footer class="marketing-footer">
    <?php brand(); ?>
    <div>
        <span>Hệ thống Quản lý Nhân sự Đồng Hành</span>
        <small>© <?= date('Y') ?> Bản quyền thuộc về đội ngũ phát triển · Quản trị viên: Nguyễn Thị Ngọc Anh</small>
    </div>
    <div class="footer-contact-info">
        <span>Hotline: (024) 3888 9999</span>
        <small>Email: lienhe@donghanh.vn</small>
    </div>
</footer>
</body></html>
