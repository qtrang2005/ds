<?php
declare(strict_types=1);

require_once __DIR__ . '/thuvien/hamchung.php';

header('Content-Type: application/xml; charset=UTF-8');
$duongdan = ['index.php', 'phim.php', 'lichchieu.php', 'rap.php', 'khuyenmai.php', 'thanhvien.php',
    'tintuc.php', 'gioithieu.php', 'tuyendung.php', 'lienhe.php'];
$phim = KetNoiCSDL::LayKetNoi()->query("SELECT duongdan FROM phim WHERE hienthicongkhai = 1")->fetchAll();
foreach ($phim as $dong) {
    $duongdan[] = 'chitietphim.php?duongdan=' . rawurlencode($dong['duongdan']);
}
echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach ($duongdan as $trang) {
    echo '<url><loc>' . htmlspecialchars(DiaChiDayDu(DuongDanGoc . '/' . $trang), ENT_XML1, 'UTF-8') . '</loc></url>';
}
echo '</urlset>';
