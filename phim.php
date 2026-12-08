<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';
require_once __DIR__ . '/thuvien/thanhphan.php';
require_once __DIR__ . '/mohinh/phim.php';

$tieuDeTrang = 'Danh Sách Phim - ' . TenCongTy;
require_once __DIR__ . '/thuvien/dautrang.php';

$pdo = KetNoiCSDL::LayKetNoi();
$dsTheLoai = $pdo->query("SELECT `id`, `ten` FROM `theloai` ORDER BY `ten` ASC")->fetchAll();

$boLoc = [
    'trangthai' => (string)($_GET['trangthai'] ?? ''),
    'theloai' => (string)($_GET['theloai'] ?? ''),
    'doituoi' => (string)($_GET['doituoi'] ?? ''),
    'quocgia' => (string)($_GET['quocgia'] ?? ''),
    'tukhoa' => (string)($_GET['tukhoa'] ?? ''),
    'sapxep' => (string)($_GET['sapxep'] ?? 'noibat'),
];
$trang = max(1, (int)($_GET['trang'] ?? 1));
$ketQua = Phim::LayDanhSachPhim($boLoc, $trang, 12);
?>

<section class="max-w-[1280px] mx-auto px-4 pt-8 khodienanh">
  <h1 class="font-display font-extrabold text-3xl md:text-4xl mb-2"><?= $boLoc['quocgia'] === 'Việt Nam' ? 'Điện ảnh Việt' : 'Kho phim' ?></h1>
  <p class="text-sm text-slate-400 mb-6">Lọc phim theo trạng thái chiếu, thể loại, độ tuổi phân loại hoặc từ khóa.</p>

  <nav class="tabkhophim" aria-label="Danh mục phim">
    <a href="<?= DuongDanGoc ?>/phim.php" <?= $boLoc['quocgia'] === '' ? 'aria-current="page"' : '' ?>>Tất cả phim</a>
    <a href="<?= DuongDanGoc ?>/phim.php?quocgia=Vi%E1%BB%87t+Nam" <?= $boLoc['quocgia'] === 'Việt Nam' ? 'aria-current="page"' : '' ?>>Điện ảnh Việt</a>
    <a href="<?= DuongDanGoc ?>/lichchieu.php">Lịch chiếu</a>
  </nav>
  <form method="get" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 bg-white/5 border border-white/10 rounded-2xl p-4 mb-8">
    <?php if ($boLoc['quocgia'] !== ''): ?><input type="hidden" name="quocgia" value="<?= LamSachDauRa($boLoc['quocgia']) ?>"><?php endif; ?>
    <select aria-label="Trạng thái chiếu" name="trangthai" class="bg-slate-900 border border-white/15 rounded-xl px-3 py-2 text-xs">
      <option value="">Tất cả trạng thái</option>
      <option value="dangchieu" <?php echo $boLoc['trangthai'] === 'dangchieu' ? 'selected' : ''; ?>>Đang chiếu</option>
      <option value="sapchieu" <?php echo $boLoc['trangthai'] === 'sapchieu' ? 'selected' : ''; ?>>Sắp chiếu</option>
      <option value="ngungchieu" <?php echo $boLoc['trangthai'] === 'ngungchieu' ? 'selected' : ''; ?>>Chưa mở lịch chiếu</option>
    </select>

    <select aria-label="Thể loại" name="theloai" class="bg-slate-900 border border-white/15 rounded-xl px-3 py-2 text-xs">
      <option value="">Tất cả thể loại</option>
      <?php foreach ($dsTheLoai as $tl): ?>
        <option value="<?php echo (int)$tl['id']; ?>" <?php echo (string)$tl['id'] === $boLoc['theloai'] ? 'selected' : ''; ?>><?php echo LamSachDauRa($tl['ten']); ?></option>
      <?php endforeach; ?>
    </select>

    <select aria-label="Phân loại độ tuổi" name="doituoi" class="bg-slate-900 border border-white/15 rounded-xl px-3 py-2 text-xs">
      <option value="">Mọi độ tuổi</option>
      <option value="p" <?php echo $boLoc['doituoi'] === 'p' ? 'selected' : ''; ?>>P - Mọi lứa tuổi</option>
      <option value="k" <?= $boLoc['doituoi'] === 'k' ? 'selected' : '' ?>>K - Có người lớn đi cùng</option>
      <option value="t13" <?php echo $boLoc['doituoi'] === 't13' ? 'selected' : ''; ?>>T13 - Từ 13 tuổi</option>
      <option value="t16" <?php echo $boLoc['doituoi'] === 't16' ? 'selected' : ''; ?>>T16 - Từ 16 tuổi</option>
      <option value="t18" <?php echo $boLoc['doituoi'] === 't18' ? 'selected' : ''; ?>>T18 - Từ 18 tuổi</option>
    </select>

    <input type="text" name="tukhoa" aria-label="Từ khóa" value="<?php echo LamSachDauRa($boLoc['tukhoa']); ?>" placeholder="Tên phim, đạo diễn..." class="bg-slate-900 border border-white/15 rounded-xl px-3 py-2 text-xs">

    <select aria-label="Sắp xếp" name="sapxep" class="bg-slate-900 border border-white/15 rounded-xl px-3 py-2 text-xs">
      <option value="noibat" <?php echo $boLoc['sapxep'] === 'noibat' ? 'selected' : ''; ?>>Nổi bật nhất</option>
      <option value="danhgia" <?php echo $boLoc['sapxep'] === 'danhgia' ? 'selected' : ''; ?>>Điểm đánh giá cao</option>
      <option value="moinhat" <?php echo $boLoc['sapxep'] === 'moinhat' ? 'selected' : ''; ?>>Khởi chiếu mới</option>
    </select>

    <button type="submit" class="nutchinh py-2 px-4 rounded-xl text-xs font-bold cursor-pointer">Lọc phim</button>
  </form>

  <?php if (!$ketQua['danhsach']): ?><p class="khophimtrong">Không tìm thấy phim phù hợp với bộ lọc.</p><?php endif; ?>
  <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-5 luoikhophim">
    <?php foreach ($ketQua['danhsach'] as $phim): ?>
      <article class="rounded-2xl bg-white/5 border border-white/10 overflow-hidden flex flex-col">
        <a href="<?php echo LamSachDauRa(DuongDanGoc . '/chitietphim.php?duongdan=' . $phim['duongdan']); ?>" class="hieuunganh aspect-[2/3] block">
          <img src="<?php echo LamSachDauRa(DuongDanAnh($phim['poster'])); ?>" alt="<?php echo LamSachDauRa($phim['tenphim']); ?>" class="w-full h-full object-cover" loading="lazy" data-anh-du-phong="<?= AnhDuPhongSvg($phim['tenphim']) ?>">
        </a>
        <div class="p-4 flex-1 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between text-[11px] mb-1">
              <span class="px-2 py-0.5 rounded bg-rose-600/20 text-rose-300 font-bold"><?php echo NhanDoTuoi((string)$phim['doituoi']); ?></span>
              <?php if ((int)$phim['soluotdanhgia'] > 0): ?><span class="text-amber-400 font-semibold">★ <?= LamSachDauRa((string)$phim['diemdanhgia']) ?></span><?php endif; ?>
            </div>
            <h2 class="font-display font-bold text-base line-clamp-1"><?php echo LamSachDauRa($phim['tenphim']); ?></h2>
            <p class="text-xs text-slate-400 mt-0.5"><?php echo LamSachDauRa($phim['danhSachtheloai'] ?: 'Điện ảnh'); ?></p>
          </div>
          <a href="<?php echo LamSachDauRa(DuongDanGoc . '/chitietphim.php?duongdan=' . $phim['duongdan']); ?>" class="mt-3 py-2 px-3 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold text-center"><?= $phim['trangthai'] === 'ngungchieu' ? 'Xem thông tin' : 'Xem chi tiết & lịch chiếu' ?></a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <?php
    $queryStr = http_build_query(array_filter($boLoc));
    echo PhanTrangHtml($ketQua['trang'], $ketQua['tongtrang'], DuongDanGoc . '/phim.php' . ($queryStr ? '?' . $queryStr : ''));
  ?>
</section>

<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
