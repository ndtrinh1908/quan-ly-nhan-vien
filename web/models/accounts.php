<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}

// Lấy thông tin tài khoản theo ID kèm họ tên nhân viên liên kết.
function currentAccount($id)
{
    return query(
        'SELECT t.id, t.ten_dang_nhap, t.vai_tro, t.nhan_vien_id, n.ho_ten
                   FROM tai_khoan t JOIN nhan_vien n ON n.id=t.nhan_vien_id
                   WHERE t.id=?',
        [$id]
    )->fetch();
}

// Tìm tài khoản theo tên đăng nhập để kiểm tra đăng nhập.
function findAccount($name)
{
    return query("SELECT * FROM tai_khoan WHERE ten_dang_nhap=?", [$name])->fetch();
}

// Lấy chuỗi mật khẩu đã băm đang lưu của tài khoản.
function passwordHash($user)
{
    return query("SELECT mat_khau FROM tai_khoan WHERE id=?", [$user["id"]])->fetchColumn();
}

// Băm mật khẩu mới rồi cập nhật cho tài khoản được chỉ định.
function changePassword($new, $user)
{
    return query("UPDATE tai_khoan SET mat_khau=? WHERE id=?", [
        password_hash($new, PASSWORD_DEFAULT),
        $user["id"]
    ]);
}
