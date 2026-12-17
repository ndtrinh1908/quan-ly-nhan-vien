-- WORKLY HR — CẤU TRÚC CƠ SỞ DỮ LIỆU
-- Tạo bảng danh mục trước, sau đó đến hồ sơ, tài khoản và bảng công.

-- 1. PHÒNG BAN: danh mục phòng ban trong công ty.
CREATE TABLE IF NOT EXISTS phong_ban (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    ten_phong_ban   TEXT COLLATE NOCASE NOT NULL UNIQUE,
    mo_ta           TEXT NOT NULL DEFAULT ''
);

-- 2. CHỨC VỤ: danh mục chức vụ của nhân viên.
CREATE TABLE IF NOT EXISTS chuc_vu (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    ten_chuc_vu     TEXT COLLATE NOCASE NOT NULL UNIQUE,
    mo_ta           TEXT NOT NULL DEFAULT ''
);

-- 3. CA LÀM: giờ kết thúc nhỏ hơn giờ bắt đầu là ca qua đêm.
CREATE TABLE IF NOT EXISTS ca_lam (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    ten_ca          TEXT COLLATE NOCASE NOT NULL UNIQUE,
    gio_bat_dau     TEXT NOT NULL,
    gio_ket_thuc    TEXT NOT NULL,

    CONSTRAINT ck_ca_khac_gio
        CHECK (gio_bat_dau <> gio_ket_thuc)
);

-- 4. NHÂN VIÊN: thông tin hồ sơ và ca cố định được gán.
CREATE TABLE IF NOT EXISTS nhan_vien (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    ma_nhan_vien    TEXT COLLATE NOCASE NOT NULL UNIQUE,
    ho_ten          TEXT NOT NULL,
    gioi_tinh TEXT CHECK (gioi_tinh IN ('Nam', 'Nữ', 'Khác')) NOT NULL,
    ngay_sinh       TEXT NOT NULL,
    so_dien_thoai   TEXT NOT NULL DEFAULT '',
    email           TEXT COLLATE NOCASE NOT NULL UNIQUE,
    dia_chi         TEXT NOT NULL DEFAULT '',
    phong_ban_id    INTEGER NOT NULL,
    chuc_vu_id      INTEGER NOT NULL,
    ca_lam_id       INTEGER NULL,
    ngay_vao_lam    TEXT NOT NULL,

    CONSTRAINT fk_nv_pb
        FOREIGN KEY (phong_ban_id) REFERENCES phong_ban(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_nv_cv
        FOREIGN KEY (chuc_vu_id) REFERENCES chuc_vu(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_nv_ca
        FOREIGN KEY (ca_lam_id) REFERENCES ca_lam(id)
        ON DELETE RESTRICT
);

-- 5. TÀI KHOẢN: một tài khoản cho mỗi nhân viên.
CREATE TABLE IF NOT EXISTS tai_khoan (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    ten_dang_nhap   TEXT COLLATE NOCASE NOT NULL UNIQUE,
    mat_khau        TEXT NOT NULL,
    vai_tro TEXT CHECK (vai_tro IN ('admin', 'nhan_vien')) NOT NULL DEFAULT 'nhan_vien',
    nhan_vien_id    INTEGER NOT NULL UNIQUE,

    CONSTRAINT fk_tk_nv
        FOREIGN KEY (nhan_vien_id) REFERENCES nhan_vien(id)
        ON DELETE CASCADE
);

-- 6. CHẤM CÔNG: ngày làm là ngày bắt đầu ca, kể cả ca qua đêm.
-- Tên và giờ ca được lưu riêng để giữ lịch sử khi nhân viên đổi ca.
-- vao_luc/ra_luc lưu ngày giờ thực tế; gio_vao/gio_ra phục vụ form nhập giờ.
CREATE TABLE IF NOT EXISTS cham_cong (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    nhan_vien_id    INTEGER NOT NULL,
    ngay_lam        TEXT NOT NULL,
    ten_ca          TEXT NULL,
    ca_bat_dau      TEXT NULL,
    ca_ket_thuc     TEXT NULL,
    gio_vao         TEXT NULL,
    gio_ra          TEXT NULL,
    vao_luc         TEXT NULL,
    ra_luc          TEXT NULL,
    trang_thai TEXT CHECK (trang_thai IN ('Đúng giờ', 'Đi muộn', 'Nghỉ phép', 'Vắng mặt'))
                    NOT NULL DEFAULT 'Đúng giờ',

    CONSTRAINT uq_nv_ngay UNIQUE (nhan_vien_id, ngay_lam),

    CONSTRAINT fk_cc_nv
        FOREIGN KEY (nhan_vien_id) REFERENCES nhan_vien(id)
        ON DELETE CASCADE,
    CONSTRAINT ck_cc_ngay_gio
        CHECK (ra_luc IS NULL OR (vao_luc IS NOT NULL AND ra_luc >= vao_luc))
);

CREATE INDEX IF NOT EXISTS idx_ngay ON cham_cong(ngay_lam);
