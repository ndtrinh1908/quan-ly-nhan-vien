<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}
?>
<section class="panel form-panel">
    <h2><?php echo $id ? "Cập nhật" : "Thêm mới"; ?> <?php echo e(mb_strtolower($titles[$page])); ?></h2>
    <form method="post" action="index.php" <?php echo $page === "employees" ? "data-ajax" : ""; ?>>
        <?php token(); ?>
        <input type="hidden" name="action" value="save" />
        <input type="hidden" name="module" value="<?php echo $page; ?>" />
        <input type="hidden" name="id" value="<?php echo $id; ?>" />
        <div class="form-grid">
            <?php foreach ($fields[$page] as $field): ?>
                <?php
                    $value = $record[$field] ?? "";
                    $required =
                        !in_array($field, [
                            "mo_ta",
                            "dia_chi",
                            "so_dien_thoai",
                            "gio_vao",
                            "gio_ra"
                        ]) && !($field === "mat_khau" && $id);
                ?>
                <label>
                    <?php echo e($labels[$field]); ?>
                    <?php if ($field === "mat_khau" && $id): ?>
                        <small>Để trống để giữ mật khẩu hiện tại</small>
                    <?php endif; ?>
                    <?php if (isset($options[$field])): ?>
                        <select name="<?php echo $field; ?>" required>
                            <option value="">Chọn <?php echo e(mb_strtolower($labels[$field])); ?></option>
                            <?php foreach ($options[$field] as $key => $label): ?>
                                <option value="<?php echo e($key); ?>" <?php echo (string) $value === (string) $key ? "selected" : ""; ?>>
                                    <?php echo e($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <?php
                            $type = "text";
                            if ($field === "email") {
                                $type = "email";
                            }
                            if ($field === "mat_khau") {
                                $type = "password";
                                $value = "";
                            }
                            if (in_array($field, ["ngay_sinh", "ngay_vao_lam", "ngay_lam"])) {
                                $type = "date";
                            }
                            if (in_array($field, ["gio_vao", "gio_ra", "gio_bat_dau", "gio_ket_thuc"])) {
                                $type = "time";
                                $value = substr((string) $value, 0, 5);
                            }
                        ?>
                        <input
                            type="<?php echo $type; ?>"
                            name="<?php echo $field; ?>"
                            value="<?php echo e($value); ?>"
                            maxlength="<?php echo $lengths[$field] ?? 255; ?>"
                            <?php echo $required ? "required" : ""; ?>
                        />
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="row-actions">
            <button class="button">Lưu thông tin</button>
            <a class="button secondary" href="index.php?page=<?php echo $page; ?>">
                Quay lại
            </a>
        </div>
    </form>
</section>
