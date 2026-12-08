<?php

declare(strict_types=1);
require_once __DIR__ . '/cauhinh/ketnoicsdl.php';
require_once __DIR__ . '/thuvien/hamchung.php';
http_response_code(404);
$tieuDeTrang = '404 - Không Tìm Thấy Trang';
require_once __DIR__ . '/thuvien/dautrang.php';
?>
<section class="max-w-xl mx-auto px-4 py-20 text-center">
  <div class="font-display font-extrabold text-7xl text-rose-500">404</div>
  <h1 class="font-display font-bold text-2xl mt-2">Trang hoặc suất chiếu không tồn tại</h1>
  <p class="text-xs text-slate-400 mt-2">Đường dẫn có thể đã thay đổi hoặc suất chiếu đã kết thúc.</p>
  <a href="<?php echo LamSachDauRa(DuongDanGoc . '/index.php'); ?>" class="nutchinh inline-block mt-6 px-6 py-3 rounded-xl text-xs font-bold">Quay về trang chủ</a>
</section>
<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
