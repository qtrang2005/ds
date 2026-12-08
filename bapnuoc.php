<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';
require_once __DIR__ . '/mohinh/suatchieu.php';

$maSuat = (int)($_POST['masuatchieu'] ?? ($_GET['masuatchieu'] ?? 0));
$suat = SuatChieu::LayThongTinSuat($maSuat);
if (!$suat) {
    http_response_code(404);
    include __DIR__ . '/loi404.php';
    exit;
}

$duLieuGheRaw = (string)($_POST['dulieughechon'] ?? '[]');
$gheChon = json_decode($duLieuGheRaw, true);
if (!is_array($gheChon) || empty($gheChon)) {
    header('Location: ' . DuongDanGoc . '/chonghe.php?masuatchieu=' . $maSuat);
    exit;
}

$tieuDeTrang = 'Chọn Bắp Nước - ' . TenCongTy;
$tatHieuUngNang = true;
require_once __DIR__ . '/thuvien/dautrang.php';

$pdo = KetNoiCSDL::LayKetNoi();
require_once __DIR__ . '/thuvien/sanphamkhadung.php';
$dsSanPham = DanhSachBapNuocTheoRap($pdo, (int)$suat['marap']);
?>

<section class="max-w-[1280px] mx-auto px-4 pt-8">
  <div class="mb-6">
    <span class="text-xs font-bold uppercase text-amber-400">Bước 3 • Bắp nước &amp; Combo</span>
    <h1 class="font-display font-extrabold text-2xl md:text-3xl">Thêm Bắp Rang &amp; Đồ Uống Cho Suất Chiếu</h1>
    <p class="text-xs text-slate-400 mt-1">Phim: <?php echo LamSachDauRa($suat['tenphim']); ?> • Đã chọn <?php echo count($gheChon); ?> ghế</p>
  </div>

  <form action="<?php echo LamSachDauRa(DuongDanGoc . '/thanhtoan.php'); ?>" method="post" id="formbapnuoc">
    <?php echo ONhapCsrf(); ?>
    <input type="hidden" name="masuatchieu" value="<?php echo $maSuat; ?>">
    <input type="hidden" name="dulieughechon" value="<?php echo LamSachDauRa(json_encode($gheChon, JSON_UNESCAPED_UNICODE)); ?>">
    <input type="hidden" name="dulieusanpham" id="dulieusanpham" value="[]">

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
      <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <?php foreach ($dsSanPham as $sp): ?>
          <div class="rounded-2xl bg-white/5 border border-white/10 p-4 flex gap-3.5 items-center" data-toida="<?= (int)$sp['toida'] ?>" data-masp="<?php echo (int)$sp['id']; ?>" data-gia="<?php echo (int)$sp['giaban']; ?>">
            <img src="<?php echo LamSachDauRa(DuongDanAnh($sp['anh'])); ?>" alt="<?php echo LamSachDauRa($sp['ten']); ?>" class="w-16 h-16 rounded-xl object-cover shrink-0" loading="lazy">
            <div class="flex-1 min-w-0">
              <div class="font-bold text-sm truncate"><?php echo LamSachDauRa($sp['ten']); ?></div>
              <div class="text-xs text-slate-400 line-clamp-1"><?php echo LamSachDauRa($sp['mota']); ?></div>
              <div class="text-sm font-bold text-amber-400 mt-1"><?php echo DinhDangTien((int)$sp['giaban']); ?></div>
            </div>
            <?php if (!(int)$sp['toida']): ?>
              <span class="text-sm font-bold">Hết hàng</span>
            <?php else: ?>
            <div class="flex items-center gap-1.5">
              <button type="button" class="nutgiamsl w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 font-bold cursor-pointer">-</button>
              <span class="soluongsp w-6 text-center text-sm font-bold tabular-nums">0</span>
              <button type="button" class="nuttangsl w-8 h-8 rounded-lg bg-rose-600 hover:bg-rose-500 text-white font-bold cursor-pointer">+</button>
            </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="bg-white/5 border border-white/10 rounded-2xl p-5 space-y-4">
        <h2 class="font-display font-bold text-lg">Tóm Tắt Bắp Nước</h2>
        <div class="flex items-center justify-between text-sm">
          <span class="text-slate-300">Tiền bắp nước</span>
          <strong id="tongtienbapnuoc" class="font-display font-extrabold text-xl text-amber-400 tabular-nums">0₫</strong>
        </div>
        <button type="submit" class="nutchinh w-full py-3 rounded-xl text-sm font-bold cursor-pointer">
          Tiếp tục thanh toán
        </button>
      </div>
    </div>
  </form>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const soLuongMap = new Map();
    const tongEl = document.getElementById('tongtienbapnuoc');
    const hiddenEl = document.getElementById('dulieusanpham');

    function capNhat() {
      let tong = 0;
      const ds = [];
      document.querySelectorAll('[data-masp]').forEach(card => {
        const maSp = Number(card.dataset.masp);
        const gia = Number(card.dataset.gia);
        const sl = soLuongMap.get(maSp) || 0;
        const soLuong = card.querySelector('.soluongsp');
        if (soLuong) soLuong.textContent = String(sl);
        if (sl > 0) {
          tong += gia * sl;
          ds.push({ masanpham: maSp, soluong: sl });
        }
      });
      if (tongEl) tongEl.textContent = TienIch.DinhDangTien(tong);
      if (hiddenEl) hiddenEl.value = JSON.stringify(ds);
    }

    document.querySelectorAll('.nuttangsl').forEach(btn => {
      btn.addEventListener('click', () => {
        const card = btn.closest('[data-masp]');
        const maSp = Number(card.dataset.masp);
        soLuongMap.set(maSp, Math.min(Number(card.dataset.toida), (soLuongMap.get(maSp) || 0) + 1));
        capNhat();
      });
    });

    document.querySelectorAll('.nutgiamsl').forEach(btn => {
      btn.addEventListener('click', () => {
        const card = btn.closest('[data-masp]');
        const maSp = Number(card.dataset.masp);
        soLuongMap.set(maSp, Math.max(0, (soLuongMap.get(maSp) || 0) - 1));
        capNhat();
      });
    });
  });
</script>

<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
