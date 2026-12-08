<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';
require_once __DIR__ . '/thuvien/thanhphan.php';
require_once __DIR__ . '/mohinh/phim.php';
require_once __DIR__ . '/mohinh/suatchieu.php';

$duongDan = trim((string)($_GET['duongdan'] ?? ''));
$phim = Phim::LayChiTietTheoDuongDan($duongDan);
if (!$phim) {
    http_response_code(404);
    include __DIR__ . '/loi404.php';
    exit;
}

require_once __DIR__ . '/thuvien/phanquyen.php';
$nguoidung = NguoiDungHienTai();
$pdo = KetNoiCSDL::LayKetNoi();
$mathanhvien = null;
$duocdanhgia = false;
$thongbao = '';
if ($nguoidung) {
    $lenh = $pdo->prepare("SELECT tv.id FROM thanhvien tv
        WHERE tv.manguoidung = ? AND EXISTS (
            SELECT 1 FROM ve v JOIN suatchieu s ON s.id = v.masuatchieu JOIN donhang d ON d.id = v.madonhang
            WHERE s.maphim = ? AND v.trangthai = 'dasoat' AND d.trangthai = 'dathanhtoan'
              AND d.mathanhvien = tv.id AND d.nguoitao = tv.manguoidung
        )");
    $lenh->execute([$nguoidung['id'], $phim['id']]);
    $mathanhvien = $lenh->fetchColumn() ?: null;
    $duocdanhgia = $mathanhvien !== null;
}
if ($duocdanhgia && $_SERVER['REQUEST_METHOD'] === 'POST' && KiemTraTokenCsrf($_POST['matokencsrf'] ?? '')) {
    $sao = (int)($_POST['sosao'] ?? 0);
    $noidung = trim((string)($_POST['noidung'] ?? ''));
    if ($sao >= 1 && $sao <= 5 && $noidung !== '' && mb_strlen($noidung) <= 255) {
        try {
            $pdo->prepare("INSERT INTO danhgia (maphim,mathanhvien,sosao,noidung,trangthai) VALUES (?,?,?,?,'daduyet')")
                ->execute([$phim['id'], $mathanhvien, $sao, $noidung]);
            $pdo->prepare("UPDATE phim p JOIN (
                  SELECT maphim,AVG(sosao) diem,COUNT(*) luot FROM danhgia WHERE maphim = ? AND trangthai = 'daduyet' GROUP BY maphim
                ) d ON d.maphim = p.id SET p.diemdanhgia = 2*d.diem, p.soluotdanhgia = d.luot")
                ->execute([$phim['id']]);
            $thongbao = 'Đã gửi đánh giá.';
        } catch (PDOException $loi) {
            $thongbao = $loi->getCode() === '23000' ? 'Mỗi tài khoản được đánh giá phim này một lần.' : 'Không thể lưu đánh giá.';
        }
    } else {
        $thongbao = 'Chọn số sao và nhập nhận xét dài tối đa 255 ký tự.';
    }
}
$lenh = $pdo->prepare("SELECT d.sosao,d.noidung,t.hoten FROM danhgia d JOIN thanhvien t ON t.id = d.mathanhvien
    WHERE d.maphim = ? AND d.trangthai = 'daduyet' ORDER BY d.id DESC LIMIT 10");
$lenh->execute([$phim['id']]);
$danhgia = $lenh->fetchAll();

$tieuDeTrang = $phim['tenphim'] . ' - ' . TenCongTy;
$moTaTrang = (string)$phim['motangan'];
$duongDanCanonical = DuongDanGoc . '/chitietphim.php?duongdan=' . rawurlencode($phim['duongdan']);
$anhChiaSe = (string)$phim['poster'];
$jsonLdTrang = [
    '@context' => 'https://schema.org',
    '@type' => 'Movie',
    'name' => $phim['tenphim'],
    'description' => $phim['motangan'],
    'image' => $phim['poster'],
    'director' => ['@type' => 'Person', 'name' => $phim['daodien']],
];

require_once __DIR__ . '/thuvien/dautrang.php';
$ngayCoSuat = SuatChieu::DemSuatMoBanTheoNgay(null, (int)$phim['id']);
$ngayChon = $_GET['ngay'] ?? null;
if (!is_string($ngayChon) || !isset($ngayCoSuat[$ngayChon])) {
    $ngayChon = array_key_first($ngayCoSuat) ?? date('Y-m-d');
}
$cacSuat = SuatChieu::LayLichChieu($ngayChon, null, (int)$phim['id']);
?>

<section class="relative overflow-hidden border-b border-white/10 dauphimchitiet">
  <img src="<?php echo LamSachDauRa(DuongDanAnh($phim['anhnen'] ?: $phim['poster'])); ?>" alt="" class="absolute inset-0 w-full h-full object-cover opacity-20 blur-sm" aria-hidden="true" onerror="this.hidden=true">
  <div class="relative z-10 max-w-[1280px] mx-auto px-4 py-10 grid grid-cols-1 md:grid-cols-3 gap-8 items-start">
    <div class="hieuunganh rounded-2xl overflow-hidden border border-white/15 max-w-xs mx-auto md:mx-0">
      <img src="<?php echo LamSachDauRa(DuongDanAnh($phim['poster'])); ?>" alt="<?php echo LamSachDauRa($phim['tenphim']); ?>" class="w-full aspect-[2/3] object-cover" data-anh-du-phong="<?= AnhDuPhongSvg($phim['tenphim']) ?>">
    </div>
    <div class="md:col-span-2 space-y-4">
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="px-2.5 py-1 rounded-lg bg-rose-600 text-white font-bold"><?php echo NhanDoTuoi((string)$phim['doituoi']); ?></span>
        <?php if ((int)$phim['soluotdanhgia'] > 0): ?>
        <span class="px-2.5 py-1 rounded-lg bg-white/10 text-amber-300 font-bold">★ <?php echo LamSachDauRa((string)$phim['diemdanhgia']); ?> (<?php echo (int)$phim['soluotdanhgia']; ?> đánh giá)</span>
        <?php endif; ?>
        <span class="text-slate-300"><?php echo (int)$phim['thoiluongphut']; ?> phút • <?php echo LamSachDauRa($phim['ngonngu']); ?></span>
      </div>
      <h1 class="font-display font-extrabold text-3xl md:text-5xl"><?php echo LamSachDauRa($phim['tenphim']); ?></h1>
      <p class="text-sm text-slate-300 leading-relaxed"><?php echo LamSachDauRa($phim['noidung']); ?></p>
      <div class="grid grid-cols-2 gap-3 text-xs bg-white/5 border border-white/10 rounded-2xl p-4">
        <div><span class="text-slate-400">Thể loại:</span> <strong class="ml-1"><?php echo LamSachDauRa($phim['danhSachtheloai'] ?: 'Điện ảnh'); ?></strong></div>
        <div><span class="text-slate-400">Đạo diễn:</span> <strong class="ml-1"><?php echo LamSachDauRa($phim['daodien']); ?></strong></div>
        <div><span class="text-slate-400">Khởi chiếu:</span> <strong class="ml-1"><?php echo DinhDangNgay($phim['ngaykhoichieu']); ?></strong></div>
        <div><span class="text-slate-400">Nhà phát hành:</span> <strong class="ml-1"><?php echo LamSachDauRa($phim['tennhaphathanh'] ?: 'Chưa cập nhật'); ?></strong></div>
      </div>
    </div>
  </div>
</section>


<section class="max-w-[1280px] mx-auto px-4 py-10">
  <h2 class="font-display font-bold text-2xl mb-4">Lịch Chiếu Theo Ngày</h2>

  <?php if ($ngayCoSuat): ?>
    <nav class="dailich mb-5" aria-label="Ngày có suất chiếu">
      <?php foreach ($ngayCoSuat as $ngayItem => $soSuat): ?>
        <a href="<?= LamSachDauRa(DuongDanGoc . '/chitietphim.php?' . http_build_query(['duongdan' => $phim['duongdan'], 'ngay' => $ngayItem])) ?>"
           <?= $ngayItem === $ngayChon ? 'aria-current="date"' : '' ?>>
          <strong><?= DinhDangNgay($ngayItem, 'd/m') ?></strong>
          <span><?= (int)$soSuat ?> suất</span>
        </a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>
  <?php if (empty($cacSuat)): ?>
    <div class="p-8 rounded-2xl bg-white/5 border border-white/10 text-center text-sm text-slate-400">
      <?= $phim['trangthai'] === 'ngungchieu' ? 'Phim chưa có lịch chiếu tại Ngôi Sao Cinema.' : 'Chưa có suất chiếu cho ngày đã chọn. Vui lòng thử ngày khác.' ?>
    </div>
  <?php else: ?>
    <div class="space-y-4">
      <?php foreach ($cacSuat as $suat):
        $dangMoBan = $suat['trangthai'] === 'mobanve' && $suat['ghetrong'] > 0 && strtotime($suat['giobatdau']) > time();
      ?>
        <div class="p-4 rounded-2xl bg-white/5 border border-white/10 flex flex-wrap items-center justify-between gap-4">
          <div>
            <div class="font-bold text-sm"><?php echo LamSachDauRa($suat['tenrap']); ?> • <span class="text-amber-400"><?php echo LamSachDauRa($suat['tenphong']); ?> (<?php echo NhanDinhDang((string)$suat['dinhdangchieu']); ?>)</span></div>
            <div class="text-xs text-slate-400 mt-0.5">Giá cơ bản từ <?php echo DinhDangTien((int)$suat['giacoban']); ?> • Còn <?php echo (int)$suat['ghetrong']; ?> ghế trống</div>
          </div>
          <?php if ($dangMoBan): ?>
          <a href="<?php echo LamSachDauRa(DuongDanGoc . '/chonghe.php?masuatchieu=' . (int)$suat['id']); ?>" class="nutchinh px-5 py-2.5 rounded-xl text-xs font-bold">
            <?php echo date('H:i', strtotime((string)$suat['giobatdau'])); ?> • Chọn ghế
          </a>
          <?php else: ?>
            <span class="text-xs text-slate-400"><?= DinhDangNgay($suat['giobatdau'], 'H:i') ?> · Đã đóng bán</span>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="max-w-7xl mx-auto px-4 pb-8">
  <h2 class="text-2xl font-bold mb-4">Đánh giá từ khán giả</h2>
  <?php if ($thongbao): ?><p class="thongbaoviec" role="status"><?= LamSachDauRa($thongbao) ?></p><?php endif ?>
  <?php if ($duocdanhgia): ?>
  <form method="post" class="khungviec">
    <?= ONhapCsrf() ?>
    <label>Số sao<select name="sosao"><?php for ($sao = 5; $sao > 0; $sao--): ?><option value="<?= $sao ?>"><?= $sao ?> sao</option><?php endfor ?></select></label>
    <label>Nhận xét<input name="noidung" required maxlength="255"></label>
    <button class="nutchinh">Gửi đánh giá</button>
  </form>
  <?php endif ?>
  <?php if (!$danhgia): ?><p class="text-slate-400">Chưa có đánh giá cho phim này.</p><?php endif ?>
  <?php foreach ($danhgia as $dong): ?>
    <article class="thelich"><strong><?= LamSachDauRa($dong['hoten']) ?></strong> · <?= (int)$dong['sosao'] ?>/5
      <p class="mt-2"><?= LamSachDauRa($dong['noidung']) ?></p>
    </article>
  <?php endforeach ?>
</section>
<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
