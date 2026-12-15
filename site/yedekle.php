<?php
// Takipçim günlük yedek. Sadece sunucunun zamanlanmış görevi çalıştırır, tarayıcıdan açılamaz.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('Europe/Istanbul');

$site = __DIR__;
$home = getenv('TAKIPCIM_YEDEK_KOK') ?: dirname($site, 3);   // /home/kullanici
$dir  = $home . '/takipcim-yedek';
$keep = 30;                                                  // gün
if (!is_dir($dir)) mkdir($dir, 0700, true);
$day = date('Y-m-d');

// 1) Veritabanı: çalışırken bile tutarlı kopya
$dbFile = $site . '/data/takipcim.sqlite';
$dbOut  = "$dir/veritabani-$day.sqlite";
if (file_exists($dbFile)) {
    @unlink($dbOut);
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->exec('PRAGMA busy_timeout=10000');
    $pdo->exec('VACUUM INTO ' . $pdo->quote($dbOut));
    $pdo = null;
    $gz = gzopen("$dbOut.gz", 'wb9'); gzwrite($gz, file_get_contents($dbOut)); gzclose($gz);
    unlink($dbOut);
}

// 2) Site dosyaları (veritabanı hariç)
$zipOut = "$dir/site-$day.zip";
$z = new ZipArchive();
if ($z->open($zipOut, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($site, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = substr($f->getPathname(), strlen($site) + 1);
        if (str_starts_with($rel, 'data/takipcim.sqlite')) continue;
        $z->addFile($f->getPathname(), $rel);
    }
    $z->close();
}

// 3) Eski yedekleri temizle
foreach (glob("$dir/*") as $f) {
    if (is_file($f) && filemtime($f) < time() - $keep * 86400) unlink($f);
}
echo "Yedek tamam: $day\n";
foreach (glob("$dir/*$day*") as $f) echo basename($f), ' ', filesize($f), "\n";

// 4) Dünün rapor özetleri (konumlar 30 gün sonra silinse de raporlar kalsın)
try {
    require_once $site . '/lib.php';
    db()->exec('PRAGMA busy_timeout=10000');
    $n = 0;
    do { $k = summarize_days(null, 500); $n += $k; } while ($k === 500 && $n < 20000);
    echo "Rapor özetleri: $n gün\n";
} catch (Throwable $e) {
    echo 'Rapor özeti hatası: ', $e->getMessage(), "\n";
}
