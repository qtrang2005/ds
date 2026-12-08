<?php

declare(strict_types=1);
if (PHP_VERSION_ID < 80000 || !extension_loaded('pdo_mysql') || !extension_loaded('mbstring')) {
    header('Location: kiemtra.php', true, 302);
    exit;
}

require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';
require_once __DIR__ . '/thuvien/thanhphan.php';
require_once __DIR__ . '/mohinh/phim.php';
require_once __DIR__ . '/mohinh/suatchieu.php';

try {
    $pdo = KetNoiCSDL::LayKetNoi();
    $pdo->query('SELECT hienthicongkhai FROM phim LIMIT 0')->closeCursor();
} catch (PDOException $loi) {
    $maLoi = (int)($loi->errorInfo[1] ?? 0);
    $localhost = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    $trangCaiDat = DuongDanGoc . '/caidat.php';

    if ($localhost && in_array($maLoi, [1049, 1146], true)) {
        header('Location: ' . $trangCaiDat, true, 302);
        exit;
    }

    error_log('Ngôi Sao Cinema không kết nối được cơ sở dữ liệu: ' . $loi->getMessage());
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    ?>
    <!doctype html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Ngôi Sao Cinema</title>
    </head>
    <body style="font-family: 'Times New Roman', Times, serif; margin: 2rem">
        <main>
            <h1>Ngôi Sao Cinema chưa kết nối được cơ sở dữ liệu</h1>
            <?php if ($localhost): ?>
                <p>Bật MySQL trên XAMPP và mở trình cài đặt để kiểm tra cấu hình.</p>
                <p><a href="<?= LamSachDauRa($trangCaiDat) ?>">Mở trình cài đặt</a></p>
            <?php else: ?>
                <p>Vui lòng quay lại sau.</p>
            <?php endif; ?>
        </main>
    </body>
    </html>
    <?php
    exit;
}

$laTrangChu = true;
$tieuDeTrang = TenCongTy . ' - ' . SloganCongTy;
$jsonLdTrang = [
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => TenCongTy,
    'slogan' => SloganCongTy,
    'url' => DiaChiDayDu(DuongDanGoc . '/index.php'),
];

require_once __DIR__ . '/thuvien/dautrang.php';

$banners = $pdo->query("SELECT * FROM `banner` WHERE `trangthai` = 'hien' ORDER BY `thutu` ASC LIMIT 5")->fetchAll();
$ngayMoBanTrangChu = array_key_first(SuatChieu::DemSuatMoBanTheoNgay());
$dsDangChieu = $ngayMoBanTrangChu
    ? Phim::LayDanhSachPhim(['trangthai' => 'dangchieu', 'cosuatmoban' => true, 'ngaymoban' => $ngayMoBanTrangChu], 1, 30)['danhsach']
    : [];
if (!$banners) {
    foreach (array_slice($dsDangChieu,0,5) as $phimnoibat) {
        $banners[] = ['tieude'=>$phimnoibat['tenphim'],'phude'=>$phimnoibat['motangan'],
            'anh' => $phimnoibat['poster'],
            'coPoster' => true,
            'lienket' => 'chitietphim.php?duongdan=' . rawurlencode($phimnoibat['duongdan']),
        ];
    }
}
if (!$banners) {
    $banners[] = ['tieude'=>TenCongTy,'phude'=>SloganCongTy,'anh'=>'taisan/anh/dienanh/banner-rap-1440.webp','lienket'=>'lichchieu.php'];
}
$bannerRap = DuongDanGoc . '/taisan/anh/dienanh/banner-rap-1440.webp';
$bannerRapNho = DuongDanGoc . '/taisan/anh/dienanh/banner-rap-768.webp';
$bannerRapLon = DuongDanGoc . '/taisan/anh/dienanh/banner-rap-1920.webp';
$solieu = $pdo->query("SELECT
    (SELECT COUNT(*) FROM rap WHERE trangthai='hoatdong') sorap,
    (SELECT COUNT(*) FROM phongchieu) sophong,
    (SELECT COUNT(*) FROM nhanvien WHERE trangthai='danglam') sonhanvien")->fetch();
$dsKhuyenMai = $pdo->query("SELECT * FROM `khuyenmai` WHERE `trangthai` = 'hoatdong' LIMIT 3")->fetchAll();
$dsDanhGia = $pdo->query("
    SELECT dg.sosao, dg.noidung, tv.hoten, p.tenphim
    FROM `danhgia` dg
    JOIN `thanhvien` tv ON dg.mathanhvien = tv.id
    JOIN `phim` p ON dg.maphim = p.id
    WHERE dg.trangthai = 'daduyet' AND p.hienthicongkhai = 1
    LIMIT 8
")->fetchAll();
$dsTuyenDung = $pdo->query("SELECT `vitri`, `mucluong` FROM `tuyendung` WHERE `trangthai` = 'dangtuyen' LIMIT 5")->fetchAll();
$dsPhimViet = Phim::LayDanhSachPhim(['quocgia' => 'Việt Nam', 'sapxep' => 'moinhat', 'noidunggioithieu' => true], 1, 6)['danhsach'];
$phimGioiThieu = Phim::LayChiTietTheoDuongDan('trai-giam-hanh-phuc');
if ($phimGioiThieu) {
    $slugGioiThieu = $phimGioiThieu['duongdan'];
    $tenGioiThieu = mb_strtolower(trim($phimGioiThieu['tenphim']), 'UTF-8');
    $banners = array_values(array_filter($banners, static function (array $banner) use ($slugGioiThieu, $tenGioiThieu): bool {
        $lienKet = (string)$banner['lienket'];
        $duongDan = (string)parse_url($lienKet, PHP_URL_PATH);
        $thamSo = [];
        parse_str((string)parse_url($lienKet, PHP_URL_QUERY), $thamSo);
        $cungPhim = basename($duongDan) === 'chitietphim.php' && ($thamSo['duongdan'] ?? null) === $slugGioiThieu;
        $ten = preg_replace('/\s+/u', ' ', trim((string)$banner['tieude']));
        return !$cungPhim && mb_strtolower($ten ?? '', 'UTF-8') !== $tenGioiThieu;
    }));

    array_unshift($banners, [
        'tieude' => $phimGioiThieu['tenphim'],
        'phude' => $phimGioiThieu['motangan'],
        'anh' => $phimGioiThieu['poster'],
        'coPoster' => true,
        'lienket' => 'chitietphim.php?duongdan=' . rawurlencode($slugGioiThieu),
        'gioithieu' => true,
    ]);
}
if (count($banners) === 1) {
    $banners[] = ['tieude'=>'Lịch chiếu Ngôi Sao Cinema','phude'=>'Chọn rạp và giờ chiếu phù hợp để giữ chỗ.',
        'anh'=>'taisan/anh/dienanh/banner-rap-1440.webp','lienket'=>'lichchieu.php'];
}
$dsDoiTac = $pdo->query("SELECT `ten` FROM `doitac` LIMIT 10")->fetchAll();
?>


<section class="phimnoibat max-w-[1280px] mx-auto px-4">
  <h1 class="sr-only">Ngôi Sao Cinema</h1>
  <div class="swiper hero-swiper rounded-2xl overflow-hidden border border-white/10 shadow-2xl">
    <div class="swiper-wrapper">
      <?php foreach ($banners as $idx => $bn):
        $coPoster = !empty($bn['coPoster']);
        $anhGoc = $bn['anh'];
        $laAnhRap = in_array($anhGoc, [
            'taisan/anh/dienanh/banner-rap-1440.webp',
            'taisan/anh/dienanh/hanggherap.webp',
            'taisan/anh/dienanh/sanhrap.webp',
        ], true);
      ?>
        <div class="swiper-slide hieuunganh relative <?= $coPoster ? 'herophimviet' : '' ?>">
          <?php if ($coPoster || $laAnhRap): ?>
            <img class="anhnenhero" src="<?= LamSachDauRa($bannerRap) ?>"
              srcset="<?= LamSachDauRa($bannerRapNho) ?> 768w, <?= LamSachDauRa($bannerRap) ?> 1440w, <?= LamSachDauRa($bannerRapLon) ?> 1920w"
              sizes="100vw" alt="" width="1440" height="600"
              <?= $idx === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
          <?php else: ?>
            <img class="anhnenhero" src="<?= LamSachDauRa(DuongDanAnh($anhGoc)) ?>" alt=""
              data-anh-du-phong="<?= LamSachDauRa($bannerRap) ?>"
              <?= $idx === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
          <?php endif; ?>
          <?php if ($coPoster): ?>
            <img class="posterhero" src="<?= LamSachDauRa(DuongDanAnh($anhGoc)) ?>"
              alt="" width="240" height="360" decoding="async" data-an-khi-loi
              <?= $idx === 0 ? '' : 'loading="lazy"' ?>>
          <?php endif; ?>
          <div class="absolute inset-0 lopphuphim flex items-end p-6 md:p-12">
            <div class="max-w-2xl space-y-3">
              <span class="inline-block px-3 py-1 rounded-full bg-rose-600/90 text-white text-xs font-bold uppercase tracking-wider rungnhe">Ngôi Sao Cinema</span>
              <h2 data-gochuphim class="tieudephim font-display font-extrabold text-3xl md:text-5xl text-white leading-tight"><?php echo LamSachDauRa($bn['tieude']); ?></h2>
              <p data-gochuphim class="text-sm md:text-base text-slate-200"><?php echo LamSachDauRa($bn['phude']); ?></p>
              <div class="pt-2 flex flex-wrap gap-3">
                <a href="<?php echo LamSachDauRa(DuongDanGoc . '/' . ltrim((string)$bn['lienket'], '/')); ?>" class="nutchinh px-6 py-3 rounded-xl text-sm font-bold inline-flex items-center gap-2">
                  <span><?= !empty($bn['gioithieu']) ? 'Xem thông tin phim' : (str_starts_with((string)$bn['lienket'], 'khuyenmai.php') ? 'Xem ưu đãi' : 'Đặt vé ngay') ?></span>
                  <i data-lucide="ticket" class="w-4 h-4"></i>
                </a>
                <a href="<?php echo LamSachDauRa(DuongDanGoc . '/lichchieu.php?marap=0'); ?>" class="px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 text-white text-sm font-semibold backdrop-blur-md transition">
                  Xem lịch chiếu
                </a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="swiper-pagination"></div>
    <div class="swiper-button-prev text-white"></div>
    <div class="swiper-button-next text-white"></div>
  </div>

  
  <div class="luoibanerphu grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
    <a href="<?php echo LamSachDauRa(DuongDanGoc . '/lichchieu.php?marap=0'); ?>" class="hieuunganh relative h-36 flex items-center p-6 border border-white/10">
      <img src="<?= LamSachDauRa($bannerRap) ?>" alt="" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
      <div class="absolute inset-0 bg-gradient-to-r from-[#0A0A12]/90 via-[#0A0A12]/60 to-transparent"></div>
      <div class="relative z-10">
        <span class="text-[11px] font-bold uppercase text-amber-400">Chọn ghế trực quan</span>
        <div class="font-display font-bold text-xl text-white">Đặt vé nhanh<br>Mọi khung giờ</div>
      </div>
    </a>
    <a href="<?php echo LamSachDauRa(DuongDanGoc . '/khuyenmai.php'); ?>" class="hieuunganh relative h-36 flex items-center p-6 border border-white/10">
      <img src="<?= DuongDanGoc ?>/taisan/anh/dienanh/combobapnuoc.webp" alt="" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
      <div class="absolute inset-0 bg-gradient-to-r from-[#0A0A12]/90 via-[#0A0A12]/60 to-transparent"></div>
      <div class="relative z-10">
        <span class="text-[11px] font-bold uppercase text-rose-400 rungnhe">Tiết kiệm hơn, vui hơn!</span>
        <div class="font-display font-bold text-xl text-white">Combo Bắp Rang &amp; Nước Mát</div>
      </div>
    </a>
  </div>

</section>

<?php if ($dsDangChieu): ?>

<section class="max-w-[1280px] mx-auto px-4 khoitrangchu">
  <div class="tieudemuc">
    <div>
      <h2><img src="<?= DuongDanGoc ?>/taisan/anh/logo.webp?v=3" alt="" width="32" height="32"> Phim mở bán ngày <?= DinhDangNgay($ngayMoBanTrangChu, 'd/m') ?></h2>
    </div>
    <a href="<?php echo LamSachDauRa(DuongDanGoc . '/lichchieu.php?marap=0&ngay=' . $ngayMoBanTrangChu); ?>" class="text-sm font-semibold text-rose-400 hover:text-rose-300 inline-flex items-center gap-1">
      <span>Xem lịch các ngày</span><i data-lucide="arrow-right" class="w-4 h-4"></i>
    </a>
  </div>

  <div class="luoiphimtrangchu luoiphimmoban">
    <?php foreach ($dsDangChieu as $phim): ?>
      <article class="thephimtrangchu group rounded-2xl bg-white/5 border border-white/10 overflow-hidden flex flex-col">
        <a href="<?php echo LamSachDauRa(DuongDanGoc . '/chitietphim.php?duongdan=' . $phim['duongdan']); ?>" class="hieuunganh aspect-[2/3] block bg-slate-900">
          <img src="<?php echo LamSachDauRa(DuongDanAnh($phim['poster'])); ?>" alt="<?php echo LamSachDauRa($phim['tenphim']); ?>" class="w-full h-full object-cover" loading="lazy" data-anh-du-phong="<?php echo AnhDuPhongSvg($phim['tenphim']); ?>">
        </a>
        <div class="noidungthephim p-4 flex-1 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between gap-2 text-[11px] mb-1.5">
              <span class="px-2 py-0.5 rounded bg-rose-600/20 border border-rose-500/40 text-rose-300 font-bold"><?php echo NhanDoTuoi((string)$phim['doituoi']); ?></span>
              <span class="text-amber-400 font-semibold">★ <?php echo LamSachDauRa((string)$phim['diemdanhgia']); ?></span>
            </div>
            <h3 class="font-display font-bold text-base line-clamp-1">
              <a href="<?php echo LamSachDauRa(DuongDanGoc . '/chitietphim.php?duongdan=' . $phim['duongdan']); ?>" class="hover:text-rose-400 transition"><?php echo LamSachDauRa($phim['tenphim']); ?></a>
            </h3>
            <p class="text-xs text-slate-400 line-clamp-1 mt-0.5"><?php echo LamSachDauRa($phim['danhSachtheloai'] ?: 'Điện ảnh'); ?> • <?php echo (int)$phim['thoiluongphut']; ?> phút</p>
          </div>
          <a href="<?php echo LamSachDauRa(DuongDanGoc . '/chitietphim.php?duongdan=' . $phim['duongdan']); ?>" class="nutchinh mt-4 w-full py-2.5 px-3 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold text-center transition">
            <i data-lucide="ticket" aria-hidden="true"></i> Đặt vé ngay
          </a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php endif; ?>

<?php if ($dsPhimViet): ?>
  <section class="max-w-[1280px] mx-auto px-4 khoitrangchu gocphimviet">
    <div class="tieudemuc">
      <h2><i data-lucide="clapperboard" aria-hidden="true"></i> Điện ảnh Việt</h2>
      <a href="<?= DuongDanGoc ?>/phim.php?quocgia=Vi%E1%BB%87t+Nam">Xem phim Việt →</a>
    </div>
    <div class="luoiphimviet">
      <?php foreach ($dsPhimViet as $phimViet): ?>
        <a class="thephimviet" href="<?= DuongDanGoc ?>/chitietphim.php?duongdan=<?= rawurlencode($phimViet['duongdan']) ?>">
          <img src="<?= LamSachDauRa(DuongDanAnh($phimViet['poster'])) ?>" alt="" loading="lazy" width="108" height="162"
            data-anh-du-phong="<?= AnhDuPhongSvg($phimViet['tenphim']) ?>">
          <div>
            <span class="phimvietmeta"><?= LamSachDauRa(substr($phimViet['ngaykhoichieu'], 0, 4)) ?> · <?= (int)$phimViet['thoiluongphut'] ?> phút</span>
            <h3><?= LamSachDauRa($phimViet['tenphim']) ?></h3>
            <p><?= LamSachDauRa($phimViet['motangan']) ?></p>
            <span class="phimvietlink">Xem thông tin <span aria-hidden="true">→</span></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<section class="max-w-[1280px] mx-auto px-4 khoitrangchu">
  <div class="bannerimax hieuunganh relative rounded-2xl overflow-hidden border border-white/10 p-8 md:p-12">
    <img src="<?= LamSachDauRa($bannerRap) ?>" alt="Không gian phòng chiếu" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
    <div class="relative z-10 max-w-2xl">
      <span class="text-xs font-bold uppercase tracking-widest text-amber-400">Trải nghiệm đỉnh cao</span>
      <h2 class="font-display font-extrabold text-3xl md:text-4xl mt-1 chuneonimax">PHÒNG CHIẾU IMAX &amp; VIP</h2>
      <p class="text-sm text-slate-200 mt-2">Màn hình lớn độ sáng cao, âm thanh vòm sống động và ghế ngồi rộng rãi cho những thước phim đáng nhớ.</p>
      <a class="nutimax" href="<?= DuongDanGoc ?>/rap.php">Khám phá ngay <span aria-hidden="true">→</span></a>
    </div>
  </div>

</section>

<section class="max-w-[1280px] mx-auto px-4 khoitrangchu">
  <div class="khoisolieu relative rounded-2xl overflow-hidden border border-white/10 p-8 md:p-10">
    <img src="<?= LamSachDauRa(DuongDanAnh('taisan/anh/dienanh/hanggherap.webp')) ?>" alt="Không gian phòng chiếu hiện đại" class="absolute inset-0 w-full h-full object-cover opacity-25 anhsolieu" loading="lazy">
    <div class="relative z-10 grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
      <div><div class="font-display font-extrabold text-3xl md:text-4xl text-amber-400 tabular-nums"><?= (int)$solieu['sorap'] ?></div><div class="text-xs text-slate-300 mt-1">Cụm rạp toàn quốc</div></div>
      <div><div class="font-display font-extrabold text-3xl md:text-4xl text-rose-400 tabular-nums"><?= (int)$solieu['sophong'] ?></div><div class="text-xs text-slate-300 mt-1">Phòng chiếu 2D / 3D / VIP / IMAX</div></div>
      <div><div class="font-display font-extrabold text-3xl md:text-4xl text-purple-300 tabular-nums"><?= (int)$solieu['sonhanvien'] ?></div><div class="text-xs text-slate-300 mt-1">Nhân sự vận hành chuyên nghiệp</div></div>
      <div><div class="font-display font-extrabold text-3xl md:text-4xl text-emerald-400 tabular-nums">QR</div><div class="text-xs text-slate-300 mt-1">Vé điện tử QR bảo mật HMAC</div></div>
    </div>
  </div>
</section>

<section class="max-w-[1280px] mx-auto px-4 khoitrangchu">
  <div class="tieudemuc">
    <h2><i data-lucide="gift" aria-hidden="true"></i> Ưu Đãi &amp; Khuyến Mãi Nổi Bật</h2>
    <a href="<?= DuongDanGoc ?>/khuyenmai.php">Xem tất cả →</a>
  </div>
  <div class="luoiuuvaungtuyen">
    <?php $uuDai = $dsKhuyenMai[0] ?? null; ?>
    <a class="theanhuudai" href="<?= DuongDanGoc ?>/khuyenmai.php">
      <img src="<?= LamSachDauRa(DuongDanAnh($uuDai['anh'] ?? 'taisan/anh/dienanh/uudaitaiquay.webp')) ?>" alt="" loading="lazy">
      <div><h3><?= LamSachDauRa($uuDai['ten'] ?? 'Ưu đãi Ngôi Sao Cinema') ?></h3><span class="nutchinh">Xem ưu đãi →</span></div>
    </a>
    <div class="thetuyen">
      <i data-lucide="clapperboard" aria-hidden="true"></i>
      <h3>Gia Nhập Đội Ngũ Ngôi Sao Cinema</h3>
      <p><?= $dsTuyenDung ? LamSachDauRa(implode(' · ', array_column($dsTuyenDung, 'vitri'))) : 'Xem thông tin tuyển dụng tại Ngôi Sao Cinema.' ?></p>
      <a class="nutchinh" href="<?= DuongDanGoc ?>/tuyendung.php">Ứng tuyển ngay →</a>
    </div>
  </div>
  <?php if ($dsDanhGia): ?>
    <div class="tieudemuc tieudedanhgia"><h2><i data-lucide="message-circle" aria-hidden="true"></i> Khán Giả Nói Gì Về Ngôi Sao Cinema</h2></div>
    <div class="luoidanhgia" tabindex="0" aria-label="Đánh giá khán giả, cuộn ngang để xem thêm">
      <?php foreach ($dsDanhGia as $dg): ?>
        <article>
          <span class="avatardanhgia" aria-hidden="true"><?= LamSachDauRa(mb_substr($dg['hoten'], 0, 1)) ?></span>
          <div><p>“<?= LamSachDauRa($dg['noidung']) ?>”</p><strong><?= LamSachDauRa($dg['hoten']) ?></strong></div>
          <span class="diemdanhgiatrangchu">★ <?= (int)$dg['sosao'] ?>/5</span>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($dsDoiTac): ?>
  <?php
    $logoDoiTac = [
      'Dolby Atmos' => 'https://upload.wikimedia.org/wikipedia/commons/8/82/Logo_Dolby_Atmos.svg',
      'IMAX' => 'https://upload.wikimedia.org/wikipedia/commons/1/1c/IMAX_blue_logo.svg',
      'Momo' => 'https://upload.wikimedia.org/wikipedia/commons/a/a0/MoMo_Logo_App.svg',
      'Universal' => 'https://upload.wikimedia.org/wikipedia/commons/4/4f/Universal-Pictures-Logo.svg',
      'Warner Bros.' => 'https://upload.wikimedia.org/wikipedia/commons/8/89/Warner_Bros._Pictures_logo.svg',
      'ZaloPay' => 'https://upload.wikimedia.org/wikipedia/commons/a/ad/Zalopay_horizontal_logo_2025.svg',
      'VNPay' => 'https://stcd02265632633.cloud.edgevnpay.vn/website-vnpay-public/3840/2023/9/06ncktiwd6dc1694418196384.png',
    ];
    $bieuTuongDoiTac = [
      'CJ HK' => 'film', 'Dolby Atmos' => 'audio-lines', 'IMAX' => 'monitor',
      'Momo' => 'wallet', 'Universal' => 'globe', 'Warner Bros.' => 'shield',
      'VNPay' => 'qr-code', 'ZaloPay' => 'smartphone',
    ];
  ?>
  <ul class="dailogodoitac" aria-label="Thương hiệu">
    <?php foreach ($dsDoiTac as $dt):
      $tenDoiTac = $dt['ten'];
      $logoNoiBo = in_array($tenDoiTac, ['Ngôi Sao Pay', 'Ngôi Sao Pictures'], true);
    ?>
      <li class="ologodoitac">
        <?php if (isset($logoDoiTac[$tenDoiTac])): ?>
          <img class="logodoitacngoai" aria-hidden="true" src="<?= LamSachDauRa($logoDoiTac[$tenDoiTac]) ?>"
            alt="<?= LamSachDauRa($tenDoiTac) ?>" decoding="async" loading="lazy" referrerpolicy="no-referrer"
            onload="this.classList.add('dalogo'); this.removeAttribute('aria-hidden')">
        <?php endif; ?>
        <span class="nhandoitac">
          <?php if ($logoNoiBo): ?>
            <img src="<?= DuongDanGoc ?>/taisan/anh/logo.webp?v=3" alt="" width="30" height="30" loading="lazy">
          <?php else: ?>
            <i data-lucide="<?= $bieuTuongDoiTac[$tenDoiTac] ?? 'badge' ?>" aria-hidden="true"></i>
          <?php endif; ?>
          <span><?= LamSachDauRa($tenDoiTac === 'Momo' ? 'MoMo' : ($tenDoiTac === 'VNPay' ? 'VNPAY' : $tenDoiTac)) ?></span>
        </span>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
