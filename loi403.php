<?php
declare(strict_types=1);

http_response_code(403);
$tieuDeTrang = 'Truy cập bị từ chối';
require_once __DIR__ . '/thuvien/dautrang.php';
?>
<section class="max-w-xl mx-auto px-5 py-20 text-center">
  <h1 class="font-display text-4xl font-bold">Bạn không có quyền truy cập</h1>
  <a class="inline-block mt-5 text-amber-300 underline" href="<?= LamSachDauRa(DuongDanGoc . '/index.php') ?>">Về trang chủ</a>
</section>
<?php require_once __DIR__ . '/thuvien/chantrang.php'; ?>
