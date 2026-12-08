<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';

$tieuDeTrang = 'Thành Viên Ngôi Sao - ' . TenCongTy;
require_once __DIR__ . '/thuvien/dautrang.php';
$pdo = KetNoiCSDL::LayKetNoi();

$tvTim = null;
if ($nguoiDung) {
    $stmt = $pdo->prepare("SELECT `mathanhvien`, `hoten`, `hang`, `diemhientai`, `tongchitieu` FROM `thanhvien` WHERE `manguoidung` = :nd LIMIT 1");
    $stmt->execute(['nd' => $nguoiDung['id']]);
    $tvTim = $stmt->fetch() ?: null;
}
?>

<section class="max-w-[1280px] mx-auto px-4 pt-8">
  <h1 class="font-display font-extrabold text-3xl md:text-4xl mb-2">Hành Trình Thành Viên 4 Hạng</h1>
  <p class="text-sm text-slate-400 mb-8">Tích điểm mỗi đơn vé và bắp nước, nâng hạng Đồng • Bạc • Vàng • Kim Cương.</p>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-10">
    <div class="p-5 rounded-2xl bg-white/5 border border-amber-700/50"><div class="font-display font-bold text-lg text-amber-500">Hạng Đồng</div><p class="text-xs text-slate-300 mt-1">Tích 5% điểm thưởng, nhận ưu đãi sinh nhật.</p></div>
    <div class="p-5 rounded-2xl bg-white/5 border border-slate-400/50"><div class="font-display font-bold text-lg text-slate-200">Hạng Bạc</div><p class="text-xs text-slate-300 mt-1">Ưu đãi combo bắp nước và đổi điểm linh hoạt.</p></div>
    <div class="p-5 rounded-2xl bg-white/5 border border-yellow-400/60"><div class="font-display font-bold text-lg text-yellow-400">Hạng Vàng</div><p class="text-xs text-slate-300 mt-1">Tặng quà sinh nhật đặc biệt và ưu tiên sự kiện.</p></div>
    <div class="p-5 rounded-2xl bg-white/5 border border-cyan-400/60"><div class="font-display font-bold text-lg text-cyan-300">Hạng Kim Cương</div><p class="text-xs text-slate-300 mt-1">Đặc quyền cao nhất toàn cụm rạp Ngôi Sao.</p></div>
  </div>

  <div class="max-w-xl bg-white/5 border border-white/10 rounded-2xl p-6">
    <h2 class="font-display font-bold text-lg mb-3">Tra Cứu Hạng &amp; Điểm Thành Viên</h2>
    <?php if ($tvTim): ?>
      <div class="mt-4 p-4 rounded-xl bg-emerald-950/40 border border-emerald-700/50 text-xs space-y-1">
        <div>Họ tên: <strong><?php echo LamSachDauRa($tvTim['hoten']); ?></strong> (<?php echo LamSachDauRa($tvTim['mathanhvien']); ?>)</div>
        <div>Hạng hiện tại: <strong class="uppercase text-amber-400"><?php echo LamSachDauRa($tvTim['hang']); ?></strong> • Điểm: <strong><?php echo number_format((int)$tvTim['diemhientai']); ?></strong></div>
        <div>Tổng chi tiêu tích lũy: <strong><?php echo DinhDangTien((int)$tvTim['tongchitieu']); ?></strong></div>
      </div>
    <?php else: ?>
      <p class="mt-3 text-sm">Bạn có thể <a href="dangnhap.php" class="underline">đăng nhập tài khoản thành viên</a> để xem điểm.</p>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
