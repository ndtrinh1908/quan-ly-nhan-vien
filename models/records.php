<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}

// Kiểm tra bản ghi có tồn tại theo tên bảng và ID hay không.
function recordExists($table, $id)
{
    return query("SELECT id FROM $table WHERE id=?", [$id])->fetch();
}

// Xóa một bản ghi trong bảng được chỉ định theo ID.
function deleteRecord($table, $id)
{
    return query("DELETE FROM $table WHERE id=?", [$id]);
}

// Cập nhật các cột của bản ghi bằng danh sách phép gán và giá trị truyền vào.
function updateRecord($table, $parts, $values)
{
    return query("UPDATE $table SET " . implode(",", $parts) . " WHERE id=?", $values);
}

// Xin khóa dùng chung của MySQL để tránh hai yêu cầu cấp mã nhân viên cùng lúc.
function lockEmployeeCode()
{
    return query("SELECT GET_LOCK('workly_employee_code',5)")->fetchColumn();
}

// Lấy phần số lớn nhất trong các mã NV hiện có, trả 0 nếu chưa có mã.
function lastEmployeeCode()
{
    return query("SELECT COALESCE(MAX(CAST(SUBSTRING(ma_nhan_vien,3) AS UNSIGNED)),0)
                                          FROM nhan_vien WHERE ma_nhan_vien REGEXP '^NV[0-9]+$'")->fetchColumn();
}

// Thêm một bản ghi vào bảng với các cột và dữ liệu được truyền vào.
function insertRecord($table, $columns, $marks, $data)
{
    return query("INSERT INTO $table ($columns) VALUES ($marks)", array_values($data));
}

// Nhả khóa cấp mã nhân viên sau khi xử lý xong.
function unlockEmployeeCode()
{
    return query("SELECT RELEASE_LOCK('workly_employee_code')");
}


// Lấy toàn bộ thông tin một bản ghi theo tên bảng và ID để hiển thị form sửa.
function findRecord($table, $id)
{
    return query("SELECT * FROM $table WHERE id=?", [$id])->fetch();
}

// Danh sách, bộ lọc và lựa chọn trên form.
// Lấy danh sách bản ghi theo quyền, tìm kiếm, bộ lọc và phân trang cho trang quản lý.
function getRecords($page, $table, $fields, $user, $filters)
{
    $admin = $user["vai_tro"] === "admin";
    $q = mb_substr(trim((string) ($filters["q"] ?? "")), 0, 100);
    $month = (string) ($filters["month"] ?? date("Y-m"));
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
        $month = date("Y-m");
    }
    $department = (int) ($filters["department"] ?? 0);
    $position = (int) ($filters["position"] ?? 0);
    $status = (string) ($filters["status"] ?? "");
    $where = [];
    $values = [];
    if ($page === "employees") {
        $from =
            "nhan_vien n JOIN phong_ban p ON p.id=n.phong_ban_id JOIN chuc_vu c ON c.id=n.chuc_vu_id LEFT JOIN ca_lam s ON s.id=n.ca_lam_id";
        $columns =
            "n.id,n.ma_nhan_vien,n.ho_ten,n.email,p.ten_phong_ban,c.ten_chuc_vu,CONCAT(s.ten_ca,' · ',TIME_FORMAT(s.gio_bat_dau,'%H:%i'),'–',TIME_FORMAT(s.gio_ket_thuc,'%H:%i'),IF(s.gio_ket_thuc<s.gio_bat_dau,' (hôm sau)','')) AS ca_lam";
        $visible = ["ma_nhan_vien", "ho_ten", "email", "ten_phong_ban", "ten_chuc_vu", "ca_lam"];
        if ($q !== "") {
            $where[] = "(n.ho_ten LIKE ? OR n.ma_nhan_vien LIKE ? OR n.email LIKE ?)";
            $values = ["%" . $q . "%", "%" . $q . "%", "%" . $q . "%"];
        }
        if ($department) {
            $where[] = "n.phong_ban_id=?";
            $values[] = $department;
        }
        if ($position) {
            $where[] = "n.chuc_vu_id=?";
            $values[] = $position;
        }
        if (!$admin) {
            $where[] = "n.id=?";
            $values[] = $user["nhan_vien_id"];
        }
        $order = "n.id DESC";
    } elseif ($page === "attendance") {
        $from = "cham_cong a JOIN nhan_vien n ON n.id=a.nhan_vien_id";
        $columns =
            "a.id,n.ho_ten,a.ngay_lam,a.vao_luc,a.ra_luc,a.trang_thai,CONCAT(a.ten_ca,' · ',TIME_FORMAT(a.ca_bat_dau,'%H:%i'),'–',TIME_FORMAT(a.ca_ket_thuc,'%H:%i'),IF(a.ca_ket_thuc<a.ca_bat_dau,' (hôm sau)','')) AS ca_lam";
        $visible = ["ho_ten", "ngay_lam", "ca_lam", "vao_luc", "ra_luc", "trang_thai"];
        $start = $month . "-01";
        $where[] = "a.ngay_lam>=? AND a.ngay_lam<?";
        $values = [$start, date("Y-m-d", strtotime($start . " +1 month"))];
        if ($q !== "") {
            $where[] = "(n.ho_ten LIKE ? OR n.ma_nhan_vien LIKE ?)";
            $values[] = "%" . $q . "%";
            $values[] = "%" . $q . "%";
        }
        if (!$admin) {
            $where[] = "n.id=?";
            $values[] = $user["nhan_vien_id"];
        }
        $order = "a.ngay_lam DESC,a.id DESC";
    } elseif ($page === "accounts") {
        $from = "tai_khoan t JOIN nhan_vien n ON n.id=t.nhan_vien_id";
        $columns = "t.id,t.ten_dang_nhap,n.ho_ten,t.vai_tro";
        $visible = ["ten_dang_nhap", "ho_ten", "vai_tro"];
        if ($q !== "") {
            $where[] = "(t.ten_dang_nhap LIKE ? OR n.ho_ten LIKE ?)";
            $values = ["%" . $q . "%", "%" . $q . "%"];
        }
        $order = "t.id DESC";
    } else {
        $from = $table;
        $columns = "*";
        $visible = $fields[$page];
        if ($q !== "") {
            $where[] = $visible[0] . " LIKE ?";
            $values = ["%" . $q . "%"];
        }
        $order = "id DESC";
    }
    // Chỉ cho sắp xếp theo các cột hiển thị đã khai báo, không nhận tên cột SQL tùy ý.
    $sort = in_array($filters["sort"] ?? "", $visible, true) ? $filters["sort"] : "";
    $direction = ($filters["dir"] ?? "asc") === "desc" ? "desc" : "asc";
    if ($sort !== "") {
        $idColumn =
            $page === "employees"
                ? "n.id"
                : ($page === "attendance"
                    ? "a.id"
                    : ($page === "accounts"
                        ? "t.id"
                        : "id"));
        $order = "`" . $sort . "` " . strtoupper($direction) . ", " . $idColumn . " DESC";
    }
    $condition = $where ? " WHERE " . implode(" AND ", $where) : "";
    $count = (int) query("SELECT COUNT(*) FROM $from$condition", $values)->fetchColumn();
    $pages = max(1, (int) ceil($count / 10));
    $number = min($pages, max(1, (int) ($filters["p"] ?? 1)));
    $offset = ($number - 1) * 10;
    $rows = query(
        "SELECT $columns FROM $from$condition ORDER BY $order LIMIT 10 OFFSET $offset",
        $values
    )->fetchAll();

    return compact(
        "q",
        "month",
        "department",
        "position",
        "status",
        "visible",
        "sort",
        "direction",
        "count",
        "pages",
        "number",
        "rows"
    );
}


// Lấy mảng ID và tên phòng ban cho danh sách lựa chọn trong form.
function departmentOptions()
{
    return query("SELECT id,ten_phong_ban FROM phong_ban ORDER BY ten_phong_ban")->fetchAll(
        PDO::FETCH_KEY_PAIR
    );
}

// Lấy mảng ID và tên chức vụ cho danh sách lựa chọn trong form.
function positionOptions()
{
    return query("SELECT id,ten_chuc_vu FROM chuc_vu ORDER BY ten_chuc_vu")->fetchAll(
        PDO::FETCH_KEY_PAIR
    );
}

// Lấy mảng ID và nhãn mã kèm tên nhân viên cho danh sách lựa chọn trong form.
function employeeOptions()
{
    return query(
        "SELECT id,CONCAT(ma_nhan_vien,' — ',ho_ten) FROM nhan_vien ORDER BY ho_ten"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Lấy danh sách ca kèm giờ để chọn trong hồ sơ nhân viên.
function shiftOptions()
{
    return query(
        "SELECT id,CONCAT(ten_ca,' · ',TIME_FORMAT(gio_bat_dau,'%H:%i'),'–',TIME_FORMAT(gio_ket_thuc,'%H:%i'),IF(gio_ket_thuc<gio_bat_dau,' (hôm sau)','')) FROM ca_lam ORDER BY gio_bat_dau,ten_ca"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
}
