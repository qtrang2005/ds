<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';
require_once __DIR__ . '/thuvien/chongcsrf.php';
require_once __DIR__ . '/thuvien/phanquyen.php';
require_once __DIR__ . '/thuvien/nhatky.php';

KhoiTaoPhienAnToan();
$loi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!KiemTraGioiHanTanSuat('dangnhap_hethong', 10, 300)) {
        $loi = 'Bạn đã thử đăng nhập quá nhiều lần. Vui lòng thử lại sau 5 phút.';
    } elseif (!KiemTraTokenCsrf($_POST['matokencsrf'] ?? '')) {
        $loi = 'Mã bảo mật CSRF không hợp lệ.';
    } else {
        $tenDangNhap = trim((string)($_POST['tendangnhap'] ?? ''));
        $matKhau = (string)($_POST['matkhau'] ?? '');

        if ($tenDangNhap === '' || $matKhau === '') {
            $loi = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
        } else {
            $pdo = KetNoiCSDL::LayKetNoi();
            $stmt = $pdo->prepare("SELECT * FROM `nguoidung` WHERE `tendangnhap` = :tdn LIMIT 1");
            $stmt->execute(['tdn' => $tenDangNhap]);
            $nd = $stmt->fetch();

            $tuMayChu = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'],true);
            if ($nd && ($tuMayChu || !TaiKhoanCaiMauCu((string)$nd['matkhau'])) && $nd['trangthai'] === 'hoatdong' && password_verify($matKhau, (string)$nd['matkhau'])) {
                session_regenerate_id(true);
                $_SESSION['manguoidung'] = (int)$nd['id'];
                $_SESSION['phienban'] = (int)$nd['phienban'];
                $_SESSION['vaitro'] = (string)$nd['vaitro'];
                $_SESSION['tendangnhap'] = $nd['tendangnhap'];
                $_SESSION['hoten'] = $nd['hoten'];
                $_SESSION['hoatdongcuoi'] = time();
                $nhanvien = $pdo->prepare("SELECT id, marap FROM nhanvien WHERE manguoidung = ?");
                $nhanvien->execute([$nd['id']]);
                $phancong = $nhanvien->fetch();
                $_SESSION['marap'] = isset($phancong['marap']) ? (int)$phancong['marap'] : null;
                $_SESSION['manhanvien'] = isset($phancong['id']) ? (int)$phancong['id'] : null;
                unset($_SESSION['raplamviec']);
                $pdo->prepare("UPDATE `nguoidung` SET `landangnhapcuoi` = NOW() WHERE `id` = :id")->execute(['id' => $nd['id']]);
                GhiNhatKy($pdo, 'dang_nhap', 'nguoidung', (string)$nd['id'], null, ['tendangnhap' => $tenDangNhap], null, (int)$nd['id']);

                if ($nd['vaitro'] === 'khachhang') {
                    header('Location: ' . DuongDanGoc . '/vecuatoi.php');
                } else {
                    header('Location: ' . DuongDanGoc . '/noibo/index.php');
                }
                exit;
            }
            $loi = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
        }
    }
}

$tieuDeTrang = 'Đăng Nhập Hệ Thống - ' . TenCongTy;
require_once __DIR__ . '/thuvien/dautrang.php';
?>

<section class="congdangnhap max-w-md mx-auto px-4 pt-12 pb-8">
  <div class="bg-white/5 border border-white/10 rounded-2xl p-6 md:p-8 shadow-2xl">
    <img class="logodangnhap" src="<?= DuongDanGoc ?>/taisan/anh/logo.webp?v=3" alt="" width="60" height="60">
    <h1 class="font-display font-extrabold text-2xl text-center mb-1">Đăng nhập</h1>
    <p class="text-xs text-slate-400 text-center mb-6">Sử dụng tài khoản Ngôi Sao Cinema của bạn</p>

    <?php if ($loi !== ''): ?>
      <div class="mb-4 p-3.5 rounded-xl bg-rose-950/70 border border-rose-500 text-xs text-rose-200"><?php echo LamSachDauRa($loi); ?></div>
    <?php endif; ?>

    <form method="post" class="space-y-4">
      <?php echo ONhapCsrf(); ?>
      <div>
        <label for="otendangnhap" class="block text-xs font-semibold text-slate-300 mb-1">Tên đăng nhập</label>
        <input type="text" id="otendangnhap" name="tendangnhap" required autocomplete="username" class="w-full bg-slate-900 border border-white/15 rounded-xl px-3.5 py-2.5 text-sm">
      </div>
      <div>
        <label for="omatkhau" class="block text-xs font-semibold text-slate-300 mb-1">Mật khẩu</label>
        <input type="password" id="omatkhau" name="matkhau" required autocomplete="current-password" class="w-full bg-slate-900 border border-white/15 rounded-xl px-3.5 py-2.5 text-sm">
      </div>
      <button type="submit" class="nutchinh w-full py-3 rounded-xl text-sm font-bold cursor-pointer">Đăng nhập</button>
    </form>


  </div>
</section>


<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
