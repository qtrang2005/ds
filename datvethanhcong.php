<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';

require_once __DIR__ . '/thuvien/phanquyen.php';

$maDon = trim((string)($_GET['madon'] ?? ''));
$pdo = KetNoiCSDL::LayKetNoi();
$stmt = $pdo->prepare("
    SELECT d.*, r.ten AS tenrap, sc.giobatdau, p.tenphim, pc.ten AS tenphong
    FROM `donhang` d
    LEFT JOIN `rap` r ON d.marap = r.id
    LEFT JOIN `suatchieu` sc ON d.masuatchieu = sc.id
    LEFT JOIN `phim` p ON sc.maphim = p.id
    LEFT JOIN `phongchieu` pc ON sc.maphongchieu = pc.id
    WHERE d.madon = :md LIMIT 1
");
$stmt->execute(['md' => $maDon]);
$don = $stmt->fetch();
if (!$don || !DuocXemDon($don)) {
    require __DIR__ . '/loi404.php';
    exit;
}

$danhSachVe = [];
if ($don) {
    $stmtVe = $pdo->prepare("
        SELECT v.*, cg.nhan AS tenghe
        FROM `ve` v
        JOIN `chongoi` cg ON v.machongoi = cg.id
        WHERE v.madonhang = :id
    ");
    $stmtVe->execute(['id' => $don['id']]);
    $danhSachVe = $stmtVe->fetchAll();
}

$tieuDeTrang = 'Đặt Vé Thành Công - ' . TenCongTy;
require_once __DIR__ . '/thuvien/dautrang.php';
?>

<section class="max-w-3xl mx-auto px-4 pt-10">
  <?php if (!$don): ?>
    <div class="p-8 rounded-2xl bg-white/5 border border-white/10 text-center">
      <h1 class="font-display font-bold text-2xl">Không tìm thấy đơn vé</h1>
      <a href="<?php echo LamSachDauRa(DuongDanGoc . '/index.php'); ?>" class="nutchinh inline-block mt-4 px-5 py-2.5 rounded-xl text-xs font-bold">Về trang chủ</a>
    </div>
  <?php else: ?>
    <div class="dauvein bg-white/5 border border-white/15 rounded-2xl p-6 md:p-8 text-center mb-6">
      <span class="inline-block px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-bold mb-2"><?= $don['trangthai'] === 'hoantien' ? 'Đơn đã hoàn' : 'Vé điện tử' ?></span>
      <h1 id="<?= $don['trangthai'] === 'dathanhtoan' ? 'tieudegophim' : 'tieudeve' ?>" class="font-display font-extrabold text-2xl md:text-3xl text-white"><?= $don['trangthai'] === 'hoantien' ? 'Vé đã hoàn tiền' : 'Chúc bạn xem phim vui vẻ!' ?></h1>
      <p class="text-xs text-slate-400 mt-1">Mã đơn hàng: <strong class="text-amber-400"><?php echo LamSachDauRa($don['madon']); ?></strong> • Tổng tiền: <strong><?php echo DinhDangTien((int)$don['tongtien']); ?></strong></p>
      <div class="mt-4 flex justify-center gap-3 no-print">
        <button type="button" onclick="window.print()" class="nutchinh px-5 py-2.5 rounded-xl text-xs font-bold cursor-pointer">In vé điện tử</button>
        <a href="<?php echo LamSachDauRa(DuongDanGoc . '/vecuatoi.php'); ?>" class="px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-semibold">Xem tất cả vé</a>
      </div>
    </div>

    <div class="space-y-4">
      <?php foreach ($danhSachVe as $ve):
        $noiDungQr = $ve['mave'] . '|' . $ve['masuatchieu'] . '|' . $ve['chuky'];
      ?>
        <div class="khungve80mm rounded-2xl bg-[#14141F] border-2 border-dashed border-amber-400/50 p-5 flex flex-col sm:flex-row items-center justify-between gap-4">
          <div class="space-y-1 text-xs">
            <div class="text-amber-400 font-bold uppercase">Vé điện tử • <?php echo LamSachDauRa($ve['mave']); ?></div>
            <div class="font-display font-bold text-lg text-white"><?php echo LamSachDauRa($don['tenphim']); ?></div>
            <div class="text-slate-300"><?php echo LamSachDauRa($don['tenrap']); ?> • <?php echo LamSachDauRa($don['tenphong']); ?> • Ghế <strong class="text-amber-300"><?php echo LamSachDauRa($ve['tenghe']); ?></strong></div>
            <div class="text-slate-400">Suất chiếu: <?php echo DinhDangNgay($don['giobatdau'], 'H:i d/m/Y'); ?> • Giá: <?php echo DinhDangTien((int)$ve['giaban']); ?></div>
          </div>
          <?php if ($ve['trangthai'] === 'hople' && $ve['chuky'] !== ''): ?>
            <div>
              <div class="bg-white p-2.5 rounded-xl shrink-0">
                <div class="khungqr" data-qr="<?= LamSachDauRa($noiDungQr) ?>"></div>
              </div>
              <details class="no-print mt-2 text-xs">
                <summary class="cursor-pointer">Lấy chuỗi QR</summary>
                <input aria-label="Chuỗi QR" readonly value="<?= LamSachDauRa($noiDungQr) ?>" onclick="this.select()" class="mt-1 w-full bg-slate-900 p-2 rounded">
              </details>
            </div>
          <?php else: ?>
            <strong><?= $ve['trangthai'] === 'dasoat' ? 'Đã soát' : 'Vé đã đóng' ?></strong>
          <?php endif ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<script src="<?= DuongDanGoc ?>/taisan/js/mave.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof confetti === 'function' && document.getElementById('tieudegophim') && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
      confetti({ particleCount: 90, spread: 70, origin: { y: 0.6 } });
    }
    const elGo = document.getElementById('tieudegophim');
    if (elGo && typeof TienIch !== 'undefined') {
      TienIch.ChayGoPhim(elGo, ['Chúc bạn xem phim vui vẻ! Vé QR của bạn đã sẵn sàng...'], { lapVoHan: false });
    }
    if (typeof QRCode !== 'undefined') {
      document.querySelectorAll('.khungqr').forEach(box => {
        new QRCode(box, { text: box.dataset.qr, width: 96, height: 96 });
      });
    }
  });
</script>

<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
