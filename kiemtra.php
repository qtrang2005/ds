<?php

if (!in_array(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', array('127.0.0.1', '::1'), true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');

$thieu = array();
if (PHP_VERSION_ID < 80000) {
    $thieu[] = 'Ứng dụng cần PHP 8.0 trở lên. Phiên bản đang chạy: ' . PHP_VERSION;
}
foreach (array('pdo_mysql', 'mbstring') as $extension) {
    if (!extension_loaded($extension)) {
        $thieu[] = 'Thiếu phần mở rộng PHP ' . $extension . '. Kiểm tra php.ini và khởi động lại Apache.';
    }
}

$ketQua = $thieu;
$daCaiDat = false;
if (!$thieu) {
    require_once __DIR__ . '/cauhinh/cauhinh.php';
    try {
        $mayChu = 'mysql:host=' . MayChuCSDL . ';port=' . CongCSDL . ';charset=utf8mb4';
        $pdo = new PDO($mayChu, NguoiDungCSDL, MatKhauCSDL, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
        $tenDb = str_replace('`', '``', TenCSDL);
        $pdo->exec('USE `' . $tenDb . '`');
        $pdo->query('SELECT hienthicongkhai FROM phim LIMIT 0')->closeCursor();
        $admin = $pdo->query("SELECT COUNT(*) FROM nguoidung WHERE vaitro = 'quantri'")->fetchColumn();
        $daCaiDat = (int)$admin > 0;
        $ketQua[] = $daCaiDat
            ? 'PHP và cơ sở dữ liệu đã kết nối được. CSDL đã có tài khoản quản trị.'
            : 'Cơ sở dữ liệu đã nhập, đang chờ tạo tài khoản quản trị.';
    } catch (PDOException $loi) {
        $ma = (int)(isset($loi->errorInfo[1]) ? $loi->errorInfo[1] : 0);
        switch ($ma) {
            case 1045:
                $ketQua[] = 'MySQL từ chối tài khoản kết nối. Kiểm tra tên tài khoản và mật khẩu trong cauhinh/cauhinh.php.';
                break;
            case 1049:
                $ketQua[] = 'Chưa tìm thấy CSDL ' . TenCSDL . '. Hãy mở trang cài đặt.';
                break;
            case 1146:
            case 1054:
                $ketQua[] = 'CSDL ' . TenCSDL . ' chưa đủ bảng hoặc đang dùng cấu trúc của phiên bản khác.';
                break;
            default:
                $ketQua[] = 'Chưa kết nối được MySQL theo cấu hình của web. Mã MySQL: ' . $ma . '. Kiểm tra MySQL trong XAMPP và cổng kết nối.';
        }
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kiểm tra Ngôi Sao Cinema</title>
</head>
<body style="font-family: 'Times New Roman', Times, serif; margin: 2rem">
    <h1>Kiểm tra Ngôi Sao Cinema</h1>
    <ul>
        <?php foreach ($ketQua as $dong): ?>
            <li><?= htmlspecialchars($dong, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
    </ul>
    <?php if (!$thieu): ?>
        <?php if ($daCaiDat): ?>
            <p><a href="index.php">Về trang chủ</a></p>
        <?php else: ?>
            <p><a href="caidat.php">Mở trình cài đặt</a></p>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>
