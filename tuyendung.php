<?php
declare(strict_types=1);
require_once __DIR__ . '/thuvien/hamchung.php';
require_once __DIR__ . '/thuvien/chongcsrf.php';

KhoiTaoPhienAnToan();
$pdo = KetNoiCSDL::LayKetNoi();
$thongBao = (string)($_SESSION['ho_so_tuyen_dung'] ?? '');
unset($_SESSION['ho_so_tuyen_dung']);
$loi = '';
$maTin = 0;
$hoTen = $soDienThoai = $email = $gioiThieu = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maTin = (int)($_POST['matuyendung'] ?? 0);
    $hoTen = trim((string)($_POST['hoten'] ?? ''));
    $soDienThoai = trim((string)($_POST['sodienthoai'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $gioiThieu = trim((string)($_POST['thugioithieu'] ?? ''));
    if (!KiemTraTokenCsrf($_POST['matokencsrf'] ?? '')) {
        $loi = 'Phiên gửi đã hết hạn. Vui lòng thử lại.';
    } elseif ($maTin < 1 || $hoTen === '' || mb_strlen($hoTen) > 120
        || !preg_match('/^[0-9+(). -]{8,25}$/D', $soDienThoai)
        || ($email !== '' && (strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)))
        || mb_strlen($gioiThieu) > 2000) {
        $loi = 'Vui lòng kiểm tra vị trí, họ tên, số điện thoại và email.';
    } else {
        $lenh = $pdo->prepare("
            INSERT INTO ungvien (matuyendung, hoten, email, sodienthoai, thugioithieu, trangthai)
            SELECT id, ?, ?, ?, ?, 'moi' FROM tuyendung
            WHERE id = ? AND trangthai = 'dangtuyen' AND soluong > 0
        ");
        $lenh->execute([$hoTen, $email, $soDienThoai, $gioiThieu, $maTin]);
        if ($lenh->rowCount() === 1) {
            $_SESSION['ho_so_tuyen_dung'] = 'Đã gửi hồ sơ ứng tuyển.';
            header('Location: ' . DuongDanGoc . '/tuyendung.php#vitri', true, 303);
            exit;
        }
        $loi = 'Vị trí này đã ngừng nhận hồ sơ. Vui lòng chọn vị trí khác.';
    }
}

$dsTin = $pdo->query("
    SELECT td.*, r.ten AS tenrap
    FROM tuyendung td LEFT JOIN rap r ON td.marap = r.id
    WHERE td.trangthai = 'dangtuyen' AND td.soluong > 0
    ORDER BY td.id DESC
")->fetchAll();
$tieuDeTrang = 'Tuyển dụng - ' . TenCongTy;
require_once __DIR__ . '/thuvien/dautrang.php';
?>

<section id="vitri" class="max-w-[1280px] mx-auto px-4 py-8">
  <h1 class="font-display font-extrabold text-3xl md:text-4xl mb-4">Tuyển dụng Ngôi Sao Cinema</h1>

  <?php if ($thongBao || $loi): ?>
    <p role="<?= $loi ? 'alert' : 'status' ?>" class="mb-4 p-4 rounded-xl border border-white/15 bg-white/5">
      <?= LamSachDauRa($loi ?: $thongBao) ?>
    </p>
  <?php endif; ?>

  <?php if (!$dsTin): ?>
    <div class="rounded-2xl border border-white/15 bg-white/5 p-6 md:p-8">
      <h2 class="text-xl font-bold">Chưa có vị trí đang tuyển</h2>
      <p class="mt-2 text-slate-400">Các vị trí sẽ xuất hiện tại đây khi Ngôi Sao Cinema mở đợt tuyển mới.</p>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
      <div class="lg:col-span-2 space-y-3">
        <?php foreach ($dsTin as $tin): ?>
          <article class="p-5 rounded-2xl bg-white/5 border border-white/15">
            <h2 class="font-bold text-xl"><?= LamSachDauRa($tin['vitri']) ?></h2>
            <p class="text-sm mt-1"><?= LamSachDauRa($tin['tenrap'] ?: 'Toàn cụm') ?> · <?= (int)$tin['soluong'] ?> người · <?= LamSachDauRa($tin['mucluong']) ?></p>
            <?php if ($tin['mota']): ?><p class="mt-2 text-slate-400"><?= LamSachDauRa($tin['mota']) ?></p><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>

      <form method="post" class="bg-white/5 border border-white/15 rounded-2xl p-5 space-y-3">
        <?= ONhapCsrf() ?>
        <h2 class="font-bold text-xl">Nộp hồ sơ</h2>
        <label class="block">
          Vị trí ứng tuyển
          <select name="matuyendung" required class="w-full bg-slate-900 border border-white/15 rounded-xl px-3 py-2">
            <option value="">Chọn vị trí ứng tuyển</option>
            <?php foreach ($dsTin as $tin): ?>
              <option value="<?= (int)$tin['id'] ?>" <?= $maTin === (int)$tin['id'] ? 'selected' : '' ?>>
                <?= LamSachDauRa($tin['vitri'] . ' · ' . ($tin['tenrap'] ?: 'Toàn cụm')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <input type="text" name="hoten" required maxlength="120" autocomplete="name" aria-label="Họ và tên" placeholder="Họ và tên *" value="<?= LamSachDauRa($hoTen) ?>" class="w-full bg-slate-900 border border-white/15 rounded-xl px-3 py-2">
        <input type="tel" name="sodienthoai" required maxlength="25" autocomplete="tel" aria-label="Số điện thoại" placeholder="Số điện thoại *" value="<?= LamSachDauRa($soDienThoai) ?>" class="w-full bg-slate-900 border border-white/15 rounded-xl px-3 py-2">
        <input type="email" name="email" maxlength="120" autocomplete="email" aria-label="Email" placeholder="Email" value="<?= LamSachDauRa($email) ?>" class="w-full bg-slate-900 border border-white/15 rounded-xl px-3 py-2">
        <textarea name="thugioithieu" rows="3" maxlength="2000" aria-label="Giới thiệu" placeholder="Kinh nghiệm hoặc ca làm mong muốn" class="w-full bg-slate-900 border border-white/15 rounded-xl px-3 py-2"><?= LamSachDauRa($gioiThieu) ?></textarea>
        <button type="submit" class="nutchinh w-full py-2.5 rounded-xl font-bold">Gửi hồ sơ ứng tuyển</button>
      </form>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
