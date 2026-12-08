<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';
require_once __DIR__ . '/thuvien/thanhphan.php';
require_once __DIR__ . '/mohinh/suatchieu.php';

$maSuat = (int)($_GET['masuatchieu'] ?? 0);
$suat = SuatChieu::LayThongTinSuat($maSuat);
if (!$suat) {
    http_response_code(404);
    include __DIR__ . '/loi404.php';
    exit;
}

$tieuDeTrang = 'Chọn Ghế - ' . $suat['tenphim'];
$tatHieuUngNang = true;
require_once __DIR__ . '/thuvien/dautrang.php';
?>

<section class="max-w-[1280px] mx-auto px-4 pt-8">
  <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
      <span class="text-xs font-bold uppercase text-amber-400">Bước 1 &amp; 2 • Chọn suất &amp; giữ ghế</span>
      <h1 class="font-display font-extrabold text-2xl md:text-3xl"><?php echo LamSachDauRa($suat['tenphim']); ?></h1>
      <p class="text-xs text-slate-400 mt-1">
        <?php echo LamSachDauRa($suat['tenrap']); ?> • <?php echo LamSachDauRa($suat['tenphong']); ?> • Suất <?php echo date('H:i d/m/Y', strtotime((string)$suat['giobatdau'])); ?>
      </p>
    </div>
    <div class="px-4 py-2.5 rounded-xl bg-white/5 border border-white/15 text-right">
      <div class="text-[11px] text-slate-400">Thời gian giữ ghế còn lại</div>
      <div id="donghodemnguoc" class="font-display font-extrabold text-xl text-amber-400 tabular-nums">10:00</div>
    </div>
  </div>

  
  <div class="flex flex-wrap gap-4 text-xs bg-white/5 border border-white/10 rounded-2xl p-3.5 mb-6">
    <div class="flex items-center gap-2"><span class="ghe ghetrong w-6 h-6"></span><span>Còn trống</span></div>
    <div class="flex items-center gap-2"><span class="ghe ghedangchon w-6 h-6"></span><span>Bạn đang chọn</span></div>
    <div class="flex items-center gap-2"><span class="ghe ghegiu w-6 h-6"></span><span>Người khác giữ</span></div>
    <div class="flex items-center gap-2"><span class="ghe ghedaban w-6 h-6"></span><span>Đã bán</span></div>
    <div class="flex items-center gap-2"><span class="ghe ghetrong ghevip w-6 h-6"></span><span>Ghế VIP</span></div>
    <div class="flex items-center gap-2"><span class="ghe ghedoi w-10 h-6"></span><span>Ghế đôi</span></div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <div class="lg:col-span-2 bg-white/5 border border-white/10 rounded-2xl p-5 min-w-0 overflow-x-auto">
      <div class="text-center text-xs uppercase tracking-widest text-slate-400 mb-2">Màn hình chiếu</div>
      <div class="manhinhcong max-w-xl mx-auto mb-8"></div>

      <div id="luoisodoghe"
           class="grid gap-2 mx-auto"
           style="grid-template-columns: repeat(<?php echo (int)$suat['soluongcot']; ?>, minmax(36px, 1fr)); width: <?php echo ((int)$suat['soluongcot'] * 44); ?>px;"
           role="group"
           aria-label="Sơ đồ ghế phòng chiếu">
      </div>
    </div>

    <form action="<?php echo LamSachDauRa(DuongDanGoc . '/bapnuoc.php'); ?>" method="post" class="bg-white/5 border border-white/10 rounded-2xl p-5 space-y-4">
      <?php echo ONhapCsrf(); ?>
      <input type="hidden" name="masuatchieu" value="<?php echo (int)$suat['id']; ?>">
      <input type="hidden" id="dulieughechon" name="dulieughechon" value="[]">

      <h2 class="font-display font-bold text-lg">Ghế Đã Chọn</h2>
      <div id="danhsachghechon" class="space-y-2"></div>

      <div class="border-t border-white/10 pt-4 flex items-center justify-between text-sm">
        <span class="text-slate-300">Tạm tính tiền vé</span>
        <strong id="tongtienghe" class="font-display font-extrabold text-xl text-amber-400 tabular-nums">0₫</strong>
      </div>

      <button type="submit" class="nutchinh w-full py-3 rounded-xl text-sm font-bold cursor-pointer">
        Tiếp tục chọn bắp nước
      </button>
    </form>
  </div>
</section>

<script src="<?php echo LamSachDauRa(DuongDanGoc . '/taisan/js/sodoghe.js?v=37'); ?>" defer></script>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    if (typeof TrinhSoDoGhe !== 'undefined') {
      TrinhSoDoGhe.KhoiTao(<?php echo (int)$suat['id']; ?>);
    }
  });
</script>

<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
