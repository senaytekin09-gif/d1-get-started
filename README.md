# Takipçim (takipcim.co)

Takipçim, firmaların araçlarını ve şoförlerini canlı haritada izlediği bir filo takip sistemidir.
Bu depo, takipcim.co sitesinin ve Android uygulamalarının kaynak kodunu saklar.
Site Hostinger'da çalışır; bu depo yalnızca kodun sürümlü kopyasıdır, siteyi kendiliğinden değiştirmez.

## Klasörler

- `site/` takipcim.co sitesinin dosyaları (Hostinger'daki `public_html` ile aynı yapı)
  - `index.php` merkez paneli (giriş, harita, araçlar, şoförler, uyarılar, bölgeler, raporlar, firmalar)
  - `api.php` panelin ve uygulamaların konuştuğu arka uç (`api.php?a=...`)
  - `lib.php` ortak kod ve veritabanı şeması (`migrate()` ile otomatik güncellenir)
  - `surucu.php` şoförün tarayıcıdan kullandığı sayfa
  - `fiyatlar/index.php` herkese açık fiyat sayfası (fiyatlar ve iletişim dosyanın başındaki değişkenlerde)
  - `yedekle.php` her gece çalışan yedekleme ve günlük özet işi (cron)
  - `indir/` Android uygulamalarının APK dosyaları
  - `icons/`, `marka/` simgeler ve logo
  - `data/` canlı SQLite veritabanının durduğu klasör. Depoda sadece erişimi kapatan `.htaccess` vardır.
- `android/` iki Android uygulaması (sürüm 2.0)
  - `sofor/` şoför uygulaması (arka planda konum gönderir)
  - `merkez/` merkez uygulaması (paneli uygulama içinde açar)

## Teknoloji

PHP 8 ve SQLite (PDO), ek kütüphane yok. Harita için Leaflet (unpkg üzerinden).
Android uygulamaları Java, Gradle 8.14, AGP 8.13, targetSdk 36, minSdk 24.

## Depoya girmeyenler

- `site/data/takipcim.sqlite` (canlı müşteri ve konum verisi) ve `site/data/oturum/`
- Android imza anahtarı `takipcim-imza.jks` ve `imza.properties` (şifreler).
  Uygulamayı derlemek için bu iki dosyayı güvenli yerden `android/` klasörüne koyun.

## Henüz eklenmeyen dosyalar

Canlı sitede olup bu ilk aktarımda okunamayan birkaç görsel var:
`site/icon.svg`, `site/icon-merkez.svg`, `site/icons/sofor-512.png`, `site/icons/merkez-512.png`.
`site/marka/` içindeki logolar orijinal hâlleridir; sitedekiler aynı görselin küçültülmüş sürümleridir.

## Yayına alma

Şimdilik dosyalar Hostinger'a elle (Hostinger paneli veya API) yüklenir. Her yüklemeden önce
canlı sitenin ve veritabanının yedeği alınır. Veritabanı şeması `lib.php` içindeki `migrate()` ile
ilk istekte kendiliğinden güncellenir.
