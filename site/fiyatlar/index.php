<?php
// Takipçim - herkese açık tanıtım ve fiyat sayfası.
// Fiyat ve iletişim bilgileri buradan değiştirilir.
$TABAN_FIYAT   = 25000;   // program fiyatı (TL)
$EK_FIYAT      = 2000;    // her sürücü paneli (sürücü/araç başına, TL)
$OPERATOR_FIYAT= 10000;   // her operatör paneli (TL)
$DAHIL_ARAC    = 0;       // taban fiyata dahil araç sayısı
$KDV_NOTU      = '/ yıl, KDV dahil'; // fiyatın yanında görünür
$ODEME_SEKLI   = 'Yıllık plan, KDV dahil';
$WHATSAPP      = '905330707431'; // ülke koduyla, boşluksuz
$TELEFON       = '0533 070 74 31';
$EPOSTA        = ''; // boşsa e-posta butonu gösterilmez
$HESAP_ADI     = 'ALTIN ARAS BİLİŞİM ANONİM ŞİRKETİ';
$BANKA         = 'Ziraat Bankası';
$IBAN          = 'TR91 0001 0013 9897 9380 4150 02';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
function tl($n){ return number_format($n, 0, ',', '.') . ' TL'; }
$h = fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?><!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Takipçim · Araç Takip ve Filo Yönetimi · Fiyatlar</title>
<meta name="description" content="Takipçim araç takip ve filo yönetim programı. Canlı konum, araç ve şoför kartları, uyarılar, bölgeler, raporlar ve Android uygulamaları. Yıllık planlar, KDV dahil.">
<link rel="icon" type="image/png" sizes="192x192" href="/marka/favicon-192.png">
<link rel="icon" type="image/png" sizes="48x48" href="/marka/favicon-48.png">
<link rel="apple-touch-icon" href="/marka/favicon-192.png">
<meta property="og:title" content="Takipçim · Araç Takip Sistemi">
<meta property="og:image" content="https://takipcim.co/marka/takipcim-ikon-buyuk.png">
<style>
:root{--bg:#f3f5f9;--card:#fff;--ink:#101828;--mute:#667085;--line:#e4e7ec;--nav:#06303a;--nav2:#0b4f5f;--brand:#00879f;--brand2:#4589ef;--cyan:#84e4ed;--brand-soft:#e6f6f8;--live:#12a150;--r:14px}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:var(--ink);background:var(--bg);line-height:1.55}
a{color:var(--brand)}
.wrap{max-width:1120px;margin:0 auto;padding:0 20px}
header.top{background:var(--nav);color:#fff}
header.top .wrap{display:flex;align-items:center;justify-content:space-between;height:72px}
.logo{display:flex;align-items:center;gap:10px;text-decoration:none}
.logo .pin{height:40px}.logo .wm{height:22px}
.top nav a{color:#bfeaf0;text-decoration:none;margin-left:22px;font-size:15px}
.top nav a.btn{color:#fff}
.btn{display:inline-block;background:var(--brand);color:#fff;text-decoration:none;padding:12px 22px;border-radius:10px;font-weight:700;border:0;cursor:pointer;font-size:16px}
.btn.green{background:#16a34a}
.btn.ghost{background:transparent;border:2px solid rgba(255,255,255,.5)}
.btn.small{padding:8px 14px;font-size:14px}
.hero{background:radial-gradient(1200px 500px at 85% 20%,rgba(132,228,237,.18),transparent 60%),linear-gradient(160deg,var(--nav) 0%,var(--nav2) 100%);color:#fff;padding:64px 0 84px;overflow:hidden}
.hero .wrap{display:grid;grid-template-columns:1.25fr 1fr;gap:40px;align-items:center}
.hero-logo{background:#fff;border-radius:28px;padding:34px;box-shadow:0 30px 80px rgba(0,0,0,.35),0 0 0 8px rgba(132,228,237,.18);text-align:center}
.hero-logo img{display:block;margin:0 auto;height:auto}.hero-logo .hl-pin{width:150px;margin-bottom:26px}.hero-logo .hl-wm{width:100%;max-width:360px}.hl-sub{color:var(--brand);font-weight:700;letter-spacing:.32em;font-size:15px;margin-top:14px}
.hero h1{font-size:44px;line-height:1.15;margin:0 0 16px;max-width:760px}
.hero p{font-size:19px;color:#cdeff3;max-width:640px;margin:0 0 28px}
.hero .cta{display:flex;gap:12px;flex-wrap:wrap}
.badges{display:flex;gap:18px;flex-wrap:wrap;margin-top:34px;color:#a7e3ea;font-size:14px}
.badges span::before{content:"✓ ";color:var(--cyan);font-weight:700}
section{padding:64px 0}
h2{font-size:32px;margin:0 0 10px;text-align:center}
.sub{color:var(--mute);text-align:center;margin:0 auto 40px;max-width:640px;font-size:17px}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:24px}
.feat .ic{font-size:28px;width:52px;height:52px;border-radius:12px;background:var(--brand-soft);display:flex;align-items:center;justify-content:center;margin-bottom:14px}
.feat h3{margin:0 0 6px;font-size:18px}
.feat p{margin:0;color:var(--mute);font-size:15px}
.pricing{background:#fff url(/marka/takipcim-ikon.png) no-repeat right -60px top 40px/320px;border-top:1px solid var(--line);border-bottom:1px solid var(--line);position:relative}
.pricing::before{content:"";position:absolute;inset:0;background:rgba(255,255,255,.92);pointer-events:none}
.pricing .wrap{position:relative}
.sec-ic{display:block;height:46px;margin:0 auto 12px}
.brandbar{background:var(--brand-soft);border-top:1px solid #cdebef;border-bottom:1px solid #cdebef;padding:26px 0;text-align:center}
.brandbar img{height:46px;max-width:90%}
.brandbar p{margin:8px 0 0;color:var(--brand);letter-spacing:.3em;font-weight:700;font-size:13px}
.plans{display:grid;grid-template-columns:1.2fr 1fr;gap:24px;align-items:stretch}
.plan{border:2px solid var(--brand);border-radius:18px;padding:32px;position:relative;background:#fff}
.plan .tag{position:absolute;top:-16px;left:28px;background:var(--brand);color:#fff;font-size:13px;font-weight:700;padding:5px 14px 5px 8px;border-radius:20px;display:flex;align-items:center;gap:6px}
.plan .tag img{height:18px}
.plan .plogo{position:absolute;top:24px;right:26px;height:56px;opacity:.95}
.plan h3{margin:0;font-size:22px}
.price{font-size:48px;font-weight:800;margin:14px 0 2px;letter-spacing:-1px}
.price small{font-size:18px;color:var(--mute);font-weight:600;letter-spacing:0}
.pnote{color:var(--mute);margin:0 0 20px}
.plan ul{list-style:none;padding:0;margin:0 0 26px}
.plan li{padding:7px 0 7px 28px;position:relative;border-bottom:1px dashed var(--line)}
.plan li::before{content:"✓";position:absolute;left:0;color:var(--live);font-weight:800}
.addon{border:1px solid var(--line);border-radius:18px;padding:32px;background:var(--bg)}
.addon .price{font-size:40px}
.calc{margin-top:22px;background:#fff;border:1px solid var(--line);border-radius:12px;padding:20px}
.calc label{font-weight:700;display:block;margin-bottom:10px}
.stepper{display:flex;align-items:center;gap:10px}
.stepper button{width:42px;height:42px;border-radius:10px;border:1px solid var(--line);background:#fff;font-size:22px;cursor:pointer}
.stepper input{width:80px;height:42px;text-align:center;font-size:20px;font-weight:700;border:1px solid var(--line);border-radius:10px}
.calc .row{display:flex;justify-content:space-between;padding:6px 0;color:var(--mute)}
.calc .total{display:flex;justify-content:space-between;border-top:2px solid var(--ink);margin-top:8px;padding-top:12px;font-size:22px;font-weight:800}
.steps{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;counter-reset:s}
.steps .card{counter-increment:s}
.steps .card::before{content:counter(s);background:var(--brand)!important;display:flex;width:36px;height:36px;border-radius:50%;background:var(--brand);color:#fff;font-weight:800;align-items:center;justify-content:center;margin-bottom:12px}
.steps h3{margin:0 0 6px;font-size:17px}.steps p{margin:0;color:var(--mute);font-size:15px}
.faq{max-width:800px;margin:0 auto}
.faq details{background:#fff;border:1px solid var(--line);border-radius:12px;padding:16px 20px;margin-bottom:10px}
.faq summary{font-weight:700;cursor:pointer}
.faq p{margin:10px 0 0;color:var(--mute)}
.contact{background:radial-gradient(900px 400px at 50% 0%,rgba(132,228,237,.18),transparent 60%),linear-gradient(160deg,var(--nav),var(--nav2));color:#fff;text-align:center}
.contact .clogo{width:300px;max-width:70%;margin:0 auto 22px;display:block}
.contact h2{color:#fff}.contact .sub{color:#cdeff3}
.contact .cta{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.odeme{max-width:560px;margin:34px auto 0;background:#fff;color:var(--ink);border-radius:18px;padding:24px 26px;text-align:left;box-shadow:0 20px 50px rgba(0,0,0,.25)}
.odeme h3{margin:0 0 4px;font-size:19px;display:flex;align-items:center;gap:8px}.odeme h3 img{height:26px}
.odeme .k{color:var(--mute);font-size:13px;margin-top:12px}.odeme .v{font-weight:700;font-size:16px}
.odeme .iban{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.odeme .iban .v{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:18px;letter-spacing:.02em}
.odeme button{border:1px solid var(--brand);background:var(--brand-soft);color:var(--brand);font-weight:700;border-radius:8px;padding:6px 12px;cursor:pointer}
.odeme .not{margin:14px 0 0;color:var(--mute);font-size:14px}
footer{background:#041f26;color:#8fc3cb;font-size:14px;padding:26px 0}
footer .flogo{display:flex;align-items:center;gap:10px}footer .flogo img{height:30px}footer .flogo img.wm{height:18px}
footer .wrap{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px}
footer a{color:#bfeaf0}
.wa{position:fixed;right:18px;bottom:18px;width:58px;height:58px;border-radius:50%;background:#16a34a;color:#fff;display:flex;align-items:center;justify-content:center;font-size:28px;text-decoration:none;box-shadow:0 8px 24px rgba(0,0,0,.25);z-index:9}
@media(max-width:900px){.hero .wrap{grid-template-columns:1fr}.hero-logo{max-width:320px;padding:24px;order:-1}.plan .plogo{display:none}.grid{grid-template-columns:1fr 1fr}.plans{grid-template-columns:1fr}.steps{grid-template-columns:1fr 1fr}.hero h1{font-size:34px}}
@media(max-width:560px){.grid,.steps{grid-template-columns:1fr}.top nav a:not(.btn){display:none}.hero-logo{max-width:250px;margin:0 auto}.hero-logo .hl-pin{width:90px;margin-bottom:14px}.hl-sub{font-size:11px}.logo .wm{height:17px}.logo .pin{height:34px}.hero{padding:44px 0 60px}.hero h1{font-size:29px}.hero p{font-size:17px}.price{font-size:40px}h2{font-size:26px}section{padding:46px 0}}
</style>
</head>
<body>
<header class="top"><div class="wrap">
  <a class="logo" href="/fiyatlar/" aria-label="Takipçim"><img class="pin" src="/marka/takipcim-ikon-beyaz.png" alt=""><img class="wm" src="/marka/takipcim-kelime-beyaz.png" alt="TAKİPCİM.CO"></a>
  <nav>
    <a href="#ozellikler">Özellikler</a>
    <a href="#fiyat">Fiyat</a>
    <a href="#sss">Sorular</a>
    <a class="btn small" href="/">Giriş yap</a>
  </nav>
</div></header>

<div class="hero"><div class="wrap">
  <div>
  <h1>Araçlarınız nerede, şoförleriniz ne yapıyor? Hepsi tek ekranda.</h1>
  <p>Takipçim; canlı konum, araç ve şoför kartları, anlık uyarılar, bölgeler ve raporlarla filonuzu kolayca yönetmenizi sağlar. Şoför uygulaması telefona kurulur, ek cihaz gerekmez.</p>
  <div class="cta">
    <a class="btn green" href="#fiyat">Fiyatları gör</a>
    <a class="btn ghost" href="#iletisim">Bize ulaşın</a>
  </div>
  <div class="badges"><span>Ek cihaz yok, sürücünün telefonu yeterli</span><span>İnternet yokken bile kayıt kaybolmaz</span><span>Her firmanın verisi ayrı ve güvende</span></div>
  </div>
  <div class="hero-logo"><img class="hl-pin" src="/marka/takipcim-ikon-buyuk.png" alt="" width="181" height="220"><img class="hl-wm" src="/marka/takipcim-kelime.png" alt="TAKİPCİM.CO" width="420" height="61"><div class="hl-sub">ARAÇ TAKİP SİSTEMİ</div></div>
</div></div>

<section id="ozellikler"><div class="wrap">
  <img class="sec-ic" src="/marka/takipcim-ikon.png" alt="">
  <h2>Neler yapabilirsiniz?</h2>
  <p class="sub">Küçük bir firmadan büyük filolara kadar ihtiyacınız olan her şey hazır.</p>
  <div class="grid">
    <div class="card feat"><div class="ic">📍</div><h3>Canlı takip</h3><p>Tüm araçları harita üzerinde anlık görün. Hız, son konum ve günlük güzergâh bir tıkla önünüzde.</p></div>
    <div class="card feat"><div class="ic">🚚</div><h3>Araç kartları</h3><p>Plaka, marka, model, muayene, sigorta ve kasko tarihleri. Süresi yaklaşan belgeler için önceden uyarı.</p></div>
    <div class="card feat"><div class="ic">👤</div><h3>Şoför kartları</h3><p>Ehliyet sınıfı ve tarihi, hangi araçla çalıştığı ve geçmiş görevleri tek kartta.</p></div>
    <div class="card feat"><div class="ic">🔔</div><h3>Anlık uyarılar</h3><p>Hız sınırı aşımı, uzun duraklama, sinyal kesilmesi ve bölgeye giriş-çıkışta hemen haber alın.</p></div>
    <div class="card feat"><div class="ic">🗺️</div><h3>Bölgeler</h3><p>Depo, şantiye veya müşteri adreslerini bölge olarak çizin; kim ne zaman geldi, ne kadar kaldı görün.</p></div>
    <div class="card feat"><div class="ic">📊</div><h3>Raporlar</h3><p>Günlük kilometre, yolda geçen süre, en yüksek hız, duraklamalar. Excel'e aktarın veya yazdırın.</p></div>
    <div class="card feat"><div class="ic">📱</div><h3>Android uygulamaları</h3><p>Şoför uygulaması konumu gönderir; merkez uygulamasıyla filonuz cebinizde, bildirimler telefonunuza gelir.</p></div>
    <div class="card feat"><div class="ic">👥</div><h3>Kullanıcılar ve yetkiler</h3><p>Yönetici, operatör ve sadece izleyen kullanıcılar. Kim ne yaptı, işlem kaydında görünür.</p></div>
    <div class="card feat"><div class="ic">🔒</div><h3>Güvenli ve yedekli</h3><p>Verileriniz her gece yedeklenir. Her firmanın bilgileri birbirinden tamamen ayrıdır.</p></div>
  </div>
</div></section>

<div class="brandbar"><img src="/marka/takipcim-kelime.png" alt="TAKİPCİM.CO"><p>ARAÇ TAKİP SİSTEMİ</p></div>

<section id="fiyat" class="pricing"><div class="wrap">
  <img class="sec-ic" src="/marka/takipcim-ikon.png" alt="">
  <h2>Sade ve net fiyat</h2>
  <p class="sub">Gizli ücret yok, fiyatlar yıllık ve KDV dahildir. Yönetici panelini alın, sürücü ve operatör sayısını ihtiyacınıza göre seçin.</p>
  <div class="plans">
    <div class="plan">
      <span class="tag"><img src="/marka/takipcim-ikon-beyaz.png" alt="">Takipçim.co Filo Yönetimi</span>
      <img class="plogo" src="/marka/takipcim-ikon.png" alt="">
      <h3>Yönetici paneli</h3>
      <div class="price"><?= $h(tl($TABAN_FIYAT)) ?> <small><?= $h($KDV_NOTU) ?></small></div>
      <p class="pnote"><?= $h($ODEME_SEKLI) ?><?= $DAHIL_ARAC > 0 ? ' · ' . (int)$DAHIL_ARAC . ' araç ve şoför dahil' : '' ?></p>
      <ul>
        <li>Merkez paneli (bilgisayar ve telefondan)</li>
        <li>Şoför ve merkez Android uygulamaları</li>
        <li>Canlı takip, günlük güzergâh</li>
        <li>Araç ve şoför kartları, belge tarihi uyarıları</li>
        <li>Hız, duraklama, sinyal ve bölge uyarıları</li>
        <li>Raporlar, Excel ve PDF çıktısı</li>
        <li>Yönetici hesabı, sadece izleyen kullanıcılar ve işlem kaydı</li>
        <li>Firma logonuzla kullanım, günlük yedekleme</li>
        <li>Kurulum ve kullanım desteği</li>
      </ul>
      <a class="btn" href="#iletisim" style="width:100%;text-align:center">Sipariş ver</a>
    </div>
    <div class="addon">
      <div style="display:flex;gap:28px;flex-wrap:wrap">
        <div><h3 style="margin:0;font-size:20px">Sürücü paneli</h3>
        <div class="price" style="font-size:34px"><?= $h(tl($EK_FIYAT)) ?> <small><?= $h($KDV_NOTU) ?></small></div>
        <p class="pnote">Takip edilecek her sürücü<br>(araç) için</p></div>
        <div><h3 style="margin:0;font-size:20px">Operatör paneli</h3>
        <div class="price" style="font-size:34px"><?= $h(tl($OPERATOR_FIYAT)) ?> <small><?= $h($KDV_NOTU) ?></small></div>
        <p class="pnote">Araçları takip edip uyarıları yöneten<br>her operatör için</p></div>
      </div>
      <div class="calc">
        <label for="adet">Kaç sürücünüz (aracınız) var?</label>
        <div class="stepper">
          <button type="button" onclick="deg(-1)" aria-label="azalt">−</button>
          <input id="adet" type="number" min="1" max="999" value="5" oninput="hesap()">
          <button type="button" onclick="deg(1)" aria-label="artır">+</button>
        </div>
        <label for="op" style="margin-top:16px">Kaç operatör paneli istiyorsunuz?</label>
        <div class="stepper">
          <button type="button" onclick="deg(-1,'op')" aria-label="azalt">−</button>
          <input id="op" type="number" min="0" max="99" value="0" oninput="hesap()">
          <button type="button" onclick="deg(1,'op')" aria-label="artır">+</button>
        </div>
        <div style="margin-top:16px">
          <div class="row"><span>Yönetici paneli</span><span><?= $h(tl($TABAN_FIYAT)) ?></span></div>
          <div class="row"><span id="ekyazi">Ek araç</span><span id="ektutar"></span></div>
          <div class="row"><span id="opyazi">Operatör paneli</span><span id="optutar"></span></div>
          <div class="total"><span>Yıllık toplam</span><span id="toplam"></span></div>
          <div style="color:var(--mute);font-size:14px;margin-top:6px">Tüm fiyatlar yıllıktır ve KDV dahildir.</div>
        </div>
        <a class="btn green" id="wasip" href="#" target="_blank" rel="noopener" style="width:100%;text-align:center;margin-top:16px">WhatsApp ile teklif iste</a>
      </div>
    </div>
  </div>
</div></section>

<section><div class="wrap">
  <h2>Nasıl başlarsınız?</h2>
  <p class="sub">Siparişten kullanıma birkaç adım.</p>
  <div class="steps">
    <div class="card"><h3>Bize ulaşın</h3><p>WhatsApp'tan sürücü ve operatör sayınızı yazın, ödemeyi <a href="#odeme">havale / EFT</a> ile yapın.</p></div>
    <div class="card"><h3>Firmanız açılsın</h3><p>Size özel firma hesabınız ve yönetici şifreniz hazırlanır.</p></div>
    <div class="card"><h3>Şoförler uygulamayı kursun</h3><p>Şoförler Android uygulamasını indirip telefon numarasıyla kayıt olur.</p></div>
    <div class="card"><h3>Takibe başlayın</h3><p>Araçlarınızı haritada görün, uyarı ve raporları kullanmaya başlayın.</p></div>
  </div>
</div></section>

<section id="sss" style="padding-top:0"><div class="wrap">
  <h2>Sık sorulan sorular</h2>
  <p class="sub">Aklınıza takılan başka bir şey varsa bize yazın.</p>
  <div class="faq">
    <details><summary>Araca cihaz takmak gerekiyor mu?</summary><p>Hayır. Şoförün Android telefonuna kurulan Takipçim uygulaması konumu gönderir. Ek donanım ve montaj masrafı yoktur.</p></details>
    <details><summary>İnternet çekmeyen yerlerde ne olur?</summary><p>Uygulama konumları telefonda saklar, internet gelince hepsini sırayla gönderir. Güzergâh kaybolmaz.</p></details>
    <details><summary>Sonradan sürücü ekleyebilir miyim?</summary><p>Evet. Her yeni sürücü (araç) için yıllık <?= $h(tl($EK_FIYAT)) ?> ödeyerek istediğiniz zaman ekleyebilirsiniz.</p></details>
    <details><summary>Operatör paneli nedir?</summary><p>Operatör, araçları haritada takip eden, uyarıları gören ve araç-şoför bilgilerini güncelleyen çalışanınızdır. Her operatöre kendi kullanıcı adı ve şifresi verilir; ücreti operatör başına yıllık <?= $h(tl($OPERATOR_FIYAT)) ?>.</p></details>
    <details><summary>Bilgilerimi başka firmalar görebilir mi?</summary><p>Hayır. Her firmanın araçları, şoförleri ve raporları tamamen ayrıdır; sadece sizin kullanıcılarınız görebilir.</p></details>
    <details><summary>Telefondan da kullanabilir miyim?</summary><p>Evet. Merkez paneli telefon tarayıcısında çalışır, ayrıca merkez Android uygulamasıyla uyarılar bildirim olarak gelir.</p></details>
    <details><summary>Ödemeyi nasıl yapıyorum?</summary><p>Planlar yıllıktır ve fiyatlara KDV dahildir. Ödemeyi <?= $h($HESAP_ADI) ?> adına <?= $h($BANKA) ?> hesabımıza havale veya EFT ile yapabilirsiniz: <b><?= $h($IBAN) ?></b>. Dekontu WhatsApp'tan gönderdiğinizde faturanız kesilir ve hesabınız açılır; yıl dolmadan yenileme için sizi ararız.</p></details>
  </div>
</div></section>

<section id="iletisim" class="contact"><div class="wrap">
  <img class="clogo" src="/marka/takipcim-logo-beyaz.png" alt="Takipçim.co">
  <h2>Hemen başlayalım</h2>
  <p class="sub">Araç sayınızı söyleyin, aynı gün kurulumunuzu yapalım.</p>
  <div class="cta">
    <a class="btn green" href="https://wa.me/<?= $h($WHATSAPP) ?>?text=<?= rawurlencode('Merhaba, Takipçim programı hakkında bilgi almak istiyorum.') ?>" target="_blank" rel="noopener">WhatsApp'tan yazın</a>
    <a class="btn ghost" href="tel:<?= $h(preg_replace('/\s+/', '', $TELEFON)) ?>">📞 <?= $h($TELEFON) ?></a>
<?php if ($EPOSTA): ?>    <a class="btn ghost" href="mailto:<?= $h($EPOSTA) ?>">✉️ <?= $h($EPOSTA) ?></a>
<?php endif; ?>  </div>
  <div class="odeme" id="odeme">
    <h3><img src="/marka/takipcim-ikon.png" alt="">Ödeme bilgileri (havale / EFT)</h3>
    <div class="k">Alıcı</div><div class="v"><?= $h($HESAP_ADI) ?></div>
    <div class="k">Banka</div><div class="v"><?= $h($BANKA) ?></div>
    <div class="k">IBAN</div>
    <div class="iban"><span class="v" id="ibanYazi"><?= $h($IBAN) ?></span><button type="button" onclick="ibanKopyala(this)">Kopyala</button></div>
    <p class="not">Açıklama kısmına firma adınızı yazın. Ödemeden sonra dekontu WhatsApp'tan gönderin, hesabınızı aynı gün açalım.</p>
  </div>
</div></section>

<footer><div class="wrap">
  <span class="flogo"><img src="/marka/takipcim-ikon-beyaz.png" alt=""><img class="wm" src="/marka/takipcim-kelime-beyaz.png" alt="TAKİPCİM.CO"><span>© <?= date('Y') ?> · Araç Takip Sistemi</span></span>
  <span><a href="/">Müşteri girişi</a></span>
</div></footer>

<a class="wa" href="https://wa.me/<?= $h($WHATSAPP) ?>" target="_blank" rel="noopener" aria-label="WhatsApp">💬</a>

<script>
const TABAN=<?= (int)$TABAN_FIYAT ?>, EK=<?= (int)$EK_FIYAT ?>, OP=<?= (int)$OPERATOR_FIYAT ?>, DAHIL=<?= (int)$DAHIL_ARAC ?>, WA=<?= json_encode($WHATSAPP) ?>, KDV=<?= json_encode($KDV_NOTU) ?>;
const fmt=n=>n.toLocaleString('tr-TR')+' TL';
const el=id=>document.getElementById(id);
function deg(d,id){id=id||'adet';const i=el(id),mn=id=='op'?0:1;i.value=Math.max(mn,Math.min(999,(parseInt(i.value)||0)+d));hesap();}
function hesap(){
  const n=Math.max(1,Math.min(999,parseInt(el('adet').value)||1));
  const ek=Math.max(0,n-DAHIL);
  el('ekyazi').textContent='Sürücü paneli ('+ek+' × '+fmt(EK)+')';
  el('ektutar').textContent=fmt(ek*EK);
  const op=Math.max(0,Math.min(99,parseInt(el('op').value)||0));
  el('opyazi').textContent='Operatör paneli ('+op+' × '+fmt(OP)+')';
  el('optutar').textContent=fmt(op*OP);
  const t=TABAN+ek*EK+op*OP;
  el('toplam').textContent=fmt(t);
  el('wasip').href='https://wa.me/'+WA+'?text='+encodeURIComponent('Merhaba, Takipçim için teklif almak istiyorum: '+n+' sürücü'+(op?', '+op+' operatör':'')+'. Hesaplanan tutar: '+fmt(t)+(KDV?' '+KDV:''));
}
hesap();
function ibanKopyala(b){const t=el('ibanYazi').textContent.replace(/\s+/g,'');const ok=()=>{b.textContent='Kopyalandı';setTimeout(()=>b.textContent='Kopyala',2000)};if(navigator.clipboard)navigator.clipboard.writeText(t).then(ok,()=>{});else{const a=document.createElement('textarea');a.value=t;document.body.appendChild(a);a.select();document.execCommand('copy');a.remove();ok();}}
</script>
</body>
</html>
