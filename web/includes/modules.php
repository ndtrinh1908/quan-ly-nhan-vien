<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}

$tables = [
    "employees" => "nhan_vien",
    "departments" => "phong_ban",
    "positions" => "chuc_vu",
    "shifts" => "ca_lam",
    "accounts" => "tai_khoan",
    "attendance" => "cham_cong"
];
$titles = [
    "dashboard" => "Tổng quan",
    "employees" => "Nhân viên",
    "departments" => "Phòng ban",
    "positions" => "Chức vụ",
    "shifts" => "Ca làm việc",
    "accounts" => "Tài khoản",
    "attendance" => "Bảng công",
    "profile" => "Hồ sơ cá nhân",
    "login" => "Đăng nhập",
    "public" => "Giới thiệu"
];
$fields = [
    "employees" => [
        "ho_ten",
        "gioi_tinh",
        "ngay_sinh",
        "so_dien_thoai",
        "email",
        "dia_chi",
        "phong_ban_id",
        "chuc_vu_id",
        "ca_lam_id",
        "ngay_vao_lam"
    ],
    "departments" => ["ten_phong_ban", "mo_ta"],
    "positions" => ["ten_chuc_vu", "mo_ta"],
    "shifts" => ["ten_ca", "gio_bat_dau", "gio_ket_thuc"],
    "accounts" => ["ten_dang_nhap", "mat_khau", "vai_tro", "nhan_vien_id"],
    "attendance" => ["nhan_vien_id", "ngay_lam", "gio_vao", "gio_ra", "trang_thai"]
];
$labels = [
    "ho_ten" => "Họ và tên",
    "gioi_tinh" => "Giới tính",
    "ngay_sinh" => "Ngày sinh",
    "so_dien_thoai" => "Số điện thoại",
    "email" => "Email",
    "dia_chi" => "Địa chỉ",
    "phong_ban_id" => "Phòng ban",
    "chuc_vu_id" => "Chức vụ",
    "ngay_vao_lam" => "Ngày vào làm",
    "trang_thai" => "Trạng thái",
    "ten_phong_ban" => "Tên phòng ban",
    "mo_ta" => "Mô tả",
    "ten_chuc_vu" => "Tên chức vụ",
    "ten_dang_nhap" => "Tên đăng nhập",
    "mat_khau" => "Mật khẩu",
    "vai_tro" => "Vai trò",
    "nhan_vien_id" => "Nhân viên",
    "ngay_lam" => "Ngày làm",
    "gio_vao" => "Giờ vào",
    "gio_ra" => "Giờ ra",
    "vao_luc" => "Vào ca lúc",
    "ra_luc" => "Kết thúc lúc",
    "ten_ca" => "Tên ca",
    "gio_bat_dau" => "Giờ bắt đầu",
    "gio_ket_thuc" => "Giờ kết thúc",
    "ca_lam_id" => "Ca làm việc",
    "ca_lam" => "Ca làm việc",
    "ma_nhan_vien" => "Mã nhân viên"
];
$lengths = [
    "ho_ten" => 120,
    "email" => 190,
    "so_dien_thoai" => 20,
    "ten_phong_ban" => 120,
    "ten_chuc_vu" => 120,
    "ten_ca" => 120,
    "ten_dang_nhap" => 60,
    "mat_khau" => 72
];

// Quy tắc dùng chung khi hiển thị form và kiểm tra dữ liệu gửi lên.
$optionalFields = ["mo_ta", "dia_chi", "so_dien_thoai", "gio_vao", "gio_ra"];
$inputTypes = [
    "email" => "email",
    "mat_khau" => "password",
    "ngay_sinh" => "date",
    "ngay_vao_lam" => "date",
    "ngay_lam" => "date",
    "gio_vao" => "time",
    "gio_ra" => "time",
    "gio_bat_dau" => "time",
    "gio_ket_thuc" => "time"
];
