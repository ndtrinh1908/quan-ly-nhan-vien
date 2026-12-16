<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}
?>

<div class="heading">
    <div>
        <small>QUẢN LÝ</small>
        <h1><?php echo e($titles[$page]); ?></h1>
    </div>
    <?php if (isAdmin() && !$editing): ?>
        <a class="button" href="index.php?page=<?php echo $page; ?>&amp;new=1">
            ＋ Thêm mới
        </a>
    <?php endif; ?>
</div>
<?php if ($editing): ?>
    <?php require __DIR__ . "/form.php"; ?>
<?php else: ?>
    <?php if ($page === "attendance" && !isAdmin()): ?>
        <?php require __DIR__ . "/clock.php"; ?>
    <?php endif; ?>
    <?php require __DIR__ . "/list.php"; ?>
<?php endif; ?>
