<?php
head('Đăng nhập', 'login-page');
$isAdmin = ($_GET['role'] ?? '') === 'admin';
?>
<main class="login-layout" id="main-content">
    <section class="login-story">
        <?php brand(); ?>
        <div class="login-story-content">
            <h2>Cùng đội ngũ.<br>Trọn mỗi ngày.</h2>
            <p>Một không gian để công việc kết nối,<br>thời gian được ghi nhận và con người được quan tâm.</p>
            <img src="images/team.jpg" alt="Các đồng nghiệp cộng tác trong một ngày làm việc" width="800" height="534">
            <div class="login-story-footer"><span>Nhân sự rõ ràng.</span><span>Đội ngũ gắn kết.</span></div>
        </div>
        <a class="back-home" href="index.php">← Trở về trang giới thiệu</a>
    </section>
    <section class="login-form">
        <div class="login-form-inner">
            <div class="login-mobile-brand"><?php brand(); ?></div>
            <h1>Chào mừng trở lại.</h1>
            <p>Đăng nhập để bắt đầu ngày làm việc của bạn.</p>
            <?php notice(); formStart('login', 'login'); ?>
                <?php input('Tên đăng nhập hoặc email', 'username', ''); ?>
                <label for="login-password">Mật khẩu <span class="required-mark" aria-hidden="true">*</span></label>
                <div class="password-wrap"><input type="password" name="password" id="login-password" required autocomplete="current-password"><button type="button" class="password-toggle" aria-controls="login-password" aria-label="Hiện mật khẩu">Hiện</button></div>
                <button class="button full login-submit">Đăng nhập <?= icon('arrow') ?></button>
            </form>
        </div>
    </section>
</main>
</body></html>
