<?php

declare(strict_types=1);
if (PHP_VERSION_ID < 80000 || !extension_loaded('pdo_mysql') || !extension_loaded('mbstring')) {
    header('Location: kiemtra.php', true, 302);
    exit;
}

require_once __DIR__ . '/thuvien/hamchung.php';
require_once __DIR__ . '/thuvien/chongcsrf.php';

KhoiTaoPhienAnToan();

$thongbao = '';
$loaiThongBao = 'info';
$daCaiDat = false;
$daNhapCauTruc = false;
$pdoTmp = null;

$host = defined('MayChuCSDL') ? (string)MayChuCSDL : '127.0.0.1';
$port = defined('CongCSDL') ? (string)CongCSDL : '3306';
$dbName = defined('TenCSDL') ? (string)TenCSDL : 'hethongcumrap';
$user = defined('NguoiDungCSDL') ? (string)NguoiDungCSDL : 'root';
$pass = defined('MatKhauCSDL') ? (string)MatKhauCSDL : '';
$baseUrl = defined('DuongDanGoc') ? (string)DuongDanGoc : '/hethongcumrap';

function ThucThiTepSql(PDO $pdo, string $duongDanFile): void
{
    $raw = file_get_contents($duongDanFile);
    if ($raw === false) {
        throw new RuntimeException('Không đọc được nội dung tệp SQL.');
    }

    $raw = str_replace(["\r\n", "\r"], "\n", $raw);
    $raw = preg_replace('/\/\*[\s\S]*?\*\//', '', $raw) ?? $raw;
    $raw = preg_replace('/\ACREATE DATABASE\b[^;]+;\s*USE\s+`[a-zA-Z0-9_]+`;\s*/i', '', $raw) ?? $raw;

    $delimiter = ';';
    $boDem = '';
    $cacDong = explode("\n", $raw);

    foreach ($cacDong as $dong) {
        $dongTrim = trim($dong);
        if ($dongTrim === '' || str_starts_with($dongTrim, '--')) {
            continue;
        }

        if (preg_match('/^DELIMITER\s+(\S+)\s*$/i', $dongTrim, $m)) {
            $delimiter = $m[1];
            continue;
        }

        $boDem .= $dong . "\n";
        $boDemTrim = rtrim($boDem);

        if ($delimiter !== '' && str_ends_with($boDemTrim, $delimiter)) {
            $cauLenh = trim(substr($boDemTrim, 0, -strlen($delimiter)));
            $boDem = '';
            if ($cauLenh !== '') {
                $pdo->query($cauLenh)->closeCursor();
            }
        }
    }

    $conLai = trim($boDem);
    if ($conLai !== '') {
        $pdo->query($conLai)->closeCursor();
    }
}

try {
    $pdoTmp = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+07:00'",
    ]);

    $stmtKiemTra = $pdoTmp->prepare(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = :db AND table_name = 'nguoidung'"
    );
    $stmtKiemTra->execute(['db' => $dbName]);
    $daNhapCauTruc = (int)$stmtKiemTra->fetchColumn() > 0;
    if ($daNhapCauTruc) {
        $dbSafe = str_replace('`', '``', $dbName);
        $pdoTmp->exec("USE `{$dbSafe}`");
        $choQuanTri = $pdoTmp->query("SELECT giatri FROM cauhinhhethong WHERE khoa = 'caidat_cho_quantri'")->fetchColumn();
        $daCaiDat = $choQuanTri !== '1' || (int)$pdoTmp->query('SELECT COUNT(*) FROM nguoidung')->fetchColumn() > 0;
    }
} catch (Throwable $loi) {
    $thongbao = 'Không thể kết nối máy chủ MySQL: ' . htmlspecialchars($loi->getMessage(), ENT_QUOTES, 'UTF-8');
    $loaiThongBao = 'error';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['hanhdong'] ?? '') === 'caidat') {
    if (!KiemTraTokenCsrf($_POST['matokencsrf'] ?? '')) {
        $thongbao = 'Phiên cài đặt hết hạn. Hãy tải lại trang.';
        $loaiThongBao = 'error';
    } elseif (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'],true)) {
        $thongbao = 'Mở trình cài đặt trực tiếp qua localhost trên máy chủ.';
        $loaiThongBao = 'error';
    } elseif (!preg_match('/^[a-z0-9.]{3,60}$/D',(string)($_POST['taikhoan']??'')) ||
              strlen((string)($_POST['matkhau']??''))<12 || strlen((string)($_POST['matkhau']??''))>72) {
        $thongbao = 'Tên đăng nhập dùng 3–60 chữ thường hoặc số. Mật khẩu cần 12–72 byte.';
        $loaiThongBao = 'error';
    } elseif (!$pdoTmp) {
        $thongbao = 'Chưa có kết nối MySQL hợp lệ để thực hiện cài đặt.';
        $loaiThongBao = 'error';
    } elseif ($daCaiDat) {
        $thongbao = 'Hệ thống đã được cài đặt trước đó. Để bảo vệ dữ liệu, trình cài đặt tự động đã khóa.';
        $loaiThongBao = 'warning';
    } else {
        $fileSql = __DIR__ . '/csdl/hethongcumrap.sql';
        if (!is_file($fileSql)) {
            $thongbao = 'Không tìm thấy tệp cơ sở dữ liệu vận hành.';
            $loaiThongBao = 'error';
        } else {
            try {
                $dbSafe = str_replace('`', '``', $dbName);
                $pdoTmp->exec("CREATE DATABASE IF NOT EXISTS `{$dbSafe}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdoTmp->exec("USE `{$dbSafe}`");
                $pdoTmp->exec("SET @bo_qua_tai_khoan_mau = 1");
                ThucThiTepSql($pdoTmp, $fileSql);
                $pdoTmp->beginTransaction();
                $dangCho = $pdoTmp->query("SELECT giatri FROM cauhinhhethong WHERE khoa = 'caidat_cho_quantri' FOR UPDATE")->fetchColumn();
                if ($dangCho !== '1' || (int)$pdoTmp->query('SELECT COUNT(*) FROM nguoidung')->fetchColumn() > 0) {
                    throw new RuntimeException('Tài khoản quản trị đã được khởi tạo.');
                }
                $pdoTmp->prepare("INSERT INTO nguoidung (tendangnhap, matkhau, hoten, vaitro) VALUES (?, ?, ?, 'quantri')")
                    ->execute([(string)$_POST['taikhoan'], password_hash((string)$_POST['matkhau'], PASSWORD_BCRYPT), 'Quản trị Ngôi Sao Cinema']);
                $pdoTmp->exec("UPDATE cauhinhhethong SET giatri = '0' WHERE khoa = 'caidat_cho_quantri'");
                $pdoTmp->commit();

                $daCaiDat = true;
                $thongbao = 'Đã cài đặt cơ sở dữ liệu vận hành và tạo tài khoản quản trị. Bạn có thể truy cập cổng khán giả hoặc đăng nhập hệ thống nội bộ.';
                $loaiThongBao = 'success';
            } catch (Throwable $loi) {
                if ($pdoTmp->inTransaction()) {
                    $pdoTmp->rollBack();
                }
                $thongbao = 'Lỗi khi thực thi SQL: ' . htmlspecialchars($loi->getMessage(), ENT_QUOTES, 'UTF-8');
                $loaiThongBao = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ngôi Sao Cinema</title>
  <link rel="icon" type="image/webp" href="<?= DuongDanGoc ?>/taisan/anh/logo.webp?v=3">
  <link rel="stylesheet" href="<?= DuongDanGoc ?>/taisan/css/phongchu.css?v=23">
  <link rel="stylesheet" href="<?= DuongDanGoc ?>/taisan/css/tienich.css">
  <link rel="stylesheet" href="<?= DuongDanGoc ?>/taisan/css/rap.css">



</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4">
  <div class="max-w-2xl w-full bg-slate-900 border border-slate-800 rounded-2xl p-8 shadow-2xl">
    <div class="flex items-center gap-3 mb-6">
      <img src="<?= DuongDanGoc ?>/taisan/anh/logo.webp?v=3" class="w-12 h-12 logongoisao" alt="Ngôi Sao Cinema">
      <div>
        <h1 class="text-2xl font-bold text-white">Trình Cài Đặt Ngôi Sao Cinema</h1>
        <p class="text-sm text-slate-400">Khởi tạo cơ sở dữ liệu MariaDB/MySQL cho hệ thống vận hành</p>
      </div>
    </div>

    <?php if ($thongbao !== ''): ?>
      <div class="mb-6 p-4 rounded-xl border text-sm <?php
        echo $loaiThongBao === 'success' ? 'bg-emerald-950/60 border-emerald-700 text-emerald-200' :
            ($loaiThongBao === 'warning' ? 'bg-amber-950/60 border-amber-700 text-amber-200' :
            ($loaiThongBao === 'error' ? 'bg-rose-950/60 border-rose-700 text-rose-200' : 'bg-sky-950/60 border-sky-700 text-sky-200'));
      ?>">
        <?php echo $thongbao; ?>
      </div>
    <?php endif; ?>

    <div class="bg-slate-950/70 border border-slate-800 rounded-xl p-4 mb-6 text-sm space-y-2">
      <div class="flex justify-between">
        <span class="text-slate-400">Máy chủ / Cổng:</span>
        <span class="font-mono"><?php echo htmlspecialchars($host . ':' . $port, ENT_QUOTES, 'UTF-8'); ?></span>
      </div>
      <div class="flex justify-between">
        <span class="text-slate-400">Cơ sở dữ liệu:</span>
        <span class="font-mono"><?php echo htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8'); ?></span>
      </div>
      <div class="flex justify-between">
        <span class="text-slate-400">Trạng thái cài đặt:</span>
        <span class="font-semibold <?php echo $daCaiDat ? 'text-emerald-400' : 'text-amber-400'; ?>">
          <?php echo $daCaiDat ? 'Đã cài đặt (Đã khóa)' : 'Chưa cài đặt'; ?>
        </span>
      </div>
    </div>

    <?php if (!$daCaiDat): ?>
      <form method="post">
        <?= ONhapCsrf() ?>
          <input type="hidden" name="hanhdong" value="caidat">
        <label class="block mb-3">Tài khoản quản trị
          <input class="block mt-1 p-2 rounded w-full bg-slate-950" name="taikhoan" required pattern="[a-z0-9.]{3,60}" autocomplete="username">
        </label>
        <label class="block mb-4">Mật khẩu quản trị
          <input class="block mt-1 p-2 rounded w-full bg-slate-950" name="matkhau" type="password" minlength="12" maxlength="72" required autocomplete="new-password">
        </label>
        <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-rose-600 hover:bg-rose-500 font-semibold text-white transition cursor-pointer">
          Cài đặt Ngôi Sao Cinema
        </button>
      </form>
    <?php else: ?>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <a href="<?php echo htmlspecialchars($baseUrl . '/index.php', ENT_QUOTES, 'UTF-8'); ?>" class="text-center py-3 px-4 rounded-xl bg-rose-600 hover:bg-rose-500 font-semibold text-white transition">
          Vào Cổng Khán Giả
        </a>
        <a href="<?php echo htmlspecialchars($baseUrl . '/dangnhap.php?chuyentoi=' . urlencode($baseUrl . '/noibo/index.php'), ENT_QUOTES, 'UTF-8'); ?>" class="text-center py-3 px-4 rounded-xl bg-slate-800 hover:bg-slate-700 font-semibold text-white transition">
          Đăng Nhập Nội Bộ
        </a>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
