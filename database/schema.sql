-- WORKLY HR — CẤU TRÚC CƠ SỞ DỮ LIỆU
-- Tạo bảng danh mục trước, sau đó đến hồ sơ, tài khoản và bảng công.

-- 1. PHÒNG BAN: danh mục phòng ban trong công ty.
CREATE TABLE IF NOT EXISTS phong_ban (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten_phong_ban   VARCHAR(120) NOT NULL UNIQUE,
    mo_ta           VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- 2. CHỨC VỤ: danh mục chức vụ của nhân viên.
CREATE TABLE IF NOT EXISTS chuc_vu (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten_chuc_vu     VARCHAR(120) NOT NULL UNIQUE,
    mo_ta           VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- 3. CA LÀM: giờ kết thúc nhỏ hơn giờ bắt đầu là ca qua đêm.
CREATE TABLE IF NOT EXISTS ca_lam (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten_ca          VARCHAR(120) NOT NULL UNIQUE,
    gio_bat_dau     TIME NOT NULL,
    gio_ket_thuc    TIME NOT NULL,

    CONSTRAINT ck_ca_khac_gio
        CHECK (gio_bat_dau <> gio_ket_thuc)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- 4. NHÂN VIÊN: thông tin hồ sơ và ca cố định được gán.
CREATE TABLE IF NOT EXISTS nhan_vien (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_nhan_vien    VARCHAR(30) NOT NULL UNIQUE,
    ho_ten          VARCHAR(120) NOT NULL,
    gioi_tinh       ENUM('Nam', 'Nữ', 'Khác') NOT NULL,
    ngay_sinh       DATE NOT NULL,
    so_dien_thoai   VARCHAR(20) NOT NULL DEFAULT '',
    email           VARCHAR(190) NOT NULL UNIQUE,
    dia_chi         VARCHAR(255) NOT NULL DEFAULT '',
    phong_ban_id    INT UNSIGNED NOT NULL,
    chuc_vu_id      INT UNSIGNED NOT NULL,
    ca_lam_id       INT UNSIGNED NULL,
    ngay_vao_lam    DATE NOT NULL,

    CONSTRAINT fk_nv_pb
        FOREIGN KEY (phong_ban_id) REFERENCES phong_ban(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_nv_cv
        FOREIGN KEY (chuc_vu_id) REFERENCES chuc_vu(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_nv_ca
        FOREIGN KEY (ca_lam_id) REFERENCES ca_lam(id)
        ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- 5. TÀI KHOẢN: một tài khoản cho mỗi nhân viên.
CREATE TABLE IF NOT EXISTS tai_khoan (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten_dang_nhap   VARCHAR(60) NOT NULL UNIQUE,
    mat_khau        VARCHAR(255) NOT NULL,
    vai_tro         ENUM('admin', 'nhan_vien') NOT NULL DEFAULT 'nhan_vien',
    nhan_vien_id    INT UNSIGNED NOT NULL UNIQUE,

    CONSTRAINT fk_tk_nv
        FOREIGN KEY (nhan_vien_id) REFERENCES nhan_vien(id)
        ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- 6. CHẤM CÔNG: ngày làm là ngày bắt đầu ca, kể cả ca qua đêm.
-- Tên và giờ ca được lưu riêng để giữ lịch sử khi nhân viên đổi ca.
-- vao_luc/ra_luc lưu ngày giờ thực tế; gio_vao/gio_ra phục vụ form nhập giờ.
CREATE TABLE IF NOT EXISTS cham_cong (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nhan_vien_id    INT UNSIGNED NOT NULL,
    ngay_lam        DATE NOT NULL,
    ten_ca          VARCHAR(120) NULL,
    ca_bat_dau      TIME NULL,
    ca_ket_thuc     TIME NULL,
    gio_vao         TIME NULL,
    gio_ra          TIME NULL,
    vao_luc         DATETIME NULL,
    ra_luc          DATETIME NULL,
    trang_thai      ENUM('Đúng giờ', 'Đi muộn', 'Nghỉ phép', 'Vắng mặt')
                    NOT NULL DEFAULT 'Đúng giờ',

    UNIQUE KEY uq_nv_ngay (nhan_vien_id, ngay_lam),
    INDEX idx_ngay (ngay_lam),

    CONSTRAINT fk_cc_nv
        FOREIGN KEY (nhan_vien_id) REFERENCES nhan_vien(id)
        ON DELETE CASCADE,
    CONSTRAINT ck_cc_ngay_gio
        CHECK (ra_luc IS NULL OR (vao_luc IS NOT NULL AND ra_luc >= vao_luc))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
