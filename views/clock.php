<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}
?>

<section class="clock">
    <div>
        <strong>Ca làm việc hiện tại</strong>
        <small>
            <?php if ($today): ?>
                <?php echo e($today["ten_ca"] . " · " . substr($today["ca_bat_dau"], 0, 5) . "–" . substr($today["ca_ket_thuc"], 0, 5) . ($today["ca_ket_thuc"] < $today["ca_bat_dau"] ? " (hôm sau)" : "")); ?>
            <?php elseif ($assignedShift): ?>
                <?php echo e($assignedShift["ten_ca"] . " · " . substr($assignedShift["gio_bat_dau"], 0, 5) . "–" . substr($assignedShift["gio_ket_thuc"], 0, 5) . ($assignedShift["gio_ket_thuc"] < $assignedShift["gio_bat_dau"] ? " (hôm sau)" : "")); ?>
            <?php else: ?>
                Chưa được gán ca. Liên hệ quản trị viên.
            <?php endif; ?>
        </small>
        <small>Giờ vào <?php echo e($today["vao_luc"] ?? "—"); ?> · Giờ ra <?php echo e($today["ra_luc"] ?? "—"); ?></small>
    </div>
    <form method="post" action="index.php">
        <?php token(); ?>
        <input type="hidden" name="action" value="clock" />
        <input type="hidden" name="page" value="attendance" />
        <button
            class="button"
            name="direction"
            value="<?php echo $today ? "out" : "in"; ?>"
            <?php echo $today && ($today["gio_ra"] || !$today["gio_vao"]) ? "disabled" : ""; ?>
        >
            <?php echo $today ? "Kết thúc ca" : "Vào ca"; ?>
        </button>
    </form>
</section>
