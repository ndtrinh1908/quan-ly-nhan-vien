<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}
?>
<section class="login">
    <div class="login-intro">
        <a class="brand" href="index.php">
            <b>w</b>
            workly.
        </a>
        <h1>
            Chào mừng
            <br />
            trở lại.
        </h1>
        <p>Không gian làm việc của đội ngũ.</p>
    </div>
    <div class="login-form">
        <h2>Đăng nhập hệ thống</h2>
        <p>Nhập tài khoản được cấp để tiếp tục.</p>
        <form method="post" action="index.php">
            <?php token(); ?>
            <input type="hidden" name="action" value="login" />
            <input type="hidden" name="page" value="login" />
            <label>
                Tên đăng nhập
                <input
                    name="ten_dang_nhap"
                    autocomplete="username"
                    maxlength="60"
                    required
                />
            </label>
            <label>
                Mật khẩu
                <input
                    type="password"
                    name="mat_khau"
                    autocomplete="current-password"
                    required
                />
            </label>
            <button class="button full">Đăng nhập →</button>
        </form>
        <a class="text-link" href="index.php">← Về trang giới thiệu</a>
    </div>
</section>
