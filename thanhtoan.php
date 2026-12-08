<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';
require_once __DIR__ . '/thuvien/tinhgiave.php';
require_once __DIR__ . '/mohinh/suatchieu.php';

$maSuat = (int)($_POST['masuatchieu'] ?? 0);
$suat = SuatChieu::LayThongTinSuat($maSuat);
if (!$suat) {
    http_response_code(404);
    include __DIR__ . '/loi404.php';
    exit;
}

$gheChon = json_decode((string)($_POST['dulieughechon'] ?? '[]'), true);
$spChon = json_decode((string)($_POST['dulieusanpham'] ?? '[]'), true);
if (!is_array($gheChon) || empty($gheChon)) {
    header('Location: ' . DuongDanGoc . '/chonghe.php?masuatchieu=' . $maSuat);
    exit;
}
if (!is_array($spChon)) {
    $spChon = [];
}

$pdo = KetNoiCSDL::LayKetNoi();
$tinhToan = TinhTongDonHang($pdo, $maSuat, $gheChon, $spChon);
if (!$tinhToan['thanhcong']) {
    header('Location: ' . DuongDanGoc . '/chonghe.php?masuatchieu=' . $maSuat);
    exit;
}

$dsMaGiamGia = LayMaGiamGiaChoDon($pdo, $tinhToan);

$tieuDeTrang = 'Thanh Toán Đơn Hàng - ' . TenCongTy;
$tatHieuUngNang = true;
require_once __DIR__ . '/thuvien/dautrang.php';

$nd = NguoiDungHienTai();
$thongTinTv = null;
if ($nd) {
    $stmtTv = $pdo->prepare("SELECT * FROM `thanhvien` WHERE `manguoidung` = :nd LIMIT 1");
    $stmtTv->execute(['nd' => $nd['id']]);
    $thongTinTv = $stmtTv->fetch() ?: null;
}
?>

<section class="max-w-[1280px] mx-auto px-4 pt-8">
  <span class="text-xs font-bold uppercase text-amber-400">Bước 4 &amp; 5 • Thanh toán &amp; Nhận vé</span>
  <h1 class="font-display font-extrabold text-2xl md:text-3xl mb-6">Xác nhận giữ chỗ</h1>

  <form id="formthanhtoan" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <div class="lg:col-span-2 bg-white/5 border border-white/10 rounded-2xl p-6 space-y-5">
      <h2 class="font-display font-bold text-lg">Thông Tin Người Nhận Vé</h2>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label for="ohoten" class="block text-xs font-semibold text-slate-300 mb-1">Họ và tên *</label>
          <input type="text" id="ohoten" name="hoten" required value="<?php echo LamSachDauRa($thongTinTv['hoten'] ?? ($nd['hoten'] ?? '')); ?>" class="w-full bg-slate-900 border border-white/15 rounded-xl px-3.5 py-2.5 text-sm">
        </div>
        <div>
          <label for="osdt" class="block text-xs font-semibold text-slate-300 mb-1">Số điện thoại *</label>
          <input type="tel" id="osdt" name="sodienthoai" required value="<?php echo LamSachDauRa($thongTinTv['sodienthoai'] ?? ''); ?>" class="w-full bg-slate-900 border border-white/15 rounded-xl px-3.5 py-2.5 text-sm">
        </div>
      </div>

      <div>
        <label for="oemail" class="block text-xs font-semibold text-slate-300 mb-1">Email nhận vé sau khi thanh toán tại quầy (không bắt buộc)</label>
        <input type="email" id="oemail" name="email" value="<?php echo LamSachDauRa($thongTinTv['email'] ?? ''); ?>" class="w-full bg-slate-900 border border-white/15 rounded-xl px-3.5 py-2.5 text-sm">
      </div>

      <div>
        <label for="omagiamgia" class="block text-xs font-semibold text-slate-300 mb-1">Chọn mã giảm giá</label>
        <select id="omagiamgia" name="mamagiamgia" class="w-full bg-slate-900 border border-white/15 rounded-xl px-3.5 py-2.5 text-sm" <?= $dsMaGiamGia ? '' : 'disabled' ?>>
          <option value=""><?= $dsMaGiamGia ? 'Không sử dụng mã' : 'Không có mã áp dụng cho đơn này' ?></option>
          <?php foreach ($dsMaGiamGia as $maGiam): ?>
            <option value="<?= LamSachDauRa($maGiam['ma']) ?>"><?= LamSachDauRa($maGiam['ma']) ?> · Giảm <?= DinhDangTien($maGiam['giam']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($thongTinTv && (int)$thongTinTv['diemhientai'] > 0): ?>
        <label class="block text-xs" for="odiemthuong">Điểm sử dụng (có <?= (int)$thongTinTv['diemhientai'] ?> điểm)</label>
        <input class="w-full bg-slate-900 rounded-xl p-2.5" id="odiemthuong" type="number" min="0" max="<?= (int)$thongTinTv['diemhientai'] ?>" value="0">
      <?php endif ?>


      <p class="text-sm">Nhận mã giữ chỗ và thanh toán tại quầy trước hạn giữ ghế.</p>
    </div>

    <div class="bg-white/5 border border-white/10 rounded-2xl p-6 space-y-3 text-xs">
      <h2 class="font-display font-bold text-lg mb-2">Chi Tiết Đơn Hàng</h2>
      <div class="font-bold text-sm text-white"><?php echo LamSachDauRa($suat['tenphim']); ?></div>
      <div class="text-slate-400"><?php echo LamSachDauRa($suat['tenrap']); ?> • <?php echo LamSachDauRa($suat['tenphong']); ?></div>
      <div class="border-t border-white/10 pt-3 flex justify-between"><span class="text-slate-400">Tiền vé (<?php echo count($tinhToan['chitietve']); ?> ghế)</span><span id="hienthitienve" class="font-semibold"><?php echo DinhDangTien($tinhToan['tienve']); ?></span></div>
      <div class="flex justify-between"><span class="text-slate-400">Tiền bắp nước</span><span id="hienthitienbap" class="font-semibold"><?php echo DinhDangTien($tinhToan['tienbapnuoc']); ?></span></div>
      <div class="flex justify-between"><span class="text-slate-400">Giảm giá</span><span id="hienthigiamgia" class="font-semibold text-emerald-400">-<?php echo DinhDangTien($tinhToan['giamgia']); ?></span></div>
      <div class="flex justify-between"><span class="text-slate-400">Thuế VAT</span><span id="hienthivat" class="font-semibold"><?php echo DinhDangTien($tinhToan['thuevat']); ?></span></div>
      <div class="border-t border-white/10 pt-3 flex justify-between items-center text-sm">
        <span class="font-bold">Tổng thanh toán</span>
        <strong id="hienthitongtien" class="font-display font-extrabold text-2xl text-amber-400 tabular-nums"><?php echo DinhDangTien($tinhToan['tongtien']); ?></strong>
      </div>

      <button type="submit" id="nutthanhtoan" class="nutchinh w-full py-3.5 rounded-xl text-sm font-bold cursor-pointer mt-2">
        Nhận mã giữ chỗ
      </button>

    </div>
  </form>
</section>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const payloadCoBan = {
      masuatchieu: <?php echo $maSuat; ?>,
      kenhban: 'online',
      ghe: <?php echo json_encode($gheChon, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
      sanpham: <?php echo json_encode($spChon, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
      mathanhvien: <?php echo isset($thongTinTv['id']) ? (int)$thongTinTv['id'] : 'null'; ?>,
    };

    const nutGui = document.getElementById('nutthanhtoan');
    let lanTinh = 0;
    let dangGui = false;
    async function tinhLaiDon() {
      const lan = ++lanTinh;
      nutGui.disabled = true;
      try {
        const maCode = document.getElementById('omagiamgia').value.trim();
        const { data } = await TienIch.GoiApi(`${TienIch.LayDuongDanGoc()}/api/magiamgia.php`, {
          method: 'POST',
          body: JSON.stringify(Object.assign({}, payloadCoBan, { magiamgia: maCode, diemdung: Number(document.getElementById('odiemthuong')?.value || 0) })),
        });
        if (lan !== lanTinh) return;
        if (!data.thanhcong) {
          TienIch.HienToast(data.thongbao || 'Không áp dụng được mã giảm giá.', 'warning');
          return;
        }
        const d = data.dulieu;
        document.getElementById('hienthitienve').textContent = TienIch.DinhDangTien(d.tienve);
        document.getElementById('hienthitienbap').textContent = TienIch.DinhDangTien(d.tienbapnuoc);
        document.getElementById('hienthigiamgia').textContent = '-' + TienIch.DinhDangTien(d.giamgia);
        document.getElementById('hienthivat').textContent = TienIch.DinhDangTien(d.thuevat);
        document.getElementById('hienthitongtien').textContent = TienIch.DinhDangTien(d.tongtien);
      } catch {
        if (lan === lanTinh) TienIch.HienToast('Chưa thể cập nhật tổng tiền. Vui lòng thử lại.', 'warning');
      } finally {
        if (lan === lanTinh && !dangGui) nutGui.disabled = false;
      }
    }

    document.getElementById('omagiamgia').addEventListener('change', tinhLaiDon);
    document.getElementById('odiemthuong')?.addEventListener('change', tinhLaiDon);

    async function guiThanhToan() {
      const hoTen = document.getElementById('ohoten').value.trim();
      const sdt = document.getElementById('osdt').value.trim();
      const email = document.getElementById('oemail').value.trim();
      const maCode = document.getElementById('omagiamgia').value.trim();

      if (!hoTen || !sdt) {
        TienIch.HienToast('Vui lòng nhập họ tên và số điện thoại.', 'error');
        return;
      }

      if (nutGui.disabled) return;
      dangGui = true;
      nutGui.disabled = true;
      try {
        const { data } = await TienIch.GoiApi(`${TienIch.LayDuongDanGoc()}/api/thanhtoan.php`, {
          method: 'POST',
          body: JSON.stringify(Object.assign({}, payloadCoBan, {
            hoten: hoTen,
            sodienthoai: sdt,
            email: email,
            mamagiamgia: maCode,
            diemdung: Number(document.getElementById('odiemthuong')?.value || 0),
          })),
        });

        if (data.thanhcong && data.dulieu?.maphieu) {
          window.location.href = `${TienIch.LayDuongDanGoc()}/phieugiucho.php?ma=${encodeURIComponent(data.dulieu.maphieu)}`;
        } else {
          TienIch.HienToast(data.thongbao || 'Không thể xác nhận giữ chỗ.', 'error');
        }
      } catch {
        TienIch.HienToast('Mất kết nối. Vui lòng thử lại.', 'error');
      } finally {
        dangGui = false;
        nutGui.disabled = false;
      }
    }

    document.getElementById('formthanhtoan')?.addEventListener('submit', (e) => {
      e.preventDefault();
      guiThanhToan();
    });


  });
</script>

<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
