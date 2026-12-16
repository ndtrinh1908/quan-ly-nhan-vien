<?php
if (!defined("WORKLY_ENTRY")) {
    http_response_code(403);
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title><?php echo e($titles[$page]); ?> · Workly</title>
        <link rel="stylesheet" href="assets/style.css?v=4" />
        <script src="assets/app.js" defer></script>
    </head>
    <body>
        <?php if ($user): ?>
            <aside>
                <a class="brand" href="index.php">
                    <b>w</b>
                    workly.
                </a>
                <small class="menu-label">KHÔNG GIAN LÀM VIỆC</small>
                <nav>
                    <?php foreach ([
                    "dashboard",
                    "employees",
                    "departments",
                    "positions",
                    "shifts",
                    "attendance",
                    "accounts",
                    "profile"
                    ] as $item): ?>
                        <?php
                        if (!isAdmin() && in_array($item, ["departments", "positions", "shifts", "accounts"])) {
                        continue;
                        }
                        ?>
                        <a class="<?php echo $page === $item ? "active" : ""; ?>" href="index.php?page=<?php echo $item; ?>">
                            <?php echo e($item === "shifts" ? "Quản lý ca" : $titles[$item]); ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
                <div class="sidebar-note">
                    Workly HR
                    <small>Quản lý nhân viên</small>
                </div>
            </aside>
        <?php endif; ?>
        <div class="<?php echo $user ? "workspace" : "guest"; ?>">
            <header>
                <span><?php echo $user ? e($titles[$page]) : "Workly · Kết nối đội ngũ"; ?></span>
                <?php if ($user): ?>
                    <div class="account">
                        <div>
                            <strong><?php echo e($user["ho_ten"]); ?></strong>
                            <small><?php echo isAdmin() ? "Quản trị viên" : "Nhân viên"; ?></small>
                        </div>
                        <form method="post" action="index.php">
                            <?php token(); ?>
                            <input type="hidden" name="action" value="logout" />
                            <button class="link-button">Đăng xuất</button>
                        </form>
                    </div>
                <?php else: ?>
                    <a class="button" href="index.php?page=login">Đăng nhập →</a>
                <?php endif; ?>
            </header>
            <main id="content">
                <?php if ($message): ?>
                    <div class="notice success" role="status"><?php echo e($message); ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="notice error" role="alert"><?php echo e($error); ?></div>
                <?php endif; ?>
                <?php if ($page === "public"): ?>
                    <?php require __DIR__ . "/public.php"; ?>
                <?php elseif ($page === "login"): ?>
                    <?php require __DIR__ . "/login.php"; ?>
                <?php elseif ($page === "dashboard"): ?>
                    <?php require __DIR__ . "/dashboard.php"; ?>
                <?php elseif ($page === "profile"): ?>
                    <?php require __DIR__ . "/profile.php"; ?>
                <?php else: ?>
                    <?php require __DIR__ . "/management.php"; ?>
                <?php endif; ?>
            </main>
            <footer>Workly HR · Quản lý nhân viên</footer>
        </div>
    </body>
</html>
