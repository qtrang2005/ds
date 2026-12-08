<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';

$tieuDeTrang = 'Liên Hệ - ' . TenCongTy;
require_once __DIR__ . '/thuvien/dautrang.php';
$pdo = KetNoiCSDL::LayKetNoi();

$thongBaoLh = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && KiemTraTokenCsrf($_POST['matokencsrf'] ?? '')) {
    $ten = trim((string)($_POST['ten'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $sdt = trim((string)($_POST['sodienthoai'] ?? ''));
    $chuDe = trim((string)($_POST['chude'] ?? 'Góp ý dịch vụ'));
    $noiDung = trim((string)($_POST['noidung'] ?? ''));

    if ($ten !== '' && $noiDung !== '') {
        $pdo->prepare("
            INSERT INTO `tinnhanlienhe` (`ten`, `email`, `sodienthoai`, `chude`, `noidung`, `trangthai`)
            VALUES (:ten, :em, :sdt, :cd, :nd, 'moi')
        ")->execute(['ten' => $ten, 'em' => $email, 'sdt' => $sdt, 'cd' => $chuDe, 'nd' => $noiDung]);
        $thongBaoLh = 'Cảm ơn bạn đã liên hệ! Chúng tôi đã ghi nhận tin nhắn.';
    } else {
        $thongBaoLh = 'Vui lòng nhập họ tên và nội dung tin nhắn.';
    }
}
?>

<section class="max-w-3xl mx-auto px-4 pt-8">
  <h1 class="font-display font-extrabold text-3xl mb-4">Liên Hệ &amp; Góp Ý</h1>
  <?php if ($thongBaoLh !== ''): ?>
    <div class="mb-4 p-4 rounded-xl bg-emerald-950/60 border border-emerald-600 text-xs text-emerald-200"><?php echo LamSachDauRa($thongBaoLh); ?></div>
  <?php endif; ?>

  <form method="post" class="bg-white/5 border border-white/10 rounded-2xl p-6 space-y-4">
    <?php echo ONhapCsrf(); ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <input type="text" name="ten" required placeholder="Họ và tên *" class="bg-slate-900 border border-white/15 rounded-xl px-3.5 py-2.5 text-sm">
      <input type="tel" name="sodienthoai" placeholder="Số điện thoại" class="bg-slate-900 border border-white/15 rounded-xl px-3.5 py-2.5 text-sm">
    </div>
    <input type="email" name="email" placeholder="Email" class="w-full bg-slate-900 border border-white/15 rounded-xl px-3.5 py-2.5 text-sm">
    <input type="text" name="chude" placeholder="Chủ đề" class="w-full bg-slate-900 border border-white/15 rounded-xl px-3.5 py-2.5 text-sm">
    <textarea name="noidung" rows="4" required placeholder="Nội dung liên hệ *" class="w-full bg-slate-900 border border-white/15 rounded-xl px-3.5 py-2.5 text-sm"></textarea>
    <button type="submit" class="nutchinh px-6 py-3 rounded-xl text-sm font-bold cursor-pointer">Gửi tin nhắn</button>
  </form>
</section>

<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
