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
