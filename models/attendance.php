<?php
if (!defined("WORKLY_ENTRY") && PHP_SAPI !== "cli") {
    http_response_code(403);
    exit;
}

// Khóa dòng nhân viên trong giao dịch để tránh xử lý đồng thời bị xung đột.
function lockEmployee($employeeId)
{
    return query("SELECT id FROM nhan_vien WHERE id=? FOR UPDATE", [$employeeId])->fetchColumn();
}

// Lấy ca được gán cho nhân viên; khóa dòng trong giao dịch khi bắt đầu chấm công.
function employeeShift($employeeId, $lock = false)
{
    return query(
        "SELECT c.* FROM nhan_vien n JOIN ca_lam c ON c.id=n.ca_lam_id WHERE n.id=?" .
            ($lock ? " FOR UPDATE" : ""),
        [$employeeId]
    )->fetch();
}

// Xác định ngày bắt đầu/kết thúc ca; giờ kết thúc nhỏ hơn đầu ca là ngày hôm sau.
function shiftWindow($day, $shift)
{
    $endDay =
        $shift["gio_ket_thuc"] < $shift["gio_bat_dau"]
            ? date("Y-m-d", strtotime($day . " +1 day"))
            : $day;
    return [
        "start" => $day . " " . $shift["gio_bat_dau"],
        "end" => $endDay . " " . $shift["gio_ket_thuc"]
    ];
}

// Đổi giờ nhập trong form thành ngày giờ thực tế và kiểm tra theo ca đã lưu.
function attendanceMoments($day, $shift, $in, $out)
{
    $window = shiftWindow($day, $shift);
    $night = $shift["gio_ket_thuc"] < $shift["gio_bat_dau"];
    $nextDay = date("Y-m-d", strtotime($day . " +1 day"));
    $arrival = $in ? ($night && $in < $shift["gio_bat_dau"] ? $nextDay : $day) . " " . $in : null;
    $departure = $out
        ? ($night && $out < $shift["gio_bat_dau"] ? $nextDay : $day) . " " . $out
        : null;
    if ($arrival && ($arrival < $window["start"] || $arrival > $window["end"])) {
        throw new RuntimeException("Giờ vào phải nằm trong khoảng ca được gán.");
    }
    if ($departure && (!$arrival || $departure < $arrival)) {
        throw new RuntimeException(
            "Giờ ra không thể trước giờ vào. Ca đêm có giờ ra buổi sáng thuộc ngày hôm sau."
        );
    }
    return ["vao_luc" => $arrival, "ra_luc" => $departure];
}

// Lấy bản ghi đang vào ca nhưng chưa kết thúc, kể cả ca bắt đầu từ hôm trước.
function openAttendance($employeeId)
{
    return query(
        "SELECT * FROM cham_cong WHERE nhan_vien_id=? AND vao_luc IS NOT NULL AND ra_luc IS NULL ORDER BY vao_luc DESC LIMIT 1",
        [$employeeId]
    )->fetch();
}

// Ghi giờ vào và ngày bắt đầu ca; ca sau nửa đêm được tính vào ca của hôm trước.
function clockIn($employeeId, $now = null)
{
    $now = $now ?? date("Y-m-d H:i:s");
    if (openAttendance($employeeId)) {
        throw new RuntimeException("Bạn còn ca chưa kết thúc. Hãy kết thúc ca trước.");
    }
    $shift = employeeShift($employeeId, true);
    if (!$shift) {
        throw new RuntimeException("Bạn chưa được gán ca làm. Liên hệ quản trị viên.");
    }
    $day = substr($now, 0, 10);
    if (
        $shift["gio_ket_thuc"] < $shift["gio_bat_dau"] &&
        substr($now, 11) <= $shift["gio_ket_thuc"]
    ) {
        $day = date("Y-m-d", strtotime($day . " -1 day"));
    }
    $window = shiftWindow($day, $shift);
    if ($now < $window["start"] || $now > $window["end"]) {
        throw new RuntimeException(
            "Chỉ vào ca trong khoảng " .
                substr($shift["gio_bat_dau"], 0, 5) .
                "–" .
                substr($shift["gio_ket_thuc"], 0, 5) .
                "."
        );
    }
    return query(
        "INSERT INTO cham_cong(nhan_vien_id,ngay_lam,gio_vao,trang_thai,ten_ca,ca_bat_dau,ca_ket_thuc,vao_luc) VALUES (?,?,?,?,?,?,?,?)",
        [
            $employeeId,
            $day,
            substr($now, 11),
            $now > $window["start"] ? "Đi muộn" : "Đúng giờ",
            $shift["ten_ca"],
            $shift["gio_bat_dau"],
            $shift["gio_ket_thuc"],
            $now
        ]
    );
}

// Kết thúc bản ghi đang mở, lưu đầy đủ ngày giờ ra để hỗ trợ ca qua đêm.
function clockOut($employeeId, $now = null)
{
    $now = $now ?? date("Y-m-d H:i:s");
    $record = openAttendance($employeeId);
    if (!$record || $now < $record["vao_luc"]) {
        throw new RuntimeException("Chưa vào ca hoặc giờ ra trước giờ vào.");
    }
    return query("UPDATE cham_cong SET gio_ra=?,ra_luc=? WHERE id=? AND ra_luc IS NULL", [
        substr($now, 11),
        $now,
        $record["id"]
    ]);
}


// Ưu tiên ca đang mở; nếu chưa vào ca thì tìm bản ghi theo ngày bắt đầu ca hiện tại.
function clockToday($user, $now = null)
{
    $open = openAttendance($user["nhan_vien_id"]);
    if ($open) {
        return $open;
    }
    $now = $now ?? date("Y-m-d H:i:s");
    $day = substr($now, 0, 10);
    $shift = employeeShift($user["nhan_vien_id"]);
    if (
        $shift &&
        $shift["gio_ket_thuc"] < $shift["gio_bat_dau"] &&
        substr($now, 11) <= $shift["gio_ket_thuc"]
    ) {
        $day = date("Y-m-d", strtotime($day . " -1 day"));
    }
    return query("SELECT * FROM cham_cong WHERE nhan_vien_id=? AND ngay_lam=?", [
        $user["nhan_vien_id"],
        $day
    ])->fetch();
}
