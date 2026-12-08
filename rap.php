<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';
require_once __DIR__ . '/thuvien/thanhphan.php';

$tieuDeTrang = 'Hệ Thống Cụm Rạp - ' . TenCongTy;
require_once __DIR__ . '/thuvien/dautrang.php';
$pdo = KetNoiCSDL::LayKetNoi();
$dsRap = $pdo->query("
    SELECT r.*, (SELECT COUNT(*) FROM `phongchieu` pc WHERE pc.marap = r.id) AS sophong
    FROM `rap` r WHERE r.trangthai = 'hoatdong' ORDER BY r.id ASC
")->fetchAll();
?>

<section class="max-w-[1280px] mx-auto px-4 pt-8">
  <h1 class="font-display font-extrabold text-3xl md:text-4xl mb-2">Hệ thống rạp Ngôi Sao Cinema</h1>
  <p class="text-sm text-slate-400 mb-8"><?= count($dsRap) ?> cụm rạp · Xem địa chỉ, giờ mở cửa và lịch chiếu.</p>

  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <?php foreach ($dsRap as $r): ?>
      <div class="rounded-2xl bg-white/5 border border-white/10 overflow-hidden">
        <div class="hieuunganh h-52">
          <img src="<?php echo LamSachDauRa(DuongDanAnh($r['anh'])); ?>" alt="<?php echo LamSachDauRa($r['ten']); ?>" class="w-full h-full object-cover" loading="lazy">
        </div>
        <div class="p-5 space-y-3">
          <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-xl"><?php echo LamSachDauRa($r['ten']); ?></h2>
            <span class="px-2.5 py-1 rounded-full bg-rose-600/20 text-rose-300 text-xs font-bold"><?php echo (int)$r['sophong']; ?> phòng chiếu</span>
          </div>
          <p class="text-xs text-slate-300"><?php echo LamSachDauRa($r['diachi']); ?> • Giờ mở cửa: <?php echo substr((string)$r['giomocua'], 0, 5); ?> - <?php echo substr((string)$r['giodongcua'], 0, 5); ?></p>
          <p class="text-xs text-slate-400"><?php echo LamSachDauRa($r['mota']); ?></p>
          <div class="flex flex-wrap gap-1.5">
            <?php foreach (explode(',', (string)$r['tienich']) as $ti): ?>
              <span class="px-2.5 py-1 rounded bg-white/10 text-[11px]"><?php echo LamSachDauRa(trim($ti)); ?></span>
            <?php endforeach; ?>
          </div>
          <div class="pt-2">
            <a href="<?php echo LamSachDauRa(DuongDanGoc . '/lichchieu.php?marap=' . (int)$r['id']); ?>" class="nutchinh inline-block px-4 py-2 rounded-xl text-xs font-bold">Xem lịch chiếu tại rạp</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
