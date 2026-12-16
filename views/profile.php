<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}
?>

<div class="heading"><h1>Hồ sơ cá nhân</h1></div>
<div class="two-columns">
    <section class="panel">
        <h2><?php echo e($profile["ho_ten"]); ?></h2>
        <dl>
            <?php foreach ([ "ma_nhan_vien", "email", "so_dien_thoai", "ngay_sinh", "dia_chi", "ten_phong_ban", "ten_chuc_vu", "ca_lam", "ngay_vao_lam" ] as $field): ?>
                <div>
                    <dt><?php echo e($labels[$field]); ?></dt>
                    <dd><?php echo e($profile[$field]); ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
    </section>
    <section class="panel">
        <h2>Đổi mật khẩu</h2>
        <form method="post" action="index.php">
            <?php token(); ?>
            <input type="hidden" name="action" value="password" />
            <input type="hidden" name="page" value="profile" />
            <label>
                Mật khẩu hiện tại
                <input type="password" name="old_password" required />
            </label>
            <label>
                Mật khẩu mới
                <input
                    type="password"
                    name="new_password"
                    minlength="10"
                    maxlength="72"
                    required
                />
            </label>
            <label>
                Xác nhận mật khẩu
                <input type="password" name="confirm_password" required />
            </label>
            <button class="button">Đổi mật khẩu</button>
        </form>
    </section>
</div>
