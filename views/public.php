<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}
?>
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
