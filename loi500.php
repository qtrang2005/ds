<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';
$tieuDeTrang = '500 - Lỗi Hệ Thống';
require_once __DIR__ . '/thuvien/dautrang.php';
?>
<section class="max-w-xl mx-auto px-4 py-20 text-center">
  <div class="font-display font-extrabold text-7xl text-amber-400">500</div>
  <h1 class="font-display font-bold text-2xl mt-2">Hệ thống đang gặp gián đoạn tạm thời</h1>
  <p class="text-xs text-slate-400 mt-2">Vui lòng tải lại trang hoặc kiểm tra kết nối cơ sở dữ liệu MySQL.</p>
  <a href="<?php echo LamSachDauRa(DuongDanGoc . '/index.php'); ?>" class="nutchinh inline-block mt-6 px-6 py-3 rounded-xl text-xs font-bold">Thử lại</a>
</section>
<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
