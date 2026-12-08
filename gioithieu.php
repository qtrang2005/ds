<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';

$tieuDeTrang = 'Giới Thiệu - ' . TenCongTy;
require_once __DIR__ . '/thuvien/dautrang.php';
$pdo = KetNoiCSDL::LayKetNoi();
$dsBoPhan = $pdo->query("SELECT `ten`, `mota` FROM `bophan` ORDER BY `id` ASC")->fetchAll();
?>

<section class="max-w-[1280px] mx-auto px-4 pt-8">
  <h1 class="font-display font-extrabold text-3xl md:text-4xl mb-3">Về <?php echo LamSachDauRa(TenCongTy); ?></h1>
  <p class="text-sm text-slate-300 max-w-3xl leading-relaxed mb-8">
    <?php echo LamSachDauRa(TenCongTy); ?> vận hành chuỗi cụm rạp chiếu phim tích hợp đặt vé trực tuyến, quầy bắp nước tươi ngon, quản lý kho nguyên liệu theo định mức công thức và hệ thống vận hành nội bộ đồng nhất trên toàn cụm.
  </p>

  <h2 class="font-display font-bold text-2xl mb-4">Cơ Cấu Các Bộ Phận Vận Hành</h2>
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
    <?php foreach ($dsBoPhan as $bp): ?>
      <div class="p-4 rounded-2xl bg-white/5 border border-white/10">
        <div class="font-display font-bold text-sm text-amber-400"><?php echo LamSachDauRa($bp['ten']); ?></div>
        <p class="text-xs text-slate-400 mt-1"><?php echo LamSachDauRa($bp['mota']); ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
