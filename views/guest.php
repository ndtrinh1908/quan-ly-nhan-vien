<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}
?>
<?php if ($page === "login"): ?>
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
<?php else: ?>
    <section class="hero">
        <small>WORKLY HR</small>
        <h1>
            Con người tốt.
            <br />
            Đội ngũ vững mạnh.
        </h1>
        <p>Một nơi để tìm hiểu tổ chức và kết nối các phòng ban.</p>
        <a class="button" href="#departments">Khám phá phòng ban ↓</a>
    </section>
    <div class="heading"><h2>Các phòng ban</h2></div>
    <section class="cards" id="departments">
        <?php foreach ($departments as $department): ?>
            <article class="panel">
                <span class="icon">▦</span>
                <h2><?php echo e($department["ten_phong_ban"]); ?></h2>
                <p><?php echo e($department["mo_ta"]); ?></p>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
