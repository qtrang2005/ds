<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';

$tieuDeTrang = 'Tin Tức Điện Ảnh - ' . TenCongTy;
require_once __DIR__ . '/thuvien/dautrang.php';
$pdo = KetNoiCSDL::LayKetNoi();
$dsBai = $pdo->query("SELECT * FROM `baiviet` ORDER BY `id` DESC")->fetchAll();
?>

<section class="max-w-[1280px] mx-auto px-4 pt-8">
  <h1 class="font-display font-extrabold text-3xl md:text-4xl mb-6">Tin Tức &amp; Góc Điện Ảnh</h1>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <?php foreach ($dsBai as $b): ?>
      <article class="hieuunganh rounded-2xl bg-white/5 border border-white/10 overflow-hidden">
        <img src="<?php echo LamSachDauRa(DuongDanAnh($b['anh'])); ?>" alt="<?php echo LamSachDauRa($b['tieude']); ?>" class="w-full h-52 object-cover" loading="lazy">
        <div class="p-5">
          <span class="text-[11px] font-bold uppercase text-rose-400"><?php echo LamSachDauRa($b['chuyenmuc']); ?></span>
          <h2 class="font-display font-bold text-xl mt-1"><?php echo LamSachDauRa($b['tieude']); ?></h2>
          <p class="text-xs text-slate-300 mt-2 leading-relaxed"><?php echo LamSachDauRa($b['tomtat']); ?></p>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
