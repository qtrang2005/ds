<?php
declare(strict_types=1);

require_once __DIR__ . '/mohinh/suatchieu.php';
$tieuDeTrang = 'Lịch chiếu • ' . TenCongTy;
require_once __DIR__ . '/thuvien/dautrang.php';

$mocngay = new DateTimeImmutable('today');
$marap = max(0, (int)($_GET['marap'] ?? 0));
$cacngay = SuatChieu::DemSuatMoBanTheoNgay($marap ?: null);
$ngayGanNhat = array_key_first($cacngay) ?? $mocngay->format('Y-m-d');
$ngay = $_GET['ngay'] ?? $ngayGanNhat;
if (!is_string($ngay) || !isset($cacngay[$ngay])) {
    $ngay = $ngayGanNhat;
}
$nhomsuat = [];
foreach (SuatChieu::LayLichChieu($ngay, $marap ?: null) as $suat) {
    $nhomsuat[$suat['marap']][$suat['maphim']][] = $suat;
}
?>
<section class="lichcong max-w-7xl mx-auto px-4 py-10">
  <header class="mb-7">
    <h1 class="font-display text-4xl font-bold">Lịch chiếu</h1>
    <form method="get" class="mt-5 flex flex-wrap items-center gap-3">
      <label for="raplich">Chọn rạp</label>
      <select name="marap" id="raplich" class="bg-slate-900 rounded-xl border border-white/20 p-2.5">
        <option value="0">Tất cả rạp</option>
        <?php foreach ($danhSachRapHeader as $rap): ?>
          <option value="<?= (int)$rap['id'] ?>" <?= (int)$rap['id'] === $marap ? 'selected' : '' ?>><?= LamSachDauRa($rap['ten']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="nutchinh rounded-xl px-4 py-2.5">Xem lịch</button>
    </form>
  </header>
  <nav class="dailich" aria-label="Chọn ngày chiếu">
    <?php foreach ($cacngay as $khoa => $soSuat): $moc = new DateTimeImmutable($khoa); ?>
      <a href="?marap=<?= $marap ?>&amp;ngay=<?= $khoa ?>" <?= $khoa === $ngay ? 'aria-current="date"' : '' ?>>
        <strong><?= $moc->format('d/m') ?></strong>
        <span><?= ['CN','Thứ 2','Thứ 3','Thứ 4','Thứ 5','Thứ 6','Thứ 7'][(int)$moc->format('w')] ?> · <?= (int)$soSuat ?> suất</span>
      </a>
    <?php endforeach; ?>
  </nav>
  <?php if (!$nhomsuat): ?>
    <p class="my-8 p-6 bg-white/5 rounded-xl">Chưa có suất chiếu trong ngày đã chọn.</p>
  <?php endif; ?>
  <?php foreach ($nhomsuat as $nhomrap): ?>
    <h2 class="mt-8 mb-3 text-xl font-bold"><?= LamSachDauRa(reset($nhomrap)[0]['tenrap']) ?></h2>
    <?php foreach ($nhomrap as $suatchieu):
      $phim = $suatchieu[0];
      $nhomPhong = [];
      foreach ($suatchieu as $suat) {
          $nhomPhong[$suat['maphongchieu']][] = $suat;
      }
    ?>
      <article class="thelich">
        <h3 class="font-bold"><a href="chitietphim.php?duongdan=<?= rawurlencode($phim['duongdanphim']) ?>"><?= LamSachDauRa($phim['tenphim']) ?></a></h3>
        <?php foreach ($nhomPhong as $cacSuatPhong): ?>
          <div class="mt-3">
            <p class="text-xs font-semibold text-slate-400 mb-2"><?= LamSachDauRa($cacSuatPhong[0]['tenphong']) ?></p>
            <div class="flex flex-wrap gap-2">
              <?php foreach ($cacSuatPhong as $suat): ?>
                <?php if ($suat['trangthai'] === 'mobanve' && $suat['ghetrong'] > 0 && strtotime($suat['giobatdau']) >= time()): ?>
                  <a class="nutlich" href="chonghe.php?masuatchieu=<?= (int)$suat['id'] ?>">
                    <strong><?= DinhDangNgay($suat['giobatdau'], 'H:i') ?></strong>
                    <span><?= strtoupper($suat['dinhdangchieu']) ?> · <?= (int)$suat['ghetrong'] ?> ghế</span>
                  </a>
                <?php else: ?>
                  <span class="nutlich hetve"><?= DinhDangNgay($suat['giobatdau'], 'H:i') ?> · Đóng bán</span>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </article>
    <?php endforeach; ?>
  <?php endforeach; ?>
</section>
<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
