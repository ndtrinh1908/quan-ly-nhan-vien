<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}

if (!isAdmin() || !isset($tables[$page])) {
    throw new RuntimeException("Bạn không có quyền thực hiện.");
}
$table = $tables[$page];
$id = max(0, (int) ($_POST["id"] ?? 0));
if ($id && !recordExists($table, $id)) {
    throw new RuntimeException("Bản ghi không tồn tại.");
}
if ($action === "delete") {
    if (
        ($page === "accounts" && $id == $user["id"]) ||
        ($page === "employees" && $id == $user["nhan_vien_id"])
    ) {
        throw new RuntimeException("Không thể xóa tài khoản hoặc hồ sơ đang sử dụng.");
    }
    deleteRecord($table, $id);
    $message = "Đã xóa dữ liệu.";
} else {
    $data = [];
    foreach ($fields[$page] as $field) {
        $required = !in_array($field, [
            "mo_ta",
            "dia_chi",
            "so_dien_thoai",
            "gio_vao",
            "gio_ra"
        ]);
        if ($field === "mat_khau" && $id && empty($_POST[$field])) {
            continue;
        }
        $value = input($field, $lengths[$field] ?? 255, $required);
        if ($field === "email" && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException("Email không hợp lệ.");
        }
        if (
            in_array($field, ["ngay_sinh", "ngay_vao_lam", "ngay_lam"]) &&
            !validDate($value)
        ) {
            throw new RuntimeException("Ngày không hợp lệ.");
        }
        if ($field === "mat_khau") {
            if (mb_strlen($value) < 10 || strlen($value) > 72) {
                throw new RuntimeException("Mật khẩu cần 10 ký tự, tối đa 72 byte.");
            }
            $value = password_hash($value, PASSWORD_DEFAULT);
        }
        if (in_array($field, ["gio_vao", "gio_ra", "gio_bat_dau", "gio_ket_thuc"])) {
            if (
                $value !== "" &&
                !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $value)
            ) {
                throw new RuntimeException("Giờ không hợp lệ.");
            }
            if ($value === "") {
                $value = null;
            }
        }
        $data[$field] = $value;
    }
    if ($page === "shifts" && $data["gio_ket_thuc"] === $data["gio_bat_dau"]) {
        throw new RuntimeException(
            "Giờ bắt đầu và kết thúc phải khác nhau. Giờ kết thúc nhỏ hơn được hiểu là ngày hôm sau."
        );
    }
    if ($page === "employees" && !recordExists("ca_lam", (int) $data["ca_lam_id"])) {
        throw new RuntimeException("Vui lòng chọn ca làm hợp lệ.");
    }
    if (
        $page === "employees" &&
        $data["so_dien_thoai"] !== "" &&
        !preg_match('/^\+?[0-9 .()\-]{8,20}$/', $data["so_dien_thoai"])
    ) {
        throw new RuntimeException("Số điện thoại không hợp lệ.");
    }
    if (
        $page === "employees" &&
        ($data["ngay_sinh"] >= date("Y-m-d") ||
            $data["ngay_sinh"] >= $data["ngay_vao_lam"])
    ) {
        throw new RuntimeException("Ngày sinh phải trước hiện tại và ngày vào làm.");
    }
    if (
        $page === "accounts" &&
        $id == $user["id"] &&
        ($data["vai_tro"] !== "admin" || $data["nhan_vien_id"] != $user["nhan_vien_id"])
    ) {
        throw new RuntimeException("Không thể tự đổi quyền hoặc liên kết nhân viên.");
    }
    if ($page === "attendance") {
        if ($data["ngay_lam"] > date("Y-m-d")) {
            throw new RuntimeException("Không chấm công cho ngày tương lai.");
        }
        $existing = $id ? findRecord("cham_cong", $id) : false;
        $same =
            $existing &&
            $existing["nhan_vien_id"] == $data["nhan_vien_id"] &&
            $existing["ngay_lam"] === $data["ngay_lam"];
        $shift = $same
            ? [
                "ten_ca" => $existing["ten_ca"],
                "gio_bat_dau" => $existing["ca_bat_dau"],
                "gio_ket_thuc" => $existing["ca_ket_thuc"]
            ]
            : employeeShift((int) $data["nhan_vien_id"]);
        if (!$shift) {
            throw new RuntimeException("Nhân viên chưa được gán ca làm.");
        }
        $data["ten_ca"] = $shift["ten_ca"];
        $data["ca_bat_dau"] = $shift["gio_bat_dau"];
        $data["ca_ket_thuc"] = $shift["gio_ket_thuc"];
        foreach (["gio_vao", "gio_ra"] as $field) {
            if ($data[$field] && strlen($data[$field]) === 5) {
                $data[$field] .= ":00";
            }
        }
        $moments = attendanceMoments(
            $data["ngay_lam"],
            $shift,
            $data["gio_vao"],
            $data["gio_ra"]
        );
        $data = array_merge($data, $moments);
        if ($data["vao_luc"]) {
            $window = shiftWindow($data["ngay_lam"], $shift);
            $data["trang_thai"] =
                $data["vao_luc"] > $window["start"] ? "Đi muộn" : "Đúng giờ";
        }
        $absent = in_array($data["trang_thai"], ["Nghỉ phép", "Vắng mặt"]);
        if (
            ($absent && ($data["gio_vao"] || $data["gio_ra"])) ||
            (!$absent && !$data["gio_vao"])
        ) {
            throw new RuntimeException("Trạng thái và giờ chấm công chưa phù hợp.");
        }
    }
    if ($id) {
        $parts = [];
        foreach (array_keys($data) as $field) {
            $parts[] = "$field=?";
        }
        $values = array_values($data);
        $values[] = $id;
        updateRecord($table, $parts, $values);
    } else {
        // Giữ cấp mã NV theo số thứ tự khi hai người thêm gần cùng lúc.
        $lock = false;
        try {
            if ($page === "employees") {
                $lock = (int) lockEmployeeCode() === 1;
                if (!$lock) {
                    throw new RuntimeException("Đang cấp mã nhân viên. Hãy thử lại.");
                }
                $last = (int) lastEmployeeCode();
                $data["ma_nhan_vien"] = sprintf("NV%03d", $last + 1);
            }
            $columns = implode(",", array_keys($data));
            $marks = implode(",", array_fill(0, count($data), "?"));
            insertRecord($table, $columns, $marks, $data);
        } finally {
            if ($lock) {
                unlockEmployeeCode();
            }
        }
    }
}
