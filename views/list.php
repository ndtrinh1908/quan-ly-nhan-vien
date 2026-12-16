<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}
?>
<section class="panel list-panel">
    <div class="list-heading">
        <div>
            <h3>Danh sách <?php echo e(mb_strtolower($titles[$page])); ?> <span class="count"><?php echo $count; ?></span></h3>
        </div>
        <span class="list-label">WORKLY / QUẢN LÝ</span>
    </div>
    <form class="filters" method="get">
        <input type="hidden" name="page" value="<?php echo $page; ?>" />
        <?php if ($sort !== ""): ?>
            <input type="hidden" name="sort" value="<?php echo e($sort); ?>" />
            <input type="hidden" name="dir" value="<?php echo e($direction); ?>" />
        <?php endif; ?>
        <input name="q" value="<?php echo e($q); ?>" placeholder="Tìm tên, mã hoặc thông tin..." aria-label="Tìm kiếm" />
        <?php if ($page === "employees"): ?>
            <select name="department">
                <option value="">Tất cả phòng ban</option>
                <?php foreach ($options["phong_ban_id"] as $key => $label): ?>
                    <option value="<?php echo $key; ?>" <?php echo $department == $key ? "selected" : ""; ?>>
                        <?php echo e($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="position" aria-label="Lọc theo chức vụ">
                <option value="">Tất cả chức vụ</option>
                <?php foreach ($options["chuc_vu_id"] as $key => $label): ?>
                    <option value="<?php echo $key; ?>" <?php echo $position == $key ? "selected" : ""; ?>>
                        <?php echo e($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>

        <?php endif; ?>
        <?php if ($page === "attendance"): ?>
            <input type="month" name="month" value="<?php echo e($month); ?>" />
        <?php endif; ?>
        <button class="button secondary">Lọc</button>
        <a class="text-link" href="index.php?page=<?php echo $page; ?>">Đặt lại</a>
    </form>
    <div class="table-wrap">
        <table class="records-table">
            <thead>
                <tr>
                    <?php foreach ($visible as $field): ?>
                        <?php
                            $sortParams = $_GET;
                            $sortParams["sort"] = $field;
                            $sortParams["dir"] = $sort === $field && $direction === "asc" ? "desc" : "asc";
                            $sortParams["p"] = 1;
                        ?>
                        <th aria-sort="<?php echo $sort === $field ? ($direction === "asc" ? "ascending" : "descending") : "none"; ?>">
                            <a class="sort-link" href="index.php?<?php echo e(http_build_query($sortParams)); ?>" title="Sắp xếp <?php echo $sortParams["dir"] === "asc" ? "tăng dần" : "giảm dần"; ?>">
                                <?php echo e($labels[$field]); ?>
                                <span aria-hidden="true"><?php echo $sort === $field ? ($direction === "asc" ? "↑" : "↓") : "↕"; ?></span>
                            </a>
                        </th>
                    <?php endforeach; ?>
                    <?php if (isAdmin()): ?>
                        <th>Thao tác</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($visible as $field): ?>
                            <td>
                                <?php if ($page === "employees" && $field === "ho_ten"): ?>
                                    <div class="employee-cell">
                                        <span class="employee-avatar tone-<?php echo $row["id"] % 4; ?>" aria-hidden="true"><?php echo e(mb_substr($row["ho_ten"], 0, 1)); ?></span>
                                        <div>
                                            <strong><?php echo e($row["ho_ten"]); ?></strong>
                                        </div>
                                    </div>
                                <?php elseif ($field === "ten_phong_ban"): ?>
                                    <span class="department-tag"><?php echo e($row[$field]); ?></span>
                                <?php elseif ($field === "trang_thai"): ?>
                                    <span class="badge"><?php echo e($row[$field]); ?></span>
                                <?php else: ?>
                                    <?php echo e($row[$field] ?? "—"); ?>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <?php if (isAdmin()): ?>
                            <td>
                                <div class="row-actions">
                                    <a
                                        class="text-link"
                                        href="index.php?page=<?php echo $page; ?>&amp;edit=<?php echo $row["id"]; ?>"
                                    >
                                        Sửa
                                    </a>
                                    <form
                                        method="post"
                                        action="index.php"
                                        data-confirm="Xóa bản ghi này? Nếu xóa nhân viên, tài khoản và bảng công liên quan cũng bị xóa."
                                        <?php echo $page === "employees" ? "data-ajax" : ""; ?>
                                    >
                                        <?php token(); ?>
                                        <input type="hidden" name="action" value="delete" />
                                        <input
                                            type="hidden"
                                            name="module"
                                            value="<?php echo $page; ?>"
                                        />
                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?php echo $row["id"]; ?>"
                                        />
                                        <button class="link-button danger">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr><td colspan="10" class="empty">Chưa có dữ liệu phù hợp.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="pagination">
        <span>
            <?php echo $count; ?> bản ghi · Trang <?php echo $number; ?> /
            <?php echo $pages; ?>
        </span>
        <?php foreach (["← Trước" => max(1, $number - 1), "Sau →" => min($pages, $number + 1)] as $label => $target): ?>
            <?php
                $params = $_GET;
                $params["p"] = $target;
            ?>
            <a href="index.php?<?php echo e(http_build_query($params)); ?>"><?php echo e($label); ?></a>
        <?php endforeach; ?>
    </div>
</section>
