<?php
declare(strict_types=1);

require_once __DIR__ . '/thuvien/hamchung.php';

header('Content-Type: text/plain; charset=UTF-8');
echo "User-agent: *\nDisallow: " . DuongDanGoc . "/noibo/\nDisallow: " . DuongDanGoc . "/thanhtoan.php\n";
echo "Sitemap: " . DiaChiDayDu(DuongDanGoc . '/sitemap.xml') . "\n";
