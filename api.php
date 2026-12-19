<?php
// api.php - Backend quản lý sự kiện (PHP 7.4+ / MySQL hoặc MariaDB trong XAMPP)
//   GET  api.php                                -> schema + toàn bộ dữ liệu
//   POST api.php {action:"save",   t, key, data} -> thêm (key = null) hoặc sửa
//   POST api.php {action:"delete", t, key}       -> xóa
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

class ApiError extends Exception {
    public $status;
    public function __construct($msg, $status = 400) { parent::__construct($msg); $this->status = $status; }
}

function c($l, $t, $x = []) { return ['l' => $l, 't' => $t] + $x; }

$ST_SK = ['Nhap' => 'Nháp', 'Mo_ban' => 'Đang mở bán', 'Dang_dien_ra' => 'Đang diễn ra', 'Hoan_thanh' => 'Đã hoàn thành', 'Huy' => 'Đã hủy'];
$ST_DK = ['Cho_thanh_toan' => 'Chờ thanh toán', 'Da_thanh_toan' => 'Đã thanh toán', 'Huy' => 'Đã hủy'];

// ===== Lược đồ: danh sách bảng/cột được phép thao tác (frontend cũng dùng để dựng form) =====
$S = [
    'vai_tro' => ['label' => 'Vai trò', 'pk' => ['vai_tro_id'], 'auto' => true, 'name' => 'ten_vai_tro', 'order' => 'vai_tro_id', 'cols' => [
        'ten_vai_tro' => c('Tên vai trò', 'str', ['req' => 1, 'max' => 50]),
        'mo_ta'       => c('Mô tả', 'str', ['max' => 255]),
    ]],
    'chuc_vu' => ['label' => 'Chức vụ', 'pk' => ['chuc_vu_id'], 'auto' => true, 'name' => 'ten_chuc_vu', 'order' => 'chuc_vu_id', 'cols' => [
        'ten_chuc_vu' => c('Tên chức vụ', 'str', ['req' => 1, 'max' => 100]),
        'mo_ta'       => c('Mô tả', 'str', ['max' => 255]),
    ]],
    'loai_su_kien' => ['label' => 'Loại sự kiện', 'pk' => ['loai_su_kien_id'], 'auto' => true, 'name' => 'ten_loai', 'order' => 'loai_su_kien_id', 'cols' => [
        'ten_loai' => c('Tên loại', 'str', ['req' => 1, 'max' => 100]),
        'mo_ta'    => c('Mô tả', 'str', ['max' => 255]),
    ]],
    'nhan_vien' => ['label' => 'Nhân viên', 'pk' => ['nhan_vien_id'], 'auto' => true, 'name' => 'ho_ten', 'order' => 'nhan_vien_id', 'cols' => [
        'ho_ten'        => c('Họ tên', 'str', ['req' => 1, 'max' => 100]),
        'email'         => c('Email', 'str', ['max' => 100, 'email' => 1]),
        'so_dien_thoai' => c('Số điện thoại', 'str', ['max' => 15]),
        'ngay_vao_lam'  => c('Ngày vào làm', 'date'),
        'chuc_vu_id'    => c('Chức vụ', 'fk', ['ref' => 'chuc_vu', 'req' => 1]),
        'vai_tro_id'    => c('Vai trò', 'fk', ['ref' => 'vai_tro', 'req' => 1]),
        'dang_lam_viec' => c('Trạng thái', 'bool', ['on' => 'Đang làm việc', 'off' => 'Đã nghỉ']),
    ]],
    'khach_hang' => ['label' => 'Khách hàng', 'pk' => ['khach_hang_id'], 'auto' => true, 'name' => 'ho_ten', 'order' => 'khach_hang_id', 'cols' => [
        'ho_ten'        => c('Họ tên', 'str', ['req' => 1, 'max' => 100]),
        'email'         => c('Email', 'str', ['max' => 100, 'email' => 1]),
        'so_dien_thoai' => c('Số điện thoại', 'str', ['max' => 15]),
        'dia_chi'       => c('Địa chỉ', 'str', ['max' => 255]),
        'vai_tro_id'    => c('Vai trò', 'fk', ['ref' => 'vai_tro', 'req' => 1]),
    ]],
    'su_kien' => ['label' => 'Sự kiện', 'pk' => ['su_kien_id'], 'auto' => true, 'name' => 'ten_su_kien', 'order' => 'su_kien_id', 'cols' => [
        'ten_su_kien'     => c('Tên sự kiện', 'str', ['req' => 1, 'max' => 200]),
        'loai_su_kien_id' => c('Loại sự kiện', 'fk', ['ref' => 'loai_su_kien', 'req' => 1]),
        'gia'             => c('Giá vé (₫)', 'dec', ['req' => 1]),
        'so_cho_toi_da'   => c('Số chỗ tối đa', 'int', ['min' => 1]),
        'trang_thai'      => c('Trạng thái', 'enum', ['opts' => $ST_SK, 'def' => 'Nhap']),
        'mo_ta'           => c('Mô tả', 'text', ['list' => false]),
    ]],
    'lich_su_kien' => ['label' => 'Buổi diễn ra', 'pk' => ['lich_id'], 'auto' => true, 'order' => 'ngay, gio_bat_dau', 'cols' => [
        'su_kien_id'   => c('Sự kiện', 'fk', ['ref' => 'su_kien', 'req' => 1]),
        'ngay'         => c('Ngày', 'date', ['req' => 1]),
        'gio_bat_dau'  => c('Giờ bắt đầu', 'time', ['req' => 1]),
        'gio_ket_thuc' => c('Giờ kết thúc', 'time', ['req' => 1]),
        'dia_diem'     => c('Địa điểm', 'str', ['max' => 255]),
    ]],
    'phan_cong' => ['label' => 'Phân công', 'pk' => ['su_kien_id', 'nhan_vien_id'], 'auto' => false, 'order' => 'su_kien_id, nhan_vien_id', 'cols' => [
        'su_kien_id'   => c('Sự kiện', 'fk', ['ref' => 'su_kien', 'req' => 1]),
        'nhan_vien_id' => c('Nhân viên', 'fk', ['ref' => 'nhan_vien', 'req' => 1]),
        'nhiem_vu'     => c('Nhiệm vụ', 'str', ['max' => 100]),
    ]],
    'dang_ky' => ['label' => 'Đăng ký vé', 'pk' => ['dang_ky_id'], 'auto' => true, 'order' => 'ngay_dang_ky DESC, dang_ky_id DESC', 'cols' => [
        'khach_hang_id' => c('Khách hàng', 'fk', ['ref' => 'khach_hang', 'req' => 1]),
        'su_kien_id'    => c('Sự kiện', 'fk', ['ref' => 'su_kien', 'req' => 1]),
        'so_luong'      => c('Số vé', 'int', ['req' => 1, 'min' => 1]),
        'tong_tien'     => c('Tổng tiền (₫)', 'dec', ['hint' => 'Để trống để tự tính = số vé × giá vé']),
        'trang_thai'    => c('Trạng thái', 'enum', ['opts' => $ST_DK, 'def' => 'Cho_thanh_toan']),
    ]],
];

// ===== Kiểm tra và chuẩn hóa dữ liệu nhập =====
function clean($col, $v) {
    if ($col['t'] === 'bool') return filter_var($v, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    if (is_string($v)) $v = trim($v);
    if ($v === null || $v === '') {
        if (isset($col['def'])) return $col['def'];
        if (!empty($col['req'])) throw new ApiError('Vui lòng nhập: ' . $col['l']);
        return null;
    }
    switch ($col['t']) {
        case 'str':
        case 'text':
            $v = (string)$v;
            if (isset($col['max']) && mb_strlen($v) > $col['max']) throw new ApiError($col['l'] . ' tối đa ' . $col['max'] . ' ký tự');
            if (!empty($col['email']) && !filter_var($v, FILTER_VALIDATE_EMAIL)) throw new ApiError('Email không hợp lệ');
            return $v;
        case 'int':
        case 'fk':
            $i = filter_var($v, FILTER_VALIDATE_INT);
            $min = isset($col['min']) ? $col['min'] : ($col['t'] === 'fk' ? 1 : 0);
            if ($i === false || $i < $min) throw new ApiError($col['l'] . ' không hợp lệ');
            return $i;
        case 'dec':
            if (!is_numeric($v) || (float)$v < 0 || (float)$v >= 1e13) throw new ApiError($col['l'] . ' phải là số không âm');
            return round((float)$v, 2);
        case 'date':
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$v, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]))
                throw new ApiError($col['l'] . ' không hợp lệ');
            return $v;
        case 'time':
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', (string)$v)) throw new ApiError($col['l'] . ' không hợp lệ');
            return strlen($v) === 5 ? $v . ':00' : $v;
        case 'enum':
            if (!isset($col['opts'][$v])) throw new ApiError($col['l'] . ' không hợp lệ');
            return $v;
    }
    throw new ApiError('Kiểu dữ liệu không được hỗ trợ');
}

function keyOf($def, $key) {
    if (!is_array($key)) throw new ApiError('Thiếu khóa bản ghi');
    $k = [];
    foreach ($def['pk'] as $p) {
        if (!isset($key[$p])) throw new ApiError('Thiếu khóa bản ghi');
        $k[$p] = $key[$p];
    }
    return $k;
}

function tableOf($S, $in) {
    $t = isset($in['t']) ? $in['t'] : '';
    if (!is_string($t) || !isset($S[$t])) throw new ApiError('Bảng không hợp lệ');
    return $t;
}

function doSave($pdo, $S, $in) {
    $t = tableOf($S, $in);
    $def = $S[$t];
    $key = !empty($in['key']) ? keyOf($def, $in['key']) : null;
    $data = isset($in['data']) && is_array($in['data']) ? $in['data'] : [];

    $vals = [];
    foreach ($def['cols'] as $k => $col) {
        if ($key && in_array($k, $def['pk'], true)) continue;   // không sửa khóa chính
        $vals[$k] = clean($col, isset($data[$k]) ? $data[$k] : null);
    }

    // Quy tắc nghiệp vụ
    if ($t === 'lich_su_kien' && $vals['gio_ket_thuc'] <= $vals['gio_bat_dau']) {
        throw new ApiError('Giờ kết thúc phải sau giờ bắt đầu');
    }
    if ($t === 'dang_ky') {
        $st = $pdo->prepare('SELECT gia, so_cho_toi_da FROM su_kien WHERE su_kien_id = ?');
        $st->execute([$vals['su_kien_id']]);
        $ev = $st->fetch();
        if (!$ev) throw new ApiError('Sự kiện không tồn tại');
        if ($vals['tong_tien'] === null) $vals['tong_tien'] = round((float)$ev['gia'] * $vals['so_luong'], 2);
        if ($ev['so_cho_toi_da'] !== null && $vals['trang_thai'] !== 'Huy') {
            $sql = "SELECT COALESCE(SUM(so_luong), 0) FROM dang_ky WHERE su_kien_id = ? AND trang_thai <> 'Huy'";
            $par = [$vals['su_kien_id']];
            if ($key) { $sql .= ' AND dang_ky_id <> ?'; $par[] = $key['dang_ky_id']; }
            $q = $pdo->prepare($sql);
            $q->execute($par);
            $left = (int)$ev['so_cho_toi_da'] - (int)$q->fetchColumn();
            if ($vals['so_luong'] > $left) throw new ApiError('Chỉ còn ' . max($left, 0) . ' chỗ cho sự kiện này');
        }
    }

    if ($key) {
        $set = implode(', ', array_map(function ($k) { return "`$k` = ?"; }, array_keys($vals)));
        $where = implode(' AND ', array_map(function ($p) { return "`$p` = ?"; }, $def['pk']));
        $pdo->prepare("UPDATE `$t` SET $set WHERE $where")->execute(array_merge(array_values($vals), array_values($key)));
        return ['ok' => true];
    }
    $cols = implode(', ', array_map(function ($k) { return "`$k`"; }, array_keys($vals)));
    $ph = implode(', ', array_fill(0, count($vals), '?'));
    $pdo->prepare("INSERT INTO `$t` ($cols) VALUES ($ph)")->execute(array_values($vals));
    return ['ok' => true, 'id' => $pdo->lastInsertId()];
}

function doDelete($pdo, $S, $in) {
    $t = tableOf($S, $in);
    $def = $S[$t];
    $key = keyOf($def, isset($in['key']) ? $in['key'] : null);
    $where = implode(' AND ', array_map(function ($p) { return "`$p` = ?"; }, $def['pk']));
    $st = $pdo->prepare("DELETE FROM `$t` WHERE $where");
    $st->execute(array_values($key));
    if ($st->rowCount() === 0) throw new ApiError('Không tìm thấy bản ghi (có thể đã bị xóa)', 404);
    return ['ok' => true];
}

// ===== Xử lý yêu cầu =====
try {
    $configFile = __DIR__ . '/db_config.php';
    if (!is_readable($configFile)) {
        throw new ApiError('Thiếu db_config.php. Hãy tạo file cấu hình từ db_config.example.php trên hosting.', 500);
    }
    $cfg = require $configFile;
    if (!is_array($cfg)) {
        throw new ApiError('Cấu hình cơ sở dữ liệu không hợp lệ.', 500);
    }
    foreach (['host', 'port', 'db', 'user', 'pass'] as $field) {
        if (!isset($cfg[$field]) || $cfg[$field] === '') {
            throw new ApiError('Thiếu thông tin kết nối cơ sở dữ liệu: ' . $field, 500);
        }
    }

    $pdo = new PDO(
        "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['db']};charset=utf8mb4",
        $cfg['user'], $cfg['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $data = [];
        foreach ($S as $t => $def) {
            $data[$t] = $pdo->query("SELECT * FROM `$t` ORDER BY {$def['order']}")->fetchAll();
        }
        $le = [];
        try {   // ngày lễ lấy từ bảng lịch dim_ngay
            foreach ($pdo->query('SELECT ngay, ngay_le FROM dim_ngay WHERE ngay_le IS NOT NULL') as $r) $le[$r['ngay']] = $r['ngay_le'];
        } catch (PDOException $e) {}
        echo json_encode(['schema' => $S, 'data' => $data, 'le' => (object)$le], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (stripos(isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '', 'application/json') !== 0) {
        throw new ApiError('Yêu cầu không hợp lệ', 415);
    }
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) throw new ApiError('Dữ liệu gửi lên không hợp lệ');
    $action = isset($in['action']) ? $in['action'] : '';
    if ($action === 'save')        $res = doSave($pdo, $S, $in);
    elseif ($action === 'delete')  $res = doDelete($pdo, $S, $in);
    else throw new ApiError('Hành động không hợp lệ');
    echo json_encode($res, JSON_UNESCAPED_UNICODE);

} catch (ApiError $e) {
    http_response_code($e->status);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    $n = isset($e->errorInfo[1]) ? (int)$e->errorInfo[1] : 0;
    if (in_array($n, [1451, 1217], true))      { $code = 409; $msg = 'Không thể xóa vì còn dữ liệu liên quan (ví dụ đăng ký vé hoặc phân công). Hãy xóa dữ liệu đó trước, hoặc đổi trạng thái thay vì xóa.'; }
    elseif (in_array($n, [1452, 1216], true))  { $code = 400; $msg = 'Dữ liệu tham chiếu không tồn tại (khách hàng, sự kiện, vai trò... đã bị xóa?).'; }
    elseif ($n === 1062)                        { $code = 409; $msg = 'Dữ liệu bị trùng (email hoặc bản ghi này đã tồn tại).'; }
    elseif (in_array($n, [4025, 3819], true))  { $code = 400; $msg = 'Dữ liệu vi phạm ràng buộc kiểm tra của cơ sở dữ liệu.'; }
    else                                        { $code = 500; $msg = 'Lỗi cơ sở dữ liệu: ' . $e->getMessage(); }
    http_response_code($code);
    echo json_encode(['error' => $msg], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Lỗi máy chủ: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
