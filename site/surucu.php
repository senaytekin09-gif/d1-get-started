<?php header('Cache-Control: no-store'); ?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#1240e0">
<title>Takipçim · Şoför</title>
<link rel="manifest" href="manifest.json">
<link rel="icon" href="icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="icons/sofor-192.png">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;500;600&display=swap">
<style>
:root{--bg:#f4f6fb;--ink:#0e1424;--mute:#5b6478;--line:#dfe3ec;--brand:#1240e0;--live:#12a150;--err:#d4351c}
*{box-sizing:border-box}
html,body{margin:0;min-height:100%}
body{background:var(--bg);color:var(--ink);font:16px/1.5 Inter,system-ui,sans-serif;padding:max(16px,env(safe-area-inset-top)) 16px max(24px,env(safe-area-inset-bottom))}
.wrap{max-width:440px;margin:0 auto;display:grid;gap:16px}
.top{display:flex;align-items:center;gap:10px}
.top h1{font:700 26px/1 "Space Grotesk",sans-serif;margin:0;color:var(--brand);letter-spacing:-.02em}
.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:20px;display:grid;gap:12px}
label{font-size:14px;font-weight:600}
input{width:100%;padding:14px;border:1px solid var(--line);border-radius:10px;font:inherit;font-size:18px}
input:focus{outline:2px solid var(--brand);outline-offset:-1px}
.btn{border:0;border-radius:12px;padding:16px;font:700 18px "Space Grotesk",sans-serif;cursor:pointer;background:var(--brand);color:#fff;width:100%}
.btn.stop{background:var(--err)}
.btn.small{font:500 14px Inter,sans-serif;padding:10px;background:transparent;color:var(--mute);border:1px solid var(--line)}
.msg{color:var(--err);font-size:14px;min-height:1.2em}
.note{font-size:13px;color:var(--mute)}
.who{display:flex;justify-content:space-between;align-items:center;gap:10px}
.who b{font-size:18px}
.plate{font:700 15px "Space Grotesk",sans-serif;border:2px solid var(--ink);border-radius:5px;padding:2px 8px}
.status{display:flex;align-items:center;gap:12px;padding:16px;border-radius:12px;background:#eef1f7}
.status.on{background:#e7f6ee}
.pulse{width:16px;height:16px;border-radius:50%;background:#8a93a6;flex:none}
.on .pulse{background:var(--live);box-shadow:0 0 0 0 rgba(18,161,80,.6);animation:p 1.6s infinite}
@keyframes p{70%{box-shadow:0 0 0 14px rgba(18,161,80,0)}100%{box-shadow:0 0 0 0 rgba(18,161,80,0)}}
@media(prefers-reduced-motion:reduce){.on .pulse{animation:none}}
.status b{display:block;font:700 18px "Space Grotesk",sans-serif}
.status span{font-size:14px;color:var(--mute)}
.hidden{display:none!important}
ul{margin:0;padding-left:18px;font-size:14px;color:var(--mute)}
</style>
</head>
<body>
<div class="wrap">
  <div class="top"><h1>Takipçim</h1><span class="note">Şoför</span></div>

  <a class="card" href="indir/takipcim-sofor.apk" style="text-decoration:none;color:inherit;display:flex;gap:12px;align-items:center;padding:14px 16px">
    <img src="icons/sofor-96.png" alt="" width="44" height="44" style="border-radius:10px">
    <span><b>Android uygulamasını indirin</b><br><span class="note">Telefon kilitliyken de konum gönderir. Önerilir.</span></span>
  </a>

  <form class="card" id="reg">
    <div><b style="font-size:18px">Kayıt ol</b><div class="note">Yöneticinizin size verdiği 4 haneli kodla bir kez kayıt olursunuz.</div></div>
    <label for="phone">Telefon numaranız</label>
    <input id="phone" inputmode="tel" autocomplete="tel" placeholder="05XX XXX XX XX" required>
    <label for="code">Kayıt kodu</label>
    <input id="code" inputmode="numeric" maxlength="4" placeholder="1234" required>
    <button class="btn">Kayıt ol</button>
    <div class="msg" id="regMsg"></div>
    <div class="note">Kayıt olduğunuzda, yalnızca “Sefere başla” dediğiniz sürece konumunuz işvereninizin araç takip sistemine gönderilir. “Seferi bitir” dediğinizde gönderim durur.</div>
  </form>

  <div class="card hidden" id="main">
    <div class="who"><b id="who"></b><span class="plate" id="plate"></span></div>
    <div class="status" id="status"><i class="pulse"></i><div><b id="stTitle">Sefer başlamadı</b><span id="stText">Konum gönderilmiyor.</span></div></div>
    <div class="status hidden" id="cmdBanner" style="background:#fff7e6;border:1px solid #f3c26b"><i class="pulse" style="background:#b45309;box-shadow:none;animation:none"></i><div><b>Merkez sefer başlatmanızı istiyor</b><span>Hazırsanız “Sefere başla”ya dokunun.</span></div></div>
    <button class="btn" id="toggle">Sefere başla</button>
    <div class="msg" id="mainMsg"></div>
    <ul>
      <li>Sefer boyunca bu sayfayı açık tutun; ekran açık kalır.</li>
      <li>Konum izni sorulursa “İzin ver” deyin.</li>
      <li>Kolay erişim için tarayıcı menüsünden “Ana ekrana ekle”yi seçin.</li>
    </ul>
    <button class="btn small" id="logoutBtn">Bu telefondaki kaydı sil</button>
  </div>
</div>

<script>
{
const $ = id => document.getElementById(id);
const store = {
  get(k){ try { return localStorage.getItem(k); } catch { return null; } },
  set(k,v){ try { localStorage.setItem(k,v); } catch {} },
  del(k){ try { localStorage.removeItem(k); } catch {} }
};
const SEND_EVERY = 15000;   // en sık 15 saniyede bir gönder
let token = store.get('tk_token'), watchId = null, queue = [], lastSent = 0, lastFix = null, wake = null, sendTimer = null, active = false, cmdTimer = null;

async function call(a, body) {
  const r = await fetch('api.php?a=' + a, {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(body)});
  const j = await r.json().catch(() => ({ok:false, error:'Sunucuya ulaşılamadı'}));
  if (r.status === 401 && token) { logout(j.error); }
  return j;
}

function showReg(msg) { $('reg').classList.remove('hidden'); $('main').classList.add('hidden'); $('regMsg').textContent = msg || ''; }
function showMain(name, plate) {
  $('reg').classList.add('hidden'); $('main').classList.remove('hidden');
  $('who').textContent = name; $('plate').textContent = plate || ''; $('plate').classList.toggle('hidden', !plate);
}

$('reg').addEventListener('submit', async e => {
  e.preventDefault();
  $('regMsg').textContent = '';
  const j = await call('d_register', {phone: $('phone').value, code: $('code').value.trim()});
  if (!j.ok) { $('regMsg').textContent = j.error; return; }
  token = j.token; store.set('tk_token', token);
  store.set('tk_name', j.name); store.set('tk_plate', j.plate || '');
  showMain(j.name, j.plate);
});

function setStatus(on, title, text) {
  $('status').classList.toggle('on', on);
  $('stTitle').textContent = title; $('stText').textContent = text;
  $('toggle').textContent = on ? 'Seferi bitir' : 'Sefere başla';
  $('toggle').classList.toggle('stop', on);
}

// Merkezin "sefer başlat" isteğini bekle (sefer kapalıyken): banner göster
async function checkCmd() {
  if (active || !token) return;
  const j = await call('d_me', {token}).catch(() => null);
  if (!j || !j.ok) return;
  $('cmdBanner').classList.toggle('hidden', j.cmd !== 'start');
}
function startCmdPoll() { clearInterval(cmdTimer); cmdTimer = setInterval(checkCmd, 20000); checkCmd(); }
function stopCmdPoll() { clearInterval(cmdTimer); cmdTimer = null; $('cmdBanner').classList.add('hidden'); }

async function keepAwake() {
  try { if ('wakeLock' in navigator && document.visibilityState === 'visible') wake = await navigator.wakeLock.request('screen'); } catch {}
}
document.addEventListener('visibilitychange', () => { if (active && document.visibilityState === 'visible') { keepAwake(); flush(); } });

function onFix(pos) {
  const c = pos.coords;
  lastFix = {lat:c.latitude, lng:c.longitude, acc:Math.round(c.accuracy), speed:c.speed, ts:Math.floor(pos.timestamp / 1000)};
  if (Date.now() - lastSent >= SEND_EVERY) { queue.push(lastFix); flush(); }
}

function onErr(err) {
  const m = {1:'Konum izni verilmedi. Tarayıcı ayarlarından bu siteye konum izni verin.', 2:'Konum alınamıyor. GPS açık mı?', 3:'Konum gecikti, tekrar deneniyor…'};
  $('mainMsg').textContent = m[err.code] || 'Konum hatası.';
  if (err.code === 1) stop();
}

async function flush() {
  if (!queue.length) return;
  const points = queue.slice(-200);
  lastSent = Date.now();
  const j = await call('d_ping', {token, points}).catch(() => null);
  if (j && j.ok) {
    queue = [];
    if (j.cmd === 'stop') { $('mainMsg').textContent = 'Merkez seferi bitirdi.'; stop(); return; }
    $('mainMsg').textContent = '';
    const t = new Date().toLocaleTimeString('tr-TR', {hour:'2-digit', minute:'2-digit', second:'2-digit'});
    setStatus(true, 'Konum gönderiliyor', `Son gönderim ${t} · ±${lastFix ? lastFix.acc : '?'} m`);
  } else {
    if (queue.length > 500) queue = queue.slice(-500);
    setStatus(true, 'İnternet yok', `${queue.length} konum bekliyor, bağlantı gelince gönderilecek.`);
  }
}

async function start() {
  if (!('geolocation' in navigator)) { $('mainMsg').textContent = 'Bu telefon konum desteklemiyor.'; return; }
  active = true; store.set('tk_active', '1');
  stopCmdPoll();
  setStatus(true, 'Konum aranıyor…', 'GPS sinyali bekleniyor.');
  await call('d_status', {token, active:1});
  watchId = navigator.geolocation.watchPosition(onFix, onErr, {enableHighAccuracy:true, maximumAge:5000, timeout:30000});
  sendTimer = setInterval(() => { if (lastFix && Date.now() - lastSent >= SEND_EVERY) { queue.push({...lastFix, ts:Math.floor(Date.now() / 1000)}); flush(); } }, SEND_EVERY);
  keepAwake();
}

async function stop() {
  active = false; store.del('tk_active');
  if (watchId !== null) navigator.geolocation.clearWatch(watchId);
  watchId = null; clearInterval(sendTimer);
  await flush();
  if (token) await call('d_status', {token, active:0});
  try { wake && wake.release(); } catch {}
  setStatus(false, 'Sefer bitti', 'Konum gönderilmiyor.');
  startCmdPoll();
}

function logout(msg) {
  stopCmdPoll();
  if (active) { active = false; if (watchId !== null) navigator.geolocation.clearWatch(watchId); clearInterval(sendTimer); }
  token = null; ['tk_token','tk_name','tk_plate','tk_active'].forEach(store.del);
  showReg(msg);
}

$('toggle').onclick = () => active ? stop() : start();
$('logoutBtn').onclick = async () => { if (active) await stop(); logout(); };

if (token) {
  showMain(store.get('tk_name') || '', store.get('tk_plate') || '');
  call('d_me', {token}).then(j => {
    if (!j.ok) return;
    showMain(j.name, j.plate);
    if (store.get('tk_active')) start();   // sayfa yenilendiyse sefere devam et
    else { if (j.cmd === 'start') $('cmdBanner').classList.remove('hidden'); startCmdPoll(); }
  });
} else showReg();
if ('serviceWorker' in navigator) navigator.serviceWorker.register('sw.js').catch(() => {});
}
</script>
</body>
</html>
