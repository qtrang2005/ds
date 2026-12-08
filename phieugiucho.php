<?php
declare(strict_types=1);

require_once __DIR__ . '/thuvien/phanquyen.php';
require_once __DIR__ . '/thuvien/hamchung.php';

header('Cache-Control: private, no-store');
$nguoi = NguoiDungHienTai();
$tim = KetNoiCSDL::LayKetNoi()->prepare('SELECT g.*,r.ten,r.diachi FROM phieugiughe g JOIN rap r ON r.id=g.marap
    WHERE g.maphieu=? AND (g.maphien=? OR g.manguoidung=?)');
$tim->execute([(string)($_GET['ma']??''),$_SESSION['maphien'],$nguoi['id']??null]);
$phieu = $tim->fetch();
if (!$phieu) {
    require __DIR__ . '/loi404.php';
    exit;
}
$tieuDeTrang = 'Phiếu giữ chỗ';
require __DIR__ . '/thuvien/dautrang.php';
?>
<section class="max-w-xl mx-auto px-4 py-12">
  <h1 class="text-3xl font-bold mb-4">Phiếu giữ chỗ</h1>
  <article class="thelich space-y-3">
    <p>Mã giữ chỗ <strong class="text-amber-300"><?= LamSachDauRa($phieu['maphieu']) ?></strong></p>
    <p><?= LamSachDauRa($phieu['ten'].' · '.$phieu['diachi']) ?></p>
    <p>Tổng cần thu <?= DinhDangTien((int)$phieu['tongtien']) ?></p>
    <?php if ($phieu['madon']): ?>
      <a class="underline" href="datvethanhcong.php?madon=<?= rawurlencode($phieu['madon']) ?>">Xem vé đã thanh toán</a>
    <?php elseif (strtotime($phieu['hethan'])>time()): ?>
      <p>Đến quầy trước <?= DinhDangNgay($phieu['hethan'],'H:i:s d/m/Y') ?> và đưa mã trên cho thu ngân. Phiếu đang chờ thanh toán.</p>
      <a class="underline" href="">Kiểm tra lại trạng thái</a>
    <?php else: ?><p>Phiếu đã hết hạn. <a class="underline" href="lichchieu.php">Chọn lại suất chiếu</a>.</p><?php endif ?>
  </article>
</section>
<?php require __DIR__ . '/thuvien/chantrang.php'; ?>
