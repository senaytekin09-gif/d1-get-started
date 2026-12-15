<?php
// Takipçim gizlilik politikası. Google Play mağaza kaydı bu sayfanın adresini ister: https://takipcim.co/gizlilik/
// Şirket bilgileri buradan değiştirilir.
$SIRKET   = 'ALTIN ARAS BİLİŞİM ANONİM ŞİRKETİ';
$ADRES    = '';                 // şirket adresi; boşsa gösterilmez
$TELEFON  = '0533 070 74 31';
$EPOSTA   = '';                 // boşsa gösterilmez
$GUNCEL   = '15 Aralık 2026';   // son güncelleme tarihi
header('Cache-Control: no-cache');
$h = fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Takipçim · Gizlilik Politikası</title>
<meta name="description" content="Takipçim araç takip sistemi ve Android uygulamalarının gizlilik politikası.">
<link rel="icon" type="image/png" sizes="192x192" href="/marka/favicon-192.png">
<link rel="icon" type="image/png" sizes="48x48" href="/marka/favicon-48.png">
<style>
:root{--bg:#f3f5f9;--ink:#101828;--mute:#667085;--line:#e4e7ec;--brand:#00879f;--nav:#06303a}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.65 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
header{background:var(--nav);padding:14px 20px}
header a{display:inline-flex;align-items:center;gap:10px;color:#fff;text-decoration:none;font-weight:700}
main{max-width:820px;margin:28px auto;padding:28px 24px;background:#fff;border:1px solid var(--line);border-radius:14px}
h1{margin:0 0 4px;font-size:28px;line-height:1.2}
h2{margin:28px 0 8px;font-size:19px;color:var(--brand)}
p,li{color:#344054}
ul{padding-left:22px}
.mute{color:var(--mute);font-size:14px}
footer{text-align:center;color:var(--mute);font-size:14px;padding:0 20px 32px}
footer a{color:var(--brand)}
</style>
</head>
<body>
<header><a href="/"><img src="/marka/takipcim-ikon-beyaz.png" alt="" style="height:34px"><img src="/marka/takipcim-kelime-beyaz.png" alt="Takipçim" style="height:22px"></a></header>
<main>
<h1>Gizlilik Politikası</h1>
<p class="mute">Son güncelleme: <?= $h($GUNCEL) ?></p>

<p>Bu politika, takipcim.co web sitesi, “Takipçim Şoför” ve “Takipçim Merkez” Android uygulamalarından (birlikte “Takipçim”) oluşan araç takip ve filo yönetim sisteminde hangi kişisel verilerin işlendiğini, neden işlendiğini, ne kadar saklandığını ve haklarınızı açıklar.</p>

<h2>1. Kim sorumlu?</h2>
<p>Takipçim hizmetini <?= $h($SIRKET) ?> sunar<?= $ADRES !== '' ? ' (' . $h($ADRES) . ')' : '' ?>. Takipçim’i kullanan her firma, kendi şoförlerinin ve araçlarının verileri bakımından veri sorumlusudur. Takipçim bu verileri firma adına ve firmanın talimatıyla işler. Firmaların verileri birbirinden ayrı tutulur. Bir firma yalnızca kendi şoförlerini ve araçlarını görebilir.</p>

<h2>2. Takipçim Şoför uygulaması hangi verileri toplar?</h2>
<ul>
  <li><b>Kayıt bilgileri:</b> Firmanızın sisteme girdiği adınız, telefon numaranız ve aracınızın plakası. Uygulamaya telefon numaranız ve firmanızın verdiği 4 haneli kayıt koduyla bir kez giriş yaparsınız.</li>
  <li><b>Konum bilgisi:</b> Yalnızca siz “Sefere başla” dediğinizde, “Seferi bitir” diyene kadar. Gönderilen bilgiler enlem, boylam, konum doğruluğu, hız ve zamandır. Konum yaklaşık 15 saniyede bir gönderilir.</li>
  <li><b>Arka planda konum:</b> Sefer sürerken telefon kilitli olsa veya başka bir uygulamaya geçseniz de konum gönderilmeye devam eder. Bu sırada bildirim çubuğunda “Takipçim” bildirimi sürekli görünür. Sefer bitince konum toplanması tamamen durur.</li>
  <li><b>İnternet yokken:</b> Konumlar yalnızca telefonunuzda geçici olarak saklanır ve bağlantı gelince gönderilip telefondan silinir.</li>
</ul>
<p>Uygulama rehberinize, fotoğraflarınıza, mesajlarınıza, mikrofonunuza veya kameranıza erişmez. Reklam göstermez ve reklam kimliği kullanmaz.</p>

<h2>3. Takipçim Merkez uygulaması ve web paneli hangi verileri işler?</h2>
<ul>
  <li>Firma kullanıcılarının kullanıcı adı ve şifresi. Şifreler geri çevrilemeyecek biçimde (karma) saklanır.</li>
  <li>Firmanın girdiği araç bilgileri (plaka, marka, model, muayene, sigorta ve kasko tarihleri) ve şoför bilgileri (ehliyet sınıfı ve tarihi, notlar).</li>
  <li>Şoförlerden gelen konumlar, bunlardan hesaplanan güzergâhlar, günlük özetler (km, hareket süresi, en yüksek hız, duraklamalar) ve uyarılar (hız aşımı, uzun duraklama, sinyal kesilmesi, bölgeye giriş ve çıkış).</li>
  <li>Güvenlik için işlem kaydı: hangi kullanıcının ne zaman hangi işlemi yaptığı ve hatalı giriş denemelerini sınırlamak için kullanılan IP adresi.</li>
  <li>Merkez uygulaması, panelden indirdiğiniz rapor dosyalarını (CSV veya PDF) yalnızca sizin seçtiğiniz yere kaydeder.</li>
</ul>

<h2>4. Veriler neden işlenir?</h2>
<p>Veriler yalnızca filo yönetimi için işlenir: araçların nerede olduğunu görmek, güzergâh ve sefer raporları çıkarmak, hız ve bölge uyarıları üretmek, araç belge tarihlerini hatırlatmak ve sistemi güvenli tutmak. Veriler satılmaz, reklam veya profil çıkarma amacıyla kullanılmaz ve üçüncü kişilerle paylaşılmaz. Yasal bir zorunluluk olduğunda yetkili makamlara verilebilir.</p>

<h2>5. Veriler ne kadar saklanır?</h2>
<ul>
  <li>Ayrıntılı konum geçmişi: 30 gün. Sonra kendiliğinden silinir.</li>
  <li>Uyarı kayıtları: 365 gün.</li>
  <li>Günlük özetler (km, süre gibi toplamlar): firma hesabı sürdükçe saklanır, konum noktası içermez.</li>
  <li>Şoför ve araç kartları: firma silene kadar ya da firmanın hesabı kapanana kadar.</li>
</ul>

<h2>6. Veriler nerede ve nasıl korunur?</h2>
<p>Veriler barındırma sağlayıcımız Hostinger’ın sunucularında saklanır. Uygulamalar ile sunucu arasındaki tüm iletişim şifreli (HTTPS) bağlantıyla yapılır. Veritabanına dışarıdan erişim kapalıdır, panel girişleri şifre ve deneme sınırıyla korunur ve her gece yedek alınır.</p>

<h2>7. İzinleri ve takibi nasıl durdurursunuz?</h2>
<ul>
  <li>“Seferi bitir” dediğinizde konum gönderimi hemen durur.</li>
  <li>Konum iznini telefonunuzun Ayarlar &gt; Uygulamalar &gt; Takipçim Şoför &gt; İzinler bölümünden istediğiniz zaman kapatabilirsiniz.</li>
  <li>Uygulamadaki “Bu telefondaki kaydı sil” düğmesi veya uygulamayı kaldırmak, telefonunuzdaki kaydı ve bekleyen konumları siler.</li>
  <li>Sistemdeki kaydınızın ve geçmiş verilerinizin silinmesi için firmanızın yöneticisine ya da bize başvurabilirsiniz.</li>
</ul>

<h2>8. KVKK kapsamındaki haklarınız</h2>
<p>6698 sayılı Kişisel Verilerin Korunması Kanunu’nun 11. maddesi uyarınca; verilerinizin işlenip işlenmediğini öğrenme, bilgi isteme, düzeltilmesini veya silinmesini isteme, itiraz etme ve zarara uğramanız hâlinde giderilmesini talep etme haklarına sahipsiniz. Başvurularınızı önce bağlı olduğunuz firmaya, ardından aşağıdaki iletişim bilgilerinden bize iletebilirsiniz.</p>

<h2>9. Çocuklar</h2>
<p>Takipçim işletmeler ve çalışanları için tasarlanmıştır. 18 yaşından küçüklere yönelik değildir.</p>

<h2>10. Değişiklikler</h2>
<p>Bu politikayı güncellediğimizde bu sayfadaki “Son güncelleme” tarihini değiştiririz.</p>

<h2>11. İletişim</h2>
<p><?= $h($SIRKET) ?><br>
Telefon ve WhatsApp: <?= $h($TELEFON) ?><?php if ($EPOSTA !== ''): ?><br>E-posta: <a href="mailto:<?= $h($EPOSTA) ?>"><?= $h($EPOSTA) ?></a><?php endif; ?></p>
</main>
<footer><a href="/">Giriş</a> · <a href="/fiyatlar/">Fiyatlar</a></footer>
</body>
</html>
