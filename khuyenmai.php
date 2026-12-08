<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';

$tieuDeTrang = 'Khuyến Mãi & Ưu Đãi - ' . TenCongTy;
require_once __DIR__ . '/thuvien/dautrang.php';
$pdo = KetNoiCSDL::LayKetNoi();
$dsKm = $pdo->query("SELECT * FROM `khuyenmai` WHERE `trangthai` = 'hoatdong' ORDER BY `id` ASC")->fetchAll();
$dsMa = $pdo->query("SELECT `ma`, `loai`, `giatri`, `dontoithieu`, `ngayketthuc` FROM `magiamgia` WHERE `trangthai` = 'hoatdong'")->fetchAll();
?>

<section class="max-w-[1280px] mx-auto px-4 pt-8">
  <h1 class="font-display font-extrabold text-3xl md:text-4xl mb-6">Chương Trình Khuyến Mãi &amp; Mã Ưu Đãi</h1>

  <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
    <?php foreach ($dsKm as $km): ?>
      <div class="hieuunganh rounded-2xl bg-white/5 border border-white/10 overflow-hidden">
        <img src="<?php echo LamSachDauRa(DuongDanAnh($km['anh'])); ?>" alt="<?php echo LamSachDauRa($km['ten']); ?>" class="w-full h-44 object-cover" loading="lazy">
        <div class="p-5">
          <h2 class="font-display font-bold text-lg"><?php echo LamSachDauRa($km['ten']); ?></h2>
          <p class="text-xs text-slate-300 mt-1"><?php echo LamSachDauRa($km['mota']); ?></p>
          <p class="text-[11px] text-amber-400 mt-2">Điều kiện: <?php echo LamSachDauRa($km['dieukien']); ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <h2 class="font-display font-bold text-xl mb-3">Mã Giảm Giá Đang Áp Dụng</h2>
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <?php foreach ($dsMa as $m): ?>
      <div class="p-4 rounded-2xl bg-white/5 border border-dashed border-amber-400/50">
        <div class="font-display font-extrabold text-lg text-amber-400"><?php echo LamSachDauRa($m['ma']); ?></div>
        <div class="text-xs text-slate-300 mt-1">
          Giảm: <?php echo $m['loai'] === 'phantram' ? ((int)$m['giatri'] . '%') : DinhDangTien((int)$m['giatri']); ?> • Đơn tối thiểu <?php echo DinhDangTien((int)$m['dontoithieu']); ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
