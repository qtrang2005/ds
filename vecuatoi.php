<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';
require_once __DIR__ . '/thuvien/thanhphan.php';

$tieuDeTrang = 'Vé Của Tôi - ' . TenCongTy;
require_once __DIR__ . '/thuvien/dautrang.php';

$pdo = KetNoiCSDL::LayKetNoi();
$lenh = $pdo->prepare("
    SELECT d.id, d.madon, d.trangthai, d.tongtien, r.ten AS tenrap, sc.giobatdau, p.tenphim
    FROM donhang d
    JOIN rap r ON d.marap = r.id
    LEFT JOIN suatchieu sc ON d.masuatchieu = sc.id
    LEFT JOIN phim p ON sc.maphim = p.id
    WHERE (d.kenhban = 'online' OR EXISTS (SELECT 1 FROM phieugiughe g WHERE g.madon=d.madon)) AND (d.maphien = ? OR d.nguoitao = ?)
    ORDER BY d.id DESC LIMIT 20
");
$lenh->execute([$_SESSION['maphien'], $nguoiDung['id'] ?? null]);
$danhSachDon = $lenh->fetchAll();
?>

<section class="max-w-4xl mx-auto px-4 pt-8">
  <h1 class="font-display font-extrabold text-3xl mb-2">Vé Của Tôi</h1>
  <p class="text-sm text-slate-400 mb-6">Vé đã đặt trong phiên hiện tại hoặc bằng tài khoản của bạn.</p>

  <?php if (empty($danhSachDon)): ?>
    <div class="p-8 rounded-2xl bg-white/5 border border-white/10 text-center text-sm text-slate-400">
      Chưa có vé để hiển thị. <a class="underline" href="lichchieu.php">Xem lịch chiếu</a> hoặc <a class="underline" href="dangnhap.php">đăng nhập</a>.
    </div>
  <?php else: ?>
    <div class="space-y-4">
      <?php foreach ($danhSachDon as $don): ?>
        <div class="p-5 rounded-2xl bg-white/5 border border-white/10 flex flex-wrap items-center justify-between gap-4">
          <div>
            <div class="flex items-center gap-2">
              <span class="font-bold text-sm text-amber-400"><?php echo LamSachDauRa($don['madon']); ?></span>
              <?php echo HuyHieuTrangThai((string)$don['trangthai']); ?>
            </div>
            <div class="font-display font-bold text-base mt-1"><?php echo LamSachDauRa($don['tenphim'] ?: 'Đơn bắp nước'); ?></div>
            <div class="text-xs text-slate-400"><?php echo LamSachDauRa($don['tenrap']); ?> • Tổng: <strong><?php echo DinhDangTien((int)$don['tongtien']); ?></strong></div>
          </div>
          <div class="flex gap-2">
            <a href="<?php echo LamSachDauRa(DuongDanGoc . '/datvethanhcong.php?madon=' . urlencode((string)$don['madon'])); ?>" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-semibold">Xem vé QR</a>
            <?php if ($don['trangthai']==='dathanhtoan'): ?>
              <a class="underline p-2" href="lienhe.php">Liên hệ hoàn vé</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>



<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
