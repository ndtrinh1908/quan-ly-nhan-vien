<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}
?>

<div class="heading overview-heading">
    <div>
        <small>WORKLY / TỔNG QUAN</small>
        <h2>Tổng quan</h2>
        <p>Mọi thông tin về đội ngũ, trong một góc nhìn.</p>
    </div>
    <span class="overview-date"><?php echo date("d/m/Y"); ?></span>
</div>
<section class="hero overview-hero">
    <div>
        <small>CÙNG NHAU PHÁT TRIỂN</small>
        <h1>Xin chào, <?php echo e($user["ho_ten"]); ?> <span>✦</span></h1>
        <p>Chúc bạn một ngày làm việc tràn đầy năng lượng.</p>
        <a class="hero-link" href="index.php?page=employees"><?php echo isAdmin() ? "Khám phá đội ngũ" : "Xem hồ sơ của bạn"; ?> ↗</a>
    </div>
    <div class="overview-art" aria-hidden="true">
        <div class="workly-card"><small>CON NGƯỜI LÀ TRỌNG TÂM</small><b>W</b><span>● &nbsp; ● &nbsp; ●</span></div>
    </div>
</section>
<section class="stats overview-stats" aria-label="Số liệu tổng quan">
    <?php foreach ([ [isAdmin() ? "Tổng nhân viên" : "Hồ sơ của bạn", $total, isAdmin() ? "Toàn bộ hồ sơ nhân viên" : "Thông tin cá nhân của bạn", "♙"], ["Số phòng ban", $departmentCount, "Các phòng ban trong công ty", "▦"], ["Đã vào ca hôm nay", $present, isAdmin() ? "Theo bảng chấm công hôm nay" : "Theo bảng chấm công của bạn", "◷"], ["Đi muộn hôm nay", $late, "Theo giờ bắt đầu ca được gán", "◴"] ] as [$label, $value, $note, $icon]): ?>
        <article class="panel">
            <div class="stat-top"><span><?php echo e($label); ?></span><span class="stat-icon" aria-hidden="true"><?php echo $icon; ?></span></div>
            <strong><?php echo $value; ?></strong>
            <p><?php echo e($note); ?></p>
        </article>
    <?php endforeach; ?>
</section>
<section class="panel list-panel">
    <div class="list-heading">
        <div>
            <h3><?php echo isAdmin() ? "Thành viên mới" : "Thông tin của bạn"; ?></h3>
            <p><?php echo isAdmin() ? "Những hồ sơ được thêm gần đây trong đội ngũ." : "Thông tin hồ sơ hiện tại của bạn."; ?></p>
        </div>
        <a class="button secondary small" href="index.php?page=employees">Xem tất cả ↗</a>
    </div>
    <div class="table-wrap overview-table">
        <table class="records-table">
            <thead>
                <tr><th>Mã nhân viên</th><th>Nhân viên</th><th>Phòng ban</th><th>Hồ sơ</th></tr></thead>
            <tbody>
                <?php foreach ($people as $person): ?>
                    <tr>
                        <td><?php echo e($person["ma_nhan_vien"]); ?></td>
                        <td>
                            <div class="employee-cell">
                                <span class="employee-avatar" aria-hidden="true"><?php echo e(mb_substr($person["ho_ten"], 0, 1)); ?></span>
                                <div><strong><?php echo e($person["ho_ten"]); ?></strong></div>
                            </div>
                        </td>
                        <td><span class="department-tag"><?php echo e($person["ten_phong_ban"]); ?></span></td>
                        <td><a class="text-link" href="index.php?page=employees&amp;q=<?php echo urlencode($person["ma_nhan_vien"]); ?>">Xem chi tiết →</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$people): ?>
                    <tr><td colspan="4" class="empty">Chưa có hồ sơ nhân viên.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
