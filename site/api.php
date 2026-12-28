<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

$action = $_GET['a'] ?? '';
$in = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

/* ---------------- Şoför uçları (token ile) — Android uygulaması bunları kullanır, değişmedi ---------------- */

function driver_by_token(array $in): array {
    $t = (string)($in['token'] ?? $_GET['token'] ?? '');
    if (strlen($t) < 20) fail('Oturum bulunamadı, tekrar kayıt olun.', 401);
    $s = db()->prepare('SELECT * FROM drivers WHERE token = ?');
    $s->execute([$t]);
    $d = $s->fetch();
    if (!$d) fail('Bu telefonun kaydı iptal edilmiş. Yöneticinizden yeni kod isteyin.', 401);
    return $d;
}

if ($action === 'd_register' && $isPost) {
    $phone = norm_phone((string)($in['phone'] ?? ''));
    $code  = trim((string)($in['code'] ?? ''));
    if (strlen($phone) !== 10) fail('Telefon numarasını 05XX XXX XX XX şeklinde girin.');
    // 4 haneli kod tahmin edilmesin: numara başına 15 dakikada 5, cihaz başına saatte 20 hatalı deneme
    $kPhone = 'reg:' . $phone; $kIp = 'regip:' . client_ip();
    attempts_guard([[$kPhone, 5, 900], [$kIp, 20, 3600]]);
    $s = db()->prepare('SELECT * FROM drivers WHERE phone = ?');
    $s->execute([$phone]);
    $d = $s->fetch();
    if (!$d) { attempt_fail($kIp); usleep(500000); fail('Bu numara sistemde kayıtlı değil. Yöneticinize başvurun.'); }
    if (!hash_equals($d['code'], $code)) { attempt_fail($kPhone); attempt_fail($kIp); usleep(800000); fail('Kod hatalı.'); }
    attempts_clear($kPhone);
    $token = bin2hex(random_bytes(24));
    db()->prepare('UPDATE drivers SET token = ?, registered_at = ? WHERE id = ?')->execute([$token, time(), $d['id']]);
    audit((int)$d['company_id'], null, 'Şoför telefonunu kaydetti', $d['name'] . ($d['plate'] ? ' · ' . $d['plate'] : ''));
    json_out(['ok' => true, 'token' => $token, 'name' => $d['name'], 'plate' => $d['plate']]);
}

/** Uygulamaların güncel sürümü ve indirme adresi (giriş gerekmez) */
function app_versions(): array {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = preg_replace('/[^a-z0-9.:-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'takipcim.co'));
    $base = ($https ? 'https' : 'http') . '://' . $host . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
    $out = [];
    foreach (APP_VERSIONS as $k => $v) $out[$k] = ['code' => $v['code'], 'name' => $v['name'], 'url' => $base . $v['file']];
    return $out;
}

if ($action === 'app_version') {
    json_out(['ok' => true] + app_versions());
}

if ($action === 'd_me') {
    $d = driver_by_token($in);
    $out = ['ok' => true, 'name' => $d['name'], 'plate' => $d['plate'], 'active' => (int)$d['active']];
    // Merkezin bekleyen komutu (start/stop); eski uygulama bu alanı görmezden gelir
    try {
        $c = db()->prepare('SELECT cmd FROM driver_state WHERE driver_id = ?');
        $c->execute([$d['id']]);
        $out['cmd'] = (string)($c->fetchColumn() ?: '');
    } catch (Throwable $e) { $out['cmd'] = ''; }
    // Yeni uygulama için ek bilgiler (eski uygulama bunları görmezden gelir)
    try {
        $c = db()->prepare('SELECT name, speed_limit FROM companies WHERE id = ?');
        $c->execute([$d['company_id']]);
        $co = $c->fetch() ?: [];
        $out['company'] = (string)($co['name'] ?? '');
        $out['speed_limit'] = (int)($co['speed_limit'] ?? 0);
        $out['vehicle'] = null;
        if (!empty($d['vehicle_id'])) {
            $v = db()->prepare('SELECT plate, brand, model, year FROM vehicles WHERE id = ?');
            $v->execute([$d['vehicle_id']]);
            if ($row = $v->fetch()) $out['vehicle'] = ['plate' => $row['plate'], 'brand' => $row['brand'], 'model' => $row['model'], 'year' => $row['year'] !== null ? (int)$row['year'] : null];
        }
        $out['app'] = app_versions()['sofor'];
    } catch (Throwable $e) {}
    json_out($out);
}

/** Şoförün kendi özeti: bugün + son 7 gün */
if ($action === 'd_summary') {
    $d = driver_by_token($in);
    $did = (int)$d['id'];
    $today = date('Y-m-d');
    $t = day_compute($did, $today);
    $days = [['day' => $today, 'km' => round((float)$t['km'], 1), 'moving_s' => (int)$t['moving_s'], 'max_kmh' => (int)round((float)$t['max_kmh']),
              'stops' => (int)$t['stops'], 'first_ts' => $t['first_ts'], 'last_ts' => $t['last_ts']]];
    try {
        $from = date('Y-m-d', strtotime('-6 days'));
        // bitmemiş özetleri önce hesapla (sadece bu şoför)
        $s = db()->prepare('SELECT day FROM day_stats WHERE driver_id = ? AND dirty = 1 AND day >= ? AND day < ?');
        $s->execute([$did, $from, $today]);
        $up = db()->prepare('UPDATE day_stats SET vehicle_id = COALESCE(?, vehicle_id), km = ?, moving_s = ?, max_kmh = ?, first_ts = ?, last_ts = ?, stops = ?, stop_s = ?, dirty = 0 WHERE driver_id = ? AND day = ?');
        foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $day) {
            $c = day_compute($did, $day);
            $up->execute([$c['vehicle_id'], $c['km'], $c['moving_s'], $c['max_kmh'], $c['first_ts'], $c['last_ts'], $c['stops'], $c['stop_s'], $did, $day]);
        }
        $s = db()->prepare('SELECT day, km, moving_s, max_kmh, stops, first_ts, last_ts FROM day_stats WHERE driver_id = ? AND day >= ? AND day < ? ORDER BY day DESC');
        $s->execute([$did, $from, $today]);
        foreach ($s->fetchAll() as $r) $days[] = ['day' => $r['day'], 'km' => round((float)$r['km'], 1), 'moving_s' => (int)$r['moving_s'],
            'max_kmh' => (int)round((float)$r['max_kmh']), 'stops' => (int)$r['stops'], 'first_ts' => $r['first_ts'] !== null ? (int)$r['first_ts'] : null, 'last_ts' => $r['last_ts'] !== null ? (int)$r['last_ts'] : null];
    } catch (Throwable $e) {}
    $wk = 0.0; $ws = 0; foreach ($days as $x) { $wk += $x['km']; $ws += $x['moving_s']; }
    json_out(['ok' => true, 'today' => $days[0], 'days' => $days, 'week_km' => round($wk, 1), 'week_moving_s' => $ws]);
}

if ($action === 'd_status' && $isPost) {
    $d = driver_by_token($in);
    $active = !empty($in['active']) ? 1 : 0;
    db()->prepare('UPDATE drivers SET active = ? WHERE id = ?')->execute([$active, $d['id']]);
    // Sefer başlayınca/bitince: duraklama sayacı sıfırlanır (gece park, sabah uyarı vermesin)
    // ve şoför komutu uyguladığı için merkezin bekleyen komutu temizlenir
    try { db()->prepare("UPDATE driver_state SET stop_since = NULL, stop_done = 0, over_n = 0, cmd = '', cmd_ts = 0 WHERE driver_id = ?")->execute([$d['id']]); } catch (Throwable $e) {}
    json_out(['ok' => true, 'active' => $active]);
}

if ($action === 'd_ping' && $isPost) {
    $d = driver_by_token($in);
    // Merkez seferi bitirdiyse bu ping'te şoföre "dur" denir ve araç tekrar aktif edilmez
    $cmd = '';
    try {
        $cs = db()->prepare('SELECT cmd FROM driver_state WHERE driver_id = ?');
        $cs->execute([$d['id']]);
        $cmd = (string)($cs->fetchColumn() ?: '');
    } catch (Throwable $e) {}
    $stop = $cmd === 'stop';
    $points = isset($in['points']) && is_array($in['points']) ? array_slice($in['points'], -200) : [];
    if (!$points) fail('Konum yok.');
    $ins = db()->prepare('INSERT INTO positions(driver_id, lat, lng, acc, speed, ts, vehicle_id) VALUES(?,?,?,?,?,?,?)');
    $last = null; $seen = [];
    db()->beginTransaction();
    foreach ($points as $p) {
        $lat = (float)($p['lat'] ?? 0); $lng = (float)($p['lng'] ?? 0);
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ($lat == 0.0 && $lng == 0.0)) continue;
        $ts = (int)($p['ts'] ?? time());
        if ($ts > time() + 60 || $ts < time() - 86400) $ts = time();
        $acc = isset($p['acc']) ? (float)$p['acc'] : null;
        $spd = isset($p['speed']) && $p['speed'] !== null ? max(0.0, (float)$p['speed']) : null;
        $ins->execute([$d['id'], $lat, $lng, $acc, $spd, $ts, $d['vehicle_id'] ?? null]);
        $seen[] = [$lat, $lng, $acc, $spd !== null ? $spd * 3.6 : null, $ts];
        if (!$last || $ts >= $last['ts']) $last = compact('lat', 'lng', 'acc', 'spd', 'ts');
    }
    if ($seen) mark_days((int)$d['id'], (int)$d['company_id'], $d['vehicle_id'] !== null ? (int)$d['vehicle_id'] : null, array_column($seen, 4));
    if ($last) {
        // Merkez bitirdiyse konumu yine kaydet ama aktif = 0 kalsın (panelde "durdu" görünsün)
        db()->prepare('UPDATE drivers SET last_lat=?, last_lng=?, last_acc=?, last_speed=?, last_ts=?, active=? WHERE id=?')
            ->execute([$last['lat'], $last['lng'], $last['acc'], $last['spd'], $last['ts'], $stop ? 0 : 1, $d['id']]);
    }
    db()->commit();
    // Uyarılar: bir hata olsa bile şoförün konumu kaydedilmiş olur
    try {
        usort($seen, fn($a, $b) => $a[4] <=> $b[4]);
        db()->beginTransaction();
        process_points($d, $seen);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        error_log('takipcim uyarı: ' . $e->getMessage());
    }
    if (random_int(1, 200) === 1) {
        db()->prepare('DELETE FROM positions WHERE ts < ?')->execute([time() - KEEP_DAYS * 86400]);
    }
    // cmd='stop' ise uygulama seferi kapatır; 'start' ping sırasında anlamsız olduğu için geçilir
    json_out(['ok' => true, 'saved' => $last ? 1 : 0, 'cmd' => $stop ? 'stop' : '']);
}

/* ---------------- Merkez uçları (kullanıcı oturumu ile) ---------------- */

start_session();
if ($isPost && ($_SERVER['HTTP_X_TAKIPCIM'] ?? '') !== '1') fail('Geçersiz istek.', 403);
db();

function load_user(int $id): ?array {
    $s = db()->prepare('SELECT u.*, c.active AS c_active FROM users u JOIN companies c ON c.id = u.company_id WHERE u.id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

function company(int $id): ?array {
    $s = db()->prepare('SELECT * FROM companies WHERE id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

/** Oturumdaki kullanıcı (yoksa null). Eski tek şifreli oturumlar ilk yöneticiye bağlanır. */
function current_user(): ?array {
    if (empty($_SESSION['uid']) && !empty($_SESSION['admin'])) {
        $id = db()->query('SELECT id FROM users WHERE super = 1 ORDER BY id LIMIT 1')->fetchColumn();
        unset($_SESSION['admin']);
        if ($id) { $_SESSION['uid'] = (int)$id; }
    }
    if (empty($_SESSION['uid'])) return null;
    $u = load_user((int)$_SESSION['uid']);
    if (!$u || !(int)$u['active'] || (!(int)$u['c_active'] && !(int)$u['super'])) { $_SESSION = []; return null; }
    // Hangi firmanın ekranı açık: normalde kendi firması; sistem sahibi başka firmaya geçebilir
    $cid = (int)$u['super'] && !empty($_SESSION['cid']) ? (int)$_SESSION['cid'] : (int)$u['company_id'];
    if (!company($cid)) $cid = (int)$u['company_id'];
    $u['cid'] = $cid;
    return $u;
}

function perms(array $u): array {
    $p = PERMS[$u['role']] ?? ['view'];
    if ((int)$u['super']) $p = array_values(array_unique(array_merge(PERMS['admin'], ['companies'])));
    return $p;
}

function need(array $u, string $perm): void {
    if (!in_array($perm, perms($u), true)) fail('Bu işlem için yetkiniz yok.', 403);
}

function sign_in(array $u): void {
    session_regenerate_id(true);
    $_SESSION = ['uid' => (int)$u['id']];
    db()->prepare('UPDATE users SET last_login = ? WHERE id = ?')->execute([time(), $u['id']]);
}

function valid_username(string $n): string {
    $n = mb_strtolower(trim($n), 'UTF-8');
    if (!preg_match('/^[a-z0-9._-]{3,32}$/', $n)) fail('Kullanıcı adı 3-32 karakter olmalı; sadece İngilizce harf, rakam, nokta, tire kullanın.');
    return $n;
}

function valid_password(string $pw): string {
    if (mb_strlen($pw) < 8) fail('Şifre en az 8 karakter olmalı.');
    return $pw;
}

$hasUsers = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;

if ($action === 'me') {
    $u = current_user();
    if (!$u) json_out(['ok' => true, 'setup_needed' => !$hasUsers, 'logged_in' => false]);
    $c = company($u['cid']);
    json_out(['ok' => true, 'logged_in' => true,
        'user' => ['id' => (int)$u['id'], 'username' => $u['username'], 'name' => $u['full_name'] ?: $u['username'],
                   'role' => $u['role'], 'role_label' => (int)$u['super'] ? 'Sistem sahibi' : ROLES[$u['role']] ?? '', 'super' => (bool)(int)$u['super']],
        'company' => ['id' => (int)$c['id'], 'name' => $c['name'], 'logo' => $c['logo'], 'own' => (int)$c['id'] === (int)$u['company_id']],
        'perms' => perms($u), 'roles' => ROLES, 'license_classes' => LICENSE_CLASSES,
        'alert' => ['speed_limit' => (int)$c['speed_limit'], 'stop_minutes' => (int)$c['stop_minutes'], 'nosignal_minutes' => (int)$c['nosignal_minutes']],
        'event_types' => EVENT_TYPES]);
}

if ($action === 'setup' && $isPost) {
    if ($hasUsers) fail('Kurulum zaten yapılmış.');
    $username = valid_username((string)($in['username'] ?? ''));
    $pw = valid_password((string)($in['password'] ?? ''));
    db()->prepare("INSERT INTO users(company_id, username, full_name, pw_hash, role, super, created_at) VALUES(1, ?, 'Yönetici', ?, 'admin', 1, ?)")
        ->execute([$username, password_hash($pw, PASSWORD_DEFAULT), time()]);
    $u = load_user((int)db()->lastInsertId());
    sign_in($u);
    audit(1, $u, 'İlk kurulumu yaptı');
    json_out(['ok' => true]);
}

if ($action === 'login' && $isPost) {
    if (!$hasUsers) fail('Önce kurulum yapın.');
    // Aynı cihazdan 15 dakikada en fazla 5 hatalı şifre denemesi
    $kIp = 'login:' . client_ip();
    attempts_guard([[$kIp, 5, 900]]);
    $username = mb_strtolower(trim((string)($in['username'] ?? '')), 'UTF-8');
    $pw = (string)($in['password'] ?? '');
    if ($username === '') {
        // Kullanıcı adı boş bırakılırsa eskisi gibi sadece şifreyle ilk yöneticiye giriş
        $s = db()->query('SELECT id FROM users WHERE super = 1 ORDER BY id LIMIT 1');
    } else {
        $s = db()->prepare('SELECT id FROM users WHERE username = ?');
        $s->execute([$username]);
    }
    $id = $s->fetchColumn();
    $u = $id ? load_user((int)$id) : null;
    if (!$u || !password_verify($pw, $u['pw_hash'])) {
        attempt_fail($kIp);
        audit($u ? (int)$u['company_id'] : null, null, 'Hatalı giriş denemesi', 'Kullanıcı adı: ' . ($username ?: '(boş)'));
        sleep(1);
        $left = 5 - attempts_count($kIp, 900);
        fail($left > 0 ? "Kullanıcı adı veya şifre hatalı. {$left} deneme hakkınız kaldı." : 'Kullanıcı adı veya şifre hatalı. Çok fazla deneme yapıldı, 15 dakika sonra tekrar deneyin.', 401);
    }
    if (!(int)$u['active']) fail('Bu kullanıcı kapatılmış. Firmanızın yöneticisine başvurun.', 403);
    if (!(int)$u['c_active'] && !(int)$u['super']) fail('Firmanızın hesabı kapalı. Lütfen bizimle iletişime geçin.', 403);
    attempts_clear($kIp);
    if (password_needs_rehash($u['pw_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE users SET pw_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
    }
    sign_in($u);
    audit((int)$u['company_id'], $u, 'Giriş yaptı');
    json_out(['ok' => true]);
}

if ($action === 'logout' && $isPost) {
    $u = current_user();
    if ($u) audit($u['cid'], $u, 'Çıkış yaptı');
    $_SESSION = [];
    session_destroy();
    json_out(['ok' => true]);
}

$me = current_user();
if (!$me) fail('Giriş yapın.', 401);
$cid = $me['cid'];

/* ----- Kendi şifresini değiştirme (herkes) ----- */

if ($action === 'my_password' && $isPost) {
    if (!password_verify((string)($in['old'] ?? ''), $me['pw_hash'])) fail('Mevcut şifre hatalı.');
    $pw = valid_password((string)($in['new'] ?? ''));
    db()->prepare('UPDATE users SET pw_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $me['id']]);
    audit($cid, $me, 'Kendi şifresini değiştirdi');
    json_out(['ok' => true]);
}

/* ----- Şoförler, araçlar ve harita ----- */

function norm_plate(string $p): string {
    return trim(preg_replace('/\s+/', ' ', mb_strtoupper(trim($p), 'UTF-8')) ?? '');
}

function driver_row(array $d, bool $showCode, array $vehicles): array {
    $now = time();
    if (!$d['token']) $status = 'bekliyor';
    elseif (!(int)$d['active']) $status = 'durdu';
    elseif ($d['last_ts'] && $now - (int)$d['last_ts'] <= ONLINE_SECONDS) $status = 'canli';
    else $status = 'sinyal_yok';
    $v = $d['vehicle_id'] ? ($vehicles[(int)$d['vehicle_id']] ?? null) : null;
    return [
        'id' => (int)$d['id'], 'name' => $d['name'], 'phone' => $d['phone'], 'plate' => $d['plate'],
        'code' => $d['token'] || !$showCode ? null : $d['code'], 'registered' => (bool)$d['token'], 'status' => $status,
        'cmd' => (string)($d['cmd'] ?? ''),
        'lat' => $d['last_lat'] !== null ? (float)$d['last_lat'] : null,
        'lng' => $d['last_lng'] !== null ? (float)$d['last_lng'] : null,
        'acc' => $d['last_acc'] !== null ? (float)$d['last_acc'] : null,
        'speed_kmh' => $d['last_speed'] !== null ? round((float)$d['last_speed'] * 3.6) : null,
        'last_ts' => $d['last_ts'] !== null ? (int)$d['last_ts'] : null,
        'vehicle_id' => $v ? (int)$v['id'] : null,
        'vehicle' => $v ? trim($v['brand'] . ' ' . $v['model']) : '',
        'license_class' => $d['license_class'], 'license' => date_state($d['license_date']), 'notes' => $d['notes'],
    ];
}

function vehicle_row(array $v, array $driversByVehicle): array {
    $drv = $driversByVehicle[(int)$v['id']] ?? null;
    return [
        'id' => (int)$v['id'], 'plate' => $v['plate'], 'brand' => $v['brand'], 'model' => $v['model'],
        'year' => $v['year'] !== null ? (int)$v['year'] : null, 'notes' => $v['notes'], 'active' => (bool)(int)$v['active'],
        'inspection' => date_state($v['inspection_date']), 'insurance' => date_state($v['insurance_date']), 'casco' => date_state($v['casco_date']),
        'driver_id' => $drv ? (int)$drv['id'] : null, 'driver' => $drv['name'] ?? null,
    ];
}

function company_vehicles(int $cid): array {
    $s = db()->prepare('SELECT * FROM vehicles WHERE company_id = ? ORDER BY plate');
    $s->execute([$cid]);
    $out = [];
    foreach ($s->fetchAll() as $v) $out[(int)$v['id']] = $v;
    return $out;
}

/** Yaklaşan / geçmiş belge tarihleri */
function company_alerts(int $cid, array $vehicles): array {
    $out = [];
    $labels = ['inspection_date' => 'Muayene', 'insurance_date' => 'Trafik sigortası', 'casco_date' => 'Kasko'];
    foreach ($vehicles as $v) {
        if (!(int)$v['active']) continue;
        foreach ($labels as $col => $label) {
            $st = date_state($v[$col]);
            if ($st && $st['state'] !== 'ok') $out[] = ['type' => 'vehicle', 'id' => (int)$v['id'], 'who' => $v['plate'], 'what' => $label] + $st;
        }
    }
    $s = db()->prepare('SELECT id, name, license_date FROM drivers WHERE company_id = ? AND license_date IS NOT NULL');
    $s->execute([$cid]);
    foreach ($s->fetchAll() as $d) {
        $st = date_state($d['license_date']);
        if ($st && $st['state'] !== 'ok') $out[] = ['type' => 'driver', 'id' => (int)$d['id'], 'who' => $d['name'], 'what' => 'Ehliyet'] + $st;
    }
    usort($out, fn($a, $b) => $a['days'] <=> $b['days']);
    return $out;
}

function driver_of(int $cid, int $id): array {
    $s = db()->prepare('SELECT * FROM drivers WHERE id = ? AND company_id = ?');
    $s->execute([$id, $cid]);
    $d = $s->fetch();
    if (!$d) fail('Şoför bulunamadı.', 404);
    return $d;
}

function vehicle_of(int $cid, int $id): array {
    $s = db()->prepare('SELECT * FROM vehicles WHERE id = ? AND company_id = ?');
    $s->execute([$id, $cid]);
    $v = $s->fetch();
    if (!$v) fail('Araç bulunamadı.', 404);
    return $v;
}

/** Şoföre araç verir (ya da $vid null ise aracını alır). Araç başka şoförde ise ondan alınır. Geçmiş kaydı tutulur. */
function assign_vehicle(int $cid, array $d, ?int $vid, array $me): void {
    $cur = $d['vehicle_id'] !== null ? (int)$d['vehicle_id'] : null;
    if ($cur === $vid) return;
    $now = time();
    $close = db()->prepare('UPDATE assignments SET end_ts = ? WHERE driver_id = ? AND end_ts IS NULL');
    $close->execute([$now, $d['id']]);
    if ($vid === null) {
        db()->prepare("UPDATE drivers SET vehicle_id = NULL, plate = '' WHERE id = ?")->execute([$d['id']]);
        if ($cur) { $old = vehicle_of($cid, $cur); audit($cid, $me, 'Şoförden aracı aldı', "{$d['name']} · {$old['plate']}"); }
        return;
    }
    $v = vehicle_of($cid, $vid);
    $s = db()->prepare('SELECT id, name FROM drivers WHERE company_id = ? AND vehicle_id = ? AND id <> ?');
    $s->execute([$cid, $vid, $d['id']]);
    foreach ($s->fetchAll() as $o) {
        $close->execute([$now, $o['id']]);
        db()->prepare("UPDATE drivers SET vehicle_id = NULL, plate = '' WHERE id = ?")->execute([$o['id']]);
        audit($cid, $me, 'Şoförden aracı aldı', "{$o['name']} · {$v['plate']} (araç {$d['name']} adlı şoföre verildi)");
    }
    db()->prepare('UPDATE drivers SET vehicle_id = ?, plate = ? WHERE id = ?')->execute([$vid, $v['plate'], $d['id']]);
    db()->prepare('INSERT INTO assignments(company_id, driver_id, vehicle_id, start_ts, username) VALUES(?,?,?,?,?)')
        ->execute([$cid, $d['id'], $vid, $now, $me['username']]);
    audit($cid, $me, 'Şoföre araç verdi', "{$d['name']} · {$v['plate']}");
}

/** Merkez seferi başlatır (şoför onaylar) veya bitirir */
if ($action === 'c_driver_cmd' && $isPost) {
    need($me, 'drivers.edit');
    $d = driver_of($cid, (int)($in['id'] ?? 0));
    $cmd = (string)($in['cmd'] ?? '');
    if (!in_array($cmd, ['start', 'stop'], true)) fail('Geçersiz komut.');
    if (!$d['token']) fail('Şoför henüz telefonunu kaydetmedi.');
    $now = time();
    // Seferi bitirme merkezin tek başına yapabildiği iştir: paneli hemen güncelle.
    // Başlatmada araç aktif edilmez; şoför telefonunda onaylayınca başlar.
    if ($cmd === 'stop') db()->prepare('UPDATE drivers SET active = 0 WHERE id = ?')->execute([$d['id']]);
    db()->prepare("INSERT INTO driver_state(driver_id, cmd, cmd_ts) VALUES(?, ?, ?)
        ON CONFLICT(driver_id) DO UPDATE SET cmd = excluded.cmd, cmd_ts = excluded.cmd_ts")
        ->execute([$d['id'], $cmd, $now]);
    audit($cid, $me, $cmd === 'start' ? 'Merkezden sefer başlatma isteği gönderdi' : 'Merkezden seferi bitirdi',
        $d['name'] . ($d['plate'] ? ' · ' . $d['plate'] : ''));
    json_out(['ok' => true, 'cmd' => $cmd]);
}

if ($action === 'drivers') {
    $vehicles = company_vehicles($cid);
    $s = db()->prepare("SELECT d.*, COALESCE(st.cmd, '') AS cmd FROM drivers d LEFT JOIN driver_state st ON st.driver_id = d.id WHERE d.company_id = ? ORDER BY d.name COLLATE NOCASE");
    $s->execute([$cid]);
    $show = in_array('drivers.edit', perms($me), true);
    $rows = $s->fetchAll();
    json_out(['ok' => true, 'now' => time(), 'drivers' => array_map(fn($d) => driver_row($d, $show, $vehicles), $rows),
        'alerts' => company_alerts($cid, $vehicles), 'warn_days' => WARN_DAYS, 'ev' => events_poll($me, $cid, (int)($_GET['ev_after'] ?? -1))]);
}

/** Şoför formundan gelen alanlar */
function driver_input(array $in, int $cid): array {
    $name = trim((string)($in['name'] ?? ''));
    $phone = norm_phone((string)($in['phone'] ?? ''));
    if ($name === '') fail('Şoförün adını yazın.');
    if (strlen($phone) !== 10) fail('Telefon 10 haneli olmalı (5XX XXX XX XX).');
    $class = mb_strtoupper(trim((string)($in['license_class'] ?? '')), 'UTF-8');
    if ($class !== '' && !in_array($class, LICENSE_CLASSES, true)) fail('Ehliyet sınıfı geçersiz.');
    $vid = (int)($in['vehicle_id'] ?? 0) ?: null;
    if ($vid) vehicle_of($cid, $vid);
    return ['name' => $name, 'phone' => $phone, 'license_class' => $class,
        'license_date' => valid_date($in['license_date'] ?? null, 'Ehliyet bitiş'),
        'notes' => mb_substr(trim((string)($in['notes'] ?? '')), 0, 1000), 'vehicle_id' => $vid];
}

if ($action === 'driver_add' && $isPost) {
    need($me, 'drivers.edit');
    $f = driver_input($in, $cid);
    try {
        db()->prepare('INSERT INTO drivers(name, phone, plate, code, created_at, company_id, license_class, license_date, notes) VALUES(?,?,?,?,?,?,?,?,?)')
            ->execute([$f['name'], $f['phone'], '', new_code(), time(), $cid, $f['license_class'], $f['license_date'], $f['notes']]);
    } catch (PDOException $e) {
        fail('Bu telefon numarası zaten kayıtlı.');
    }
    $id = (int)db()->lastInsertId();
    audit($cid, $me, 'Şoför ekledi', $f['name'] . ' · 0' . $f['phone']);
    if ($f['vehicle_id']) assign_vehicle($cid, driver_of($cid, $id), $f['vehicle_id'], $me);
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'driver_update' && $isPost) {
    need($me, 'drivers.edit');
    $d = driver_of($cid, (int)($in['id'] ?? 0));
    $f = driver_input($in + ['phone' => '0' . $d['phone']], $cid);
    try {
        db()->prepare('UPDATE drivers SET name = ?, phone = ?, license_class = ?, license_date = ?, notes = ? WHERE id = ?')
            ->execute([$f['name'], $f['phone'], $f['license_class'], $f['license_date'], $f['notes'], $d['id']]);
    } catch (PDOException $e) {
        fail('Bu telefon numarası başka bir şoförde kayıtlı.');
    }
    $ch = [];
    if ($f['name'] !== $d['name']) $ch[] = "ad: {$d['name']} → {$f['name']}";
    if ($f['phone'] !== $d['phone']) $ch[] = "telefon: 0{$d['phone']} → 0{$f['phone']}";
    if ($f['license_class'] !== $d['license_class']) $ch[] = 'ehliyet sınıfı: ' . ($d['license_class'] ?: '-') . ' → ' . ($f['license_class'] ?: '-');
    if ($f['license_date'] !== $d['license_date']) $ch[] = 'ehliyet bitiş: ' . ($d['license_date'] ?: '-') . ' → ' . ($f['license_date'] ?: '-');
    if ($f['notes'] !== $d['notes']) $ch[] = 'notlar';
    if ($ch) audit($cid, $me, 'Şoför bilgisini değiştirdi', $d['name'] . ' · ' . implode(', ', $ch));
    if (array_key_exists('vehicle_id', $in)) assign_vehicle($cid, $d, $f['vehicle_id'], $me);
    json_out(['ok' => true]);
}

if ($action === 'driver_reset' && $isPost) {
    need($me, 'drivers.edit');
    $d = driver_of($cid, (int)($in['id'] ?? 0));
    db()->prepare('UPDATE drivers SET code = ?, token = NULL, registered_at = NULL, active = 0 WHERE id = ?')
        ->execute([new_code(), $d['id']]);
    audit($cid, $me, 'Şoföre yeni kayıt kodu verdi', $d['name']);
    json_out(['ok' => true]);
}

if ($action === 'driver_delete' && $isPost) {
    need($me, 'drivers.delete');
    $d = driver_of($cid, (int)($in['id'] ?? 0));
    db()->prepare('UPDATE assignments SET end_ts = ? WHERE driver_id = ? AND end_ts IS NULL')->execute([time(), $d['id']]);
    db()->prepare('DELETE FROM drivers WHERE id = ?')->execute([$d['id']]);
    db()->prepare('DELETE FROM driver_state WHERE driver_id = ?')->execute([$d['id']]);
    visit_close((int)$d['id'], null, time());
    audit($cid, $me, 'Şoför sildi', $d['name'] . ($d['plate'] ? ' · ' . $d['plate'] : '') . ' · 0' . $d['phone']);
    json_out(['ok' => true]);
}

if ($action === 'track') {
    $d = driver_of($cid, (int)($_GET['id'] ?? 0));
    $since = (int)($_GET['since'] ?? strtotime('today'));
    $s = db()->prepare('SELECT lat, lng, speed, ts FROM positions WHERE driver_id = ? AND ts >= ? ORDER BY ts LIMIT 20000');
    $s->execute([$d['id'], $since]);
    $pts = array_map(fn($p) => [(float)$p['lat'], (float)$p['lng'], (int)$p['ts']], $s->fetchAll());
    json_out(['ok' => true, 'points' => $pts]);
}

/** Atama geçmişi: şoför ya da araç için son 30 kayıt */
if ($action === 'history') {
    $col = ($_GET['type'] ?? '') === 'vehicle' ? 'vehicle_id' : 'driver_id';
    $id = (int)($_GET['id'] ?? 0);
    $col === 'vehicle_id' ? vehicle_of($cid, $id) : driver_of($cid, $id);
    $s = db()->prepare("SELECT a.start_ts, a.end_ts, a.username, d.name AS driver, v.plate
        FROM assignments a LEFT JOIN drivers d ON d.id = a.driver_id LEFT JOIN vehicles v ON v.id = a.vehicle_id
        WHERE a.company_id = ? AND a.$col = ? ORDER BY a.start_ts DESC, a.id DESC LIMIT 30");
    $s->execute([$cid, $id]);
    json_out(['ok' => true, 'rows' => array_map(fn($r) => ['start' => (int)$r['start_ts'], 'end' => $r['end_ts'] ? (int)$r['end_ts'] : null,
        'driver' => $r['driver'] ?? '(silinmiş şoför)', 'plate' => $r['plate'] ?? '(silinmiş araç)'], $s->fetchAll())]);
}

if ($action === 'vehicles') {
    $vehicles = company_vehicles($cid);
    $s = db()->prepare('SELECT id, name, vehicle_id FROM drivers WHERE company_id = ? AND vehicle_id IS NOT NULL');
    $s->execute([$cid]);
    $byV = [];
    foreach ($s->fetchAll() as $d) $byV[(int)$d['vehicle_id']] = $d;
    json_out(['ok' => true, 'vehicles' => array_values(array_map(fn($v) => vehicle_row($v, $byV), $vehicles)), 'warn_days' => WARN_DAYS]);
}

function vehicle_input(array $in): array {
    $plate = norm_plate((string)($in['plate'] ?? ''));
    if ($plate === '' || mb_strlen($plate) > 20) fail('Plakayı yazın (ör. 01 ABC 123).');
    $year = trim((string)($in['year'] ?? ''));
    if ($year !== '' && (!ctype_digit($year) || (int)$year < 1950 || (int)$year > (int)date('Y') + 1)) fail('Model yılı geçersiz.');
    return ['plate' => $plate, 'brand' => mb_substr(trim((string)($in['brand'] ?? '')), 0, 60), 'model' => mb_substr(trim((string)($in['model'] ?? '')), 0, 60),
        'year' => $year === '' ? null : (int)$year,
        'inspection_date' => valid_date($in['inspection_date'] ?? null, 'Muayene'),
        'insurance_date' => valid_date($in['insurance_date'] ?? null, 'Sigorta'),
        'casco_date' => valid_date($in['casco_date'] ?? null, 'Kasko'),
        'notes' => mb_substr(trim((string)($in['notes'] ?? '')), 0, 1000),
        'active' => isset($in['active']) ? ((bool)$in['active'] ? 1 : 0) : 1];
}

if ($action === 'vehicle_add' && $isPost) {
    need($me, 'drivers.edit');
    $f = vehicle_input($in);
    try {
        db()->prepare('INSERT INTO vehicles(company_id, plate, brand, model, year, inspection_date, insurance_date, casco_date, notes, active, created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$cid, $f['plate'], $f['brand'], $f['model'], $f['year'], $f['inspection_date'], $f['insurance_date'], $f['casco_date'], $f['notes'], $f['active'], time()]);
    } catch (PDOException $e) {
        fail('Bu plaka zaten kayıtlı.');
    }
    $id = (int)db()->lastInsertId();
    audit($cid, $me, 'Araç ekledi', trim("{$f['plate']} · {$f['brand']} {$f['model']}", ' ·'));
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'vehicle_update' && $isPost) {
    need($me, 'drivers.edit');
    $v = vehicle_of($cid, (int)($in['id'] ?? 0));
    $f = vehicle_input($in);
    try {
        db()->prepare('UPDATE vehicles SET plate = ?, brand = ?, model = ?, year = ?, inspection_date = ?, insurance_date = ?, casco_date = ?, notes = ?, active = ? WHERE id = ?')
            ->execute([$f['plate'], $f['brand'], $f['model'], $f['year'], $f['inspection_date'], $f['insurance_date'], $f['casco_date'], $f['notes'], $f['active'], $v['id']]);
    } catch (PDOException $e) {
        fail('Bu plaka başka bir araçta kayıtlı.');
    }
    if ($f['plate'] !== $v['plate']) db()->prepare('UPDATE drivers SET plate = ? WHERE vehicle_id = ?')->execute([$f['plate'], $v['id']]);
    $names = ['plate' => 'plaka', 'brand' => 'marka', 'model' => 'model', 'year' => 'yıl', 'inspection_date' => 'muayene', 'insurance_date' => 'sigorta', 'casco_date' => 'kasko'];
    $ch = [];
    foreach ($names as $k => $label) if ((string)$f[$k] !== (string)$v[$k]) $ch[] = "$label: " . ($v[$k] ?: '-') . ' → ' . ($f[$k] ?: '-');
    if ($f['notes'] !== $v['notes']) $ch[] = 'notlar';
    if ($f['active'] !== (int)$v['active']) $ch[] = $f['active'] ? 'kullanıma alındı' : 'kullanım dışı bırakıldı';
    if ($ch) audit($cid, $me, 'Araç bilgisini değiştirdi', $v['plate'] . ' · ' . implode(', ', $ch));
    json_out(['ok' => true]);
}

/** Araç kartından şoför seçme: araca şoför ver ya da araçtaki şoförü çıkar */
if ($action === 'assign' && $isPost) {
    need($me, 'drivers.edit');
    $v = vehicle_of($cid, (int)($in['vehicle_id'] ?? 0));
    $did = (int)($in['driver_id'] ?? 0);
    if ($did) {
        assign_vehicle($cid, driver_of($cid, $did), (int)$v['id'], $me);
    } else {
        $s = db()->prepare('SELECT * FROM drivers WHERE company_id = ? AND vehicle_id = ?');
        $s->execute([$cid, $v['id']]);
        foreach ($s->fetchAll() as $d) assign_vehicle($cid, $d, null, $me);
    }
    json_out(['ok' => true]);
}

if ($action === 'vehicle_delete' && $isPost) {
    need($me, 'drivers.delete');
    $v = vehicle_of($cid, (int)($in['id'] ?? 0));
    db()->prepare('UPDATE assignments SET end_ts = ? WHERE vehicle_id = ? AND end_ts IS NULL')->execute([time(), $v['id']]);
    db()->prepare("UPDATE drivers SET vehicle_id = NULL, plate = '' WHERE vehicle_id = ?")->execute([$v['id']]);
    db()->prepare('DELETE FROM vehicles WHERE id = ?')->execute([$v['id']]);
    audit($cid, $me, 'Araç sildi', trim("{$v['plate']} · {$v['brand']} {$v['model']}", ' ·'));
    json_out(['ok' => true]);
}

/* ----- Kullanıcılar (Yönetici) ----- */

function user_of(int $cid, int $id): array {
    $s = db()->prepare('SELECT * FROM users WHERE id = ? AND company_id = ?');
    $s->execute([$id, $cid]);
    $u = $s->fetch();
    if (!$u) fail('Kullanıcı bulunamadı.', 404);
    return $u;
}

function active_admins(int $cid): int {
    $s = db()->prepare("SELECT COUNT(*) FROM users WHERE company_id = ? AND role = 'admin' AND active = 1");
    $s->execute([$cid]);
    return (int)$s->fetchColumn();
}

if ($action === 'users') {
    need($me, 'users');
    $s = db()->prepare('SELECT id, username, full_name, role, super, active, created_at, last_login FROM users WHERE company_id = ? ORDER BY active DESC, full_name COLLATE NOCASE');
    $s->execute([$cid]);
    $rows = array_map(fn($r) => ['id' => (int)$r['id'], 'username' => $r['username'], 'name' => $r['full_name'], 'role' => $r['role'],
        'super' => (bool)(int)$r['super'], 'active' => (bool)(int)$r['active'], 'last_login' => $r['last_login'] ? (int)$r['last_login'] : null,
        'me' => (int)$r['id'] === (int)$me['id']], $s->fetchAll());
    json_out(['ok' => true, 'users' => $rows]);
}

if ($action === 'user_add' && $isPost) {
    need($me, 'users');
    $username = valid_username((string)($in['username'] ?? ''));
    $name = trim((string)($in['name'] ?? ''));
    $role = (string)($in['role'] ?? '');
    if ($name === '') fail('Ad soyad yazın.');
    if (!isset(ROLES[$role])) fail('Yetki seviyesi seçin.');
    $pw = valid_password((string)($in['password'] ?? ''));
    try {
        db()->prepare('INSERT INTO users(company_id, username, full_name, pw_hash, role, created_at) VALUES(?,?,?,?,?,?)')
            ->execute([$cid, $username, $name, password_hash($pw, PASSWORD_DEFAULT), $role, time()]);
    } catch (PDOException $e) {
        fail('Bu kullanıcı adı alınmış, başka bir tane deneyin.');
    }
    audit($cid, $me, 'Kullanıcı ekledi', "$name ($username) · " . ROLES[$role]);
    json_out(['ok' => true]);
}

if ($action === 'user_update' && $isPost) {
    need($me, 'users');
    $u = user_of($cid, (int)($in['id'] ?? 0));
    if ((int)$u['super'] && !(int)$me['super']) fail('Sistem sahibinin hesabı değiştirilemez.', 403);
    $name = trim((string)($in['name'] ?? $u['full_name']));
    $role = (string)($in['role'] ?? $u['role']);
    $active = isset($in['active']) ? ((bool)$in['active'] ? 1 : 0) : (int)$u['active'];
    if ($name === '') fail('Ad soyad boş olamaz.');
    if (!isset(ROLES[$role])) fail('Geçersiz yetki seviyesi.');
    if ((int)$u['id'] === (int)$me['id'] && ($role !== $u['role'] || !$active)) fail('Kendi yetkinizi değiştiremez veya kendinizi kapatamazsınız.');
    $wasAdmin = $u['role'] === 'admin' && (int)$u['active'];
    if ($wasAdmin && ($role !== 'admin' || !$active) && active_admins($cid) <= 1) fail('Firmada en az bir açık Yönetici kalmalı.');
    db()->prepare('UPDATE users SET full_name = ?, role = ?, active = ? WHERE id = ?')->execute([$name, $role, $active, $u['id']]);
    $ch = [];
    if ($name !== $u['full_name']) $ch[] = "ad: {$u['full_name']} → $name";
    if ($role !== $u['role']) $ch[] = 'yetki: ' . (ROLES[$u['role']] ?? $u['role']) . ' → ' . ROLES[$role];
    if ($active !== (int)$u['active']) $ch[] = $active ? 'hesap açıldı' : 'hesap kapatıldı';
    if ($ch) audit($cid, $me, 'Kullanıcıyı değiştirdi', $u['username'] . ' · ' . implode(', ', $ch));
    json_out(['ok' => true]);
}

if ($action === 'user_password' && $isPost) {
    need($me, 'users');
    $u = user_of($cid, (int)($in['id'] ?? 0));
    if ((int)$u['super'] && (int)$u['id'] !== (int)$me['id']) fail('Sistem sahibinin şifresi buradan değiştirilemez.', 403);
    $pw = valid_password((string)($in['password'] ?? ''));
    db()->prepare('UPDATE users SET pw_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
    audit($cid, $me, 'Kullanıcının şifresini yeniledi', $u['username']);
    json_out(['ok' => true]);
}

if ($action === 'user_delete' && $isPost) {
    need($me, 'users');
    $u = user_of($cid, (int)($in['id'] ?? 0));
    if ((int)$u['id'] === (int)$me['id']) fail('Kendinizi silemezsiniz.');
    if ((int)$u['super']) fail('Sistem sahibi silinemez.', 403);
    if ($u['role'] === 'admin' && (int)$u['active'] && active_admins($cid) <= 1) fail('Firmada en az bir açık Yönetici kalmalı.');
    db()->prepare('DELETE FROM users WHERE id = ?')->execute([$u['id']]);
    audit($cid, $me, 'Kullanıcı sildi', "{$u['full_name']} ({$u['username']})");
    json_out(['ok' => true]);
}

/* ----- İşlem kaydı (Yönetici) ----- */

if ($action === 'audit') {
    need($me, 'audit');
    $before = (int)($_GET['before'] ?? 0) ?: PHP_INT_MAX;
    $q = trim((string)($_GET['q'] ?? ''));
    $sql = 'SELECT id, username, action, detail, ip, ts FROM audit WHERE company_id = ? AND id < ?';
    $args = [$cid, $before];
    if ($q !== '') { $sql .= ' AND (username LIKE ? OR action LIKE ? OR detail LIKE ?)'; $like = '%' . $q . '%'; array_push($args, $like, $like, $like); }
    $s = db()->prepare($sql . ' ORDER BY id DESC LIMIT 100');
    $s->execute($args);
    $rows = $s->fetchAll();
    $names = [];
    foreach (db()->query('SELECT username, full_name FROM users')->fetchAll() as $r) $names[mb_strtolower($r['username'])] = $r['full_name'];
    $rows = array_map(fn($r) => ['id' => (int)$r['id'], 'ts' => (int)$r['ts'], 'user' => $r['username'],
        'name' => $r['username'] ? ($names[mb_strtolower($r['username'])] ?? $r['username']) : null,
        'action' => $r['action'], 'detail' => $r['detail'], 'ip' => $r['ip']], $rows);
    json_out(['ok' => true, 'rows' => $rows, 'more' => count($rows) === 100]);
}


/* ----- Uyarılar ----- */

function event_rows(array $rows): array {
    return array_map(fn($r) => [
        'id' => (int)$r['id'], 'ts' => (int)$r['ts'], 'type' => $r['type'],
        'driver_id' => $r['driver_id'] !== null ? (int)$r['driver_id'] : null,
        'driver' => $r['driver'] ?? ($r['driver_id'] ? '(silinmiş şoför)' : ''),
        'plate' => $r['vplate'] ?? '',
        'zone_id' => $r['zone_id'] !== null ? (int)$r['zone_id'] : null, 'zone' => str_starts_with($r['type'], 'zone') ? ($r['zone'] ?? $r['info']) : null,
        'value' => $r['value'] !== null ? (float)$r['value'] : null, 'info' => $r['info'],
        'lat' => $r['lat'] !== null ? (float)$r['lat'] : null, 'lng' => $r['lng'] !== null ? (float)$r['lng'] : null,
    ], $rows);
}

/** Yeni uyarılar ve okunmamış sayısı. $after < 0 ise (ilk açılış) sadece son numara döner. */
function events_poll(array $me, int $cid, int $after): array {
    check_nosignal($cid);
    $last = (int)db()->query('SELECT COALESCE(MAX(id), 0) FROM events WHERE company_id = ' . $cid)->fetchColumn();
    $seen = (int)$me['events_seen'];
    $s = db()->prepare('SELECT COUNT(*) FROM events WHERE company_id = ? AND id > ?');
    $s->execute([$cid, $seen]);
    $new = [];
    if ($after >= 0 && $last > $after) {
        $q = db()->prepare(EVENT_SELECT . ' WHERE e.company_id = ? AND e.id > ? ORDER BY e.id DESC LIMIT 20');
        $q->execute([$cid, $after]);
        $new = event_rows($q->fetchAll());
    }
    return ['last' => $last, 'unread' => (int)$s->fetchColumn(), 'new' => $new];
}

if ($action === 'events_poll') {
    json_out(['ok' => true, 'ev' => events_poll($me, $cid, (int)($_GET['after'] ?? -1))]);
}

if ($action === 'events') {
    check_nosignal($cid);
    $w = ['e.company_id = ?']; $p = [$cid];
    if (!empty($_GET['before'])) { $w[] = 'e.id < ?'; $p[] = (int)$_GET['before']; }
    if (!empty($_GET['type']) && isset(EVENT_TYPES[$_GET['type']])) { $w[] = 'e.type = ?'; $p[] = $_GET['type']; }
    if (($_GET['type'] ?? '') === 'zone') { $w[] = "e.type IN ('zone_in','zone_out')"; }
    if (!empty($_GET['driver'])) { $w[] = 'e.driver_id = ?'; $p[] = (int)$_GET['driver']; }
    if (!empty($_GET['day']) && ($t = strtotime((string)$_GET['day'] . ' 00:00:00'))) { $w[] = 'e.ts >= ? AND e.ts < ?'; $p[] = $t; $p[] = strtotime('+1 day', $t); }
    $s = db()->prepare(EVENT_SELECT . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY e.id DESC LIMIT 100');
    $s->execute($p);
    $rows = event_rows($s->fetchAll());
    json_out(['ok' => true, 'rows' => $rows, 'more' => count($rows) === 100, 'seen' => (int)$me['events_seen']]);
}

if ($action === 'events_seen' && $isPost) {
    $id = (int)($in['id'] ?? 0);
    db()->prepare('UPDATE users SET events_seen = MAX(events_seen, ?) WHERE id = ?')->execute([$id, $me['id']]);
    json_out(['ok' => true]);
}

if ($action === 'alert_settings' && $isPost) {
    need($me, 'company');
    $lim = function ($v, int $min, int $max, string $label): int {
        $v = (int)$v;
        if ($v !== 0 && ($v < $min || $v > $max)) fail("$label $min ile $max arasında olmalı (kapatmak için 0).");
        return $v;
    };
    $sp = $lim($in['speed_limit'] ?? 0, 20, 250, 'Hız sınırı');
    $stp = $lim($in['stop_minutes'] ?? 0, 5, 720, 'Duraklama süresi');
    $ns = $lim($in['nosignal_minutes'] ?? 0, 5, 720, 'Sinyal kesilme süresi');
    $c = company($cid);
    db()->prepare('UPDATE companies SET speed_limit = ?, stop_minutes = ?, nosignal_minutes = ? WHERE id = ?')->execute([$sp, $stp, $ns, $cid]);
    $f = fn($v, $u) => $v ? "$v $u" : 'kapalı';
    audit($cid, $me, 'Uyarı ayarlarını değiştirdi', 'hız sınırı: ' . $f($sp, 'km/sa') . ', uzun duraklama: ' . $f($stp, 'dk') . ', sinyal kesilmesi: ' . $f($ns, 'dk'));
    json_out(['ok' => true]);
}

/* ----- Günlük detay: yol, hareket süresi, duraklar, güzergâh ----- */


if ($action === 'detail') {
    $d = driver_of($cid, (int)($_GET['id'] ?? 0));
    $day = (string)($_GET['day'] ?? date('Y-m-d'));
    $from = DateTime::createFromFormat('!Y-m-d', $day);
    if (!$from || $from->format('Y-m-d') !== $day) fail('Tarih geçersiz.');
    $t0 = $from->getTimestamp(); $t1 = strtotime('+1 day', $t0);
    $s = db()->prepare('SELECT lat, lng, acc, speed, ts FROM positions WHERE driver_id = ? AND ts >= ? AND ts < ? ORDER BY ts LIMIT 30000');
    $s->execute([$d['id'], $t0, $t1]);
    $sum = day_summary($s->fetchAll());
    $e = db()->prepare(EVENT_SELECT . ' WHERE e.company_id = ? AND e.driver_id = ? AND e.ts >= ? AND e.ts < ? ORDER BY e.ts LIMIT 500');
    $e->execute([$cid, $d['id'], $t0, $t1]);
    $sum['events'] = event_rows($e->fetchAll());
    $sum['day'] = $day; $sum['keep_days'] = KEEP_DAYS;
    json_out(['ok' => true] + $sum);
}

/* ----- Raporlar ----- */

function report_range(): array {
    $chk = function (string $v, string $label): int {
        $d = DateTime::createFromFormat('!Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v) fail("$label geçersiz.");
        return $d->getTimestamp();
    };
    $from = (string)($_GET['from'] ?? ''); $to = (string)($_GET['to'] ?? '');
    $t0 = $chk($from, 'Başlangıç tarihi'); $t1 = $chk($to, 'Bitiş tarihi');
    if ($t1 < $t0) fail('Bitiş tarihi başlangıçtan önce olamaz.');
    if ($t1 - $t0 > 367 * 86400) fail('En fazla 1 yıllık rapor alınabilir.');
    return [$from, $to, $t0, strtotime('+1 day', $t1)];
}

function report_names(int $cid): array {
    $d = []; $v = [];
    $s = db()->prepare('SELECT id, name, phone FROM drivers WHERE company_id = ?'); $s->execute([$cid]);
    foreach ($s->fetchAll() as $r) $d[(int)$r['id']] = ['name' => $r['name'], 'phone' => $r['phone']];
    $s = db()->prepare('SELECT id, plate, brand, model FROM vehicles WHERE company_id = ?'); $s->execute([$cid]);
    foreach ($s->fetchAll() as $r) $v[(int)$r['id']] = ['plate' => $r['plate'], 'model' => trim($r['brand'] . ' ' . $r['model'])];
    return ['drivers' => (object)$d, 'vehicles' => (object)$v];
}

if ($action === 'report') {
    [$from, $to, $t0, $t1] = report_range();
    $drv = (int)($_GET['driver'] ?? 0); $veh = (int)($_GET['vehicle'] ?? 0);
    summarize_days($cid, 2000);
    $today = date('Y-m-d');
    $rows = [];
    $blank = fn(int $did, string $day, ?int $vid) => ['day' => $day, 'driver_id' => $did, 'vehicle_id' => $vid, 'km' => 0.0, 'moving_s' => 0, 'max_kmh' => 0,
        'first_ts' => null, 'last_ts' => null, 'stops' => 0, 'stop_s' => 0, 'speed_n' => 0, 'stop_n' => 0, 'nosig_n' => 0];
    $sql = 'SELECT * FROM day_stats WHERE company_id = ? AND day >= ? AND day <= ? AND day < ?'; $args = [$cid, $from, $to, $today];
    if ($drv) { $sql .= ' AND driver_id = ?'; $args[] = $drv; }
    if ($veh) { $sql .= ' AND vehicle_id = ?'; $args[] = $veh; }
    $s = db()->prepare($sql); $s->execute($args);
    foreach ($s->fetchAll() as $r) {
        $row = $blank((int)$r['driver_id'], $r['day'], $r['vehicle_id'] !== null ? (int)$r['vehicle_id'] : null);
        foreach (['km' => 'floatval', 'moving_s' => 'intval', 'max_kmh' => 'intval', 'stops' => 'intval', 'stop_s' => 'intval'] as $k => $f) $row[$k] = $f($r[$k]);
        $row['first_ts'] = $r['first_ts'] !== null ? (int)$r['first_ts'] : null; $row['last_ts'] = $r['last_ts'] !== null ? (int)$r['last_ts'] : null;
        $rows[$r['driver_id'] . '|' . $r['day']] = $row;
    }
    // Bugün: canlı hesaplanır
    if ($from <= $today && $to >= $today) {
        $s = db()->prepare('SELECT id, vehicle_id FROM drivers WHERE company_id = ? AND last_ts >= ?' . ($drv ? ' AND id = ' . $drv : ''));
        $s->execute([$cid, strtotime('today')]);
        foreach ($s->fetchAll(PDO::FETCH_KEY_PAIR) as $did => $cur) {
            $c = day_compute((int)$did, $today);
            $c['vehicle_id'] ??= $cur !== null ? (int)$cur : null;
            if (!$c['n'] || ($veh && $c['vehicle_id'] !== $veh)) continue;
            $row = $blank((int)$did, $today, $c['vehicle_id']);
            foreach (['km', 'moving_s', 'max_kmh', 'first_ts', 'last_ts', 'stops', 'stop_s'] as $k) $row[$k] = $c[$k];
            $rows[$did . '|' . $today] = $row;
        }
    }
    // Uyarı sayıları
    $sql = "SELECT driver_id, vehicle_id, type, ts FROM events WHERE company_id = ? AND ts >= ? AND ts < ? AND driver_id IS NOT NULL AND type IN ('speed','stop','nosignal')"; $args = [$cid, $t0, $t1];
    if ($drv) { $sql .= ' AND driver_id = ?'; $args[] = $drv; }
    if ($veh) { $sql .= ' AND vehicle_id = ?'; $args[] = $veh; }
    $s = db()->prepare($sql); $s->execute($args);
    $col = ['speed' => 'speed_n', 'stop' => 'stop_n', 'nosignal' => 'nosig_n'];
    foreach ($s->fetchAll() as $e) {
        $k = $e['driver_id'] . '|' . date('Y-m-d', (int)$e['ts']);
        if (!isset($rows[$k])) $rows[$k] = $blank((int)$e['driver_id'], date('Y-m-d', (int)$e['ts']), $e['vehicle_id'] !== null ? (int)$e['vehicle_id'] : null);
        $rows[$k][$col[$e['type']]]++;
    }
    $rows = array_values($rows);
    usort($rows, fn($a, $b) => [$a['day'], $a['driver_id']] <=> [$b['day'], $b['driver_id']]);
    $since = db()->prepare('SELECT MIN(day) FROM day_stats WHERE company_id = ?'); $since->execute([$cid]);
    json_out(['ok' => true, 'from' => $from, 'to' => $to, 'rows' => $rows, 'since' => $since->fetchColumn() ?: $today, 'keep_days' => KEEP_DAYS] + report_names($cid));
}

if ($action === 'report_zones') {
    [$from, $to, $t0, $t1] = report_range();
    $sql = 'SELECT v.*, z.name AS zname FROM zone_visits v LEFT JOIN zones z ON z.id = v.zone_id
        WHERE v.company_id = ? AND v.in_ts < ? AND (v.out_ts IS NULL OR v.out_ts >= ?)'; $args = [$cid, $t1, $t0];
    foreach (['zone' => 'v.zone_id', 'driver' => 'v.driver_id', 'vehicle' => 'v.vehicle_id'] as $k => $c) {
        if (!empty($_GET[$k])) { $sql .= " AND $c = ?"; $args[] = (int)$_GET[$k]; }
    }
    $s = db()->prepare($sql . ' ORDER BY v.in_ts LIMIT 5000'); $s->execute($args);
    $rows = array_map(fn($r) => ['id' => (int)$r['id'], 'zone_id' => (int)$r['zone_id'], 'zone' => $r['zname'] ?? $r['zone_name'], 'deleted' => $r['zname'] === null,
        'driver_id' => (int)$r['driver_id'], 'vehicle_id' => $r['vehicle_id'] !== null ? (int)$r['vehicle_id'] : null,
        'in_ts' => (int)$r['in_ts'], 'out_ts' => $r['out_ts'] !== null ? (int)$r['out_ts'] : null], $s->fetchAll());
    json_out(['ok' => true, 'from' => $from, 'to' => $to, 'rows' => $rows, 'now' => time(), 'more' => count($rows) === 5000] + report_names($cid));
}

/* ----- Bölgeler ----- */

function zone_row(array $z, array $counts): array {
    return ['id' => (int)$z['id'], 'name' => $z['name'], 'lat' => (float)$z['lat'], 'lng' => (float)$z['lng'], 'radius' => (int)$z['radius'],
        'color' => $z['color'], 'alert_in' => (bool)(int)$z['alert_in'], 'alert_out' => (bool)(int)$z['alert_out'], 'notes' => $z['notes'],
        'inside' => $counts[(int)$z['id']] ?? []];
}

function zone_of(int $cid, int $id): array {
    $s = db()->prepare('SELECT * FROM zones WHERE id = ? AND company_id = ?');
    $s->execute([$id, $cid]);
    $z = $s->fetch();
    if (!$z) fail('Bölge bulunamadı.', 404);
    return $z;
}

/** Bölgeyi kaydedince şu an içinde olan araçları sessizce işaretle (yeni çizilen bölge "girdi" uyarısı yağdırmasın) */
function zone_settle(int $cid, array $z): void {
    $zid = (int)$z['id'];
    $s = db()->prepare('SELECT d.id, d.vehicle_id, d.last_lat, d.last_lng, st.zones FROM drivers d JOIN driver_state st ON st.driver_id = d.id WHERE d.company_id = ?');
    $s->execute([$cid]);
    $up = db()->prepare('UPDATE driver_state SET zones = ? WHERE driver_id = ?');
    db()->prepare('UPDATE zone_visits SET zone_name = ? WHERE zone_id = ? AND out_ts IS NULL')->execute([$z['name'], $zid]);
    foreach ($s->fetchAll() as $r) {
        $ids = array_values(array_filter(array_map('intval', explode(',', (string)$r['zones'])), fn($x) => $x !== $zid));
        $in = $r['last_lat'] !== null && in_zone($z, (float)$r['last_lat'], (float)$r['last_lng'], false);
        if ($in) { $ids[] = $zid; visit_open($cid, (int)$r['id'], $r['vehicle_id'] !== null ? (int)$r['vehicle_id'] : null, $zid, $z['name'], time()); }
        else visit_close((int)$r['id'], $zid, time());
        $up->execute([implode(',', $ids), $r['id']]);
    }
}

if ($action === 'zones') {
    $s = db()->prepare('SELECT d.name, d.plate, st.zones FROM drivers d JOIN driver_state st ON st.driver_id = d.id WHERE d.company_id = ? AND st.zones <> \'\'');
    $s->execute([$cid]);
    $counts = [];
    foreach ($s->fetchAll() as $r) foreach (array_filter(explode(',', $r['zones'])) as $zid) $counts[(int)$zid][] = $r['plate'] ?: $r['name'];
    json_out(['ok' => true, 'zones' => array_map(fn($z) => zone_row($z, $counts), company_zones($cid))]);
}

if ($action === 'zone_save' && $isPost) {
    need($me, 'zones.edit');
    $name = trim((string)($in['name'] ?? ''));
    if ($name === '' || mb_strlen($name) > 60) fail('Bölge adı 1-60 karakter olmalı.');
    $lat = (float)($in['lat'] ?? 0); $lng = (float)($in['lng'] ?? 0);
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ($lat == 0.0 && $lng == 0.0)) fail('Haritada bölgenin yerini seçin.');
    $r = (int)($in['radius'] ?? 0);
    if ($r < 30 || $r > 20000) fail('Bölge büyüklüğü 30 metre ile 20 km arasında olmalı.');
    $color = (string)($in['color'] ?? '#1d4ed8');
    if (!preg_match('/^#[0-9a-f]{6}$/i', $color)) $color = '#1d4ed8';
    $ai = !empty($in['alert_in']) ? 1 : 0; $ao = !empty($in['alert_out']) ? 1 : 0;
    $notes = mb_substr(trim((string)($in['notes'] ?? '')), 0, 500);
    $id = (int)($in['id'] ?? 0);
    if ($id) {
        $old = zone_of($cid, $id);
        db()->prepare('UPDATE zones SET name=?, lat=?, lng=?, radius=?, color=?, alert_in=?, alert_out=?, notes=? WHERE id=?')
            ->execute([$name, $lat, $lng, $r, $color, $ai, $ao, $notes, $id]);
        audit($cid, $me, 'Bölgeyi değiştirdi', $old['name'] !== $name ? "{$old['name']} → $name" : $name);
    } else {
        db()->prepare('INSERT INTO zones(company_id, name, lat, lng, radius, color, alert_in, alert_out, notes, created_at) VALUES(?,?,?,?,?,?,?,?,?,?)')
            ->execute([$cid, $name, $lat, $lng, $r, $color, $ai, $ao, $notes, time()]);
        $id = (int)db()->lastInsertId();
        audit($cid, $me, 'Bölge ekledi', "$name · $r m");
    }
    zone_settle($cid, zone_of($cid, $id));
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'zone_delete' && $isPost) {
    need($me, 'drivers.delete');
    $z = zone_of($cid, (int)($in['id'] ?? 0));
    db()->prepare('DELETE FROM zones WHERE id = ?')->execute([$z['id']]);
    db()->prepare('UPDATE zone_visits SET out_ts = MAX(in_ts, ?) WHERE zone_id = ? AND out_ts IS NULL')->execute([time(), $z['id']]);
    audit($cid, $me, 'Bölge sildi', $z['name']);
    json_out(['ok' => true]);
}

/* ----- Firma ayarları: ad ve logo (Yönetici) ----- */

if ($action === 'company_update' && $isPost) {
    need($me, 'company');
    $c = company($cid);
    $name = trim((string)($in['name'] ?? $c['name']));
    if ($name === '' || mb_strlen($name) > 80) fail('Firma adı 1-80 karakter olmalı.');
    $logo = $c['logo'];
    if (array_key_exists('logo', $in)) {
        $logo = $in['logo'];
        if ($logo !== null) {
            $logo = (string)$logo;
            if (!preg_match('#^data:image/(png|jpeg|webp);base64,([A-Za-z0-9+/=]+)$#', $logo, $m)) fail('Logo PNG, JPG veya WEBP resmi olmalı.');
            $bin = base64_decode($m[2], true);
            if ($bin === false || strlen($bin) > 300000) fail('Logo dosyası çok büyük (en fazla 300 KB).');
            if (!@getimagesizefromstring($bin)) fail('Logo resmi okunamadı.');
        }
    }
    db()->prepare('UPDATE companies SET name = ?, logo = ? WHERE id = ?')->execute([$name, $logo, $cid]);
    $ch = [];
    if ($name !== $c['name']) $ch[] = "ad: {$c['name']} → $name";
    if ($logo !== $c['logo']) $ch[] = $logo === null ? 'logo kaldırıldı' : 'logo değişti';
    if ($ch) audit($cid, $me, 'Firma bilgisini değiştirdi', implode(', ', $ch));
    json_out(['ok' => true]);
}

/* ----- Firmalar (sadece sistem sahibi) ----- */

if ($action === 'companies') {
    need($me, 'companies');
    $rows = db()->query('SELECT c.id, c.name, c.active, c.created_at,
            (SELECT COUNT(*) FROM drivers d WHERE d.company_id = c.id) AS drivers,
            (SELECT COUNT(*) FROM users u WHERE u.company_id = c.id) AS users
        FROM companies c ORDER BY c.id')->fetchAll();
    $rows = array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name'], 'active' => (bool)(int)$r['active'],
        'created_at' => (int)$r['created_at'], 'drivers' => (int)$r['drivers'], 'users' => (int)$r['users'],
        'own' => (int)$r['id'] === (int)$me['company_id'], 'current' => (int)$r['id'] === $cid], $rows);
    json_out(['ok' => true, 'companies' => $rows]);
}

if ($action === 'company_add' && $isPost) {
    need($me, 'companies');
    $name = trim((string)($in['name'] ?? ''));
    if ($name === '' || mb_strlen($name) > 80) fail('Firma adı 1-80 karakter olmalı.');
    $username = valid_username((string)($in['username'] ?? ''));
    $full = trim((string)($in['full_name'] ?? '')) ?: 'Yönetici';
    $pw = valid_password((string)($in['password'] ?? ''));
    $exists = db()->prepare('SELECT 1 FROM users WHERE username = ?');
    $exists->execute([$username]);
    if ($exists->fetchColumn()) fail('Bu kullanıcı adı alınmış, başka bir tane deneyin.');
    db()->beginTransaction();
    db()->prepare('INSERT INTO companies(name, created_at) VALUES(?, ?)')->execute([$name, time()]);
    $newId = (int)db()->lastInsertId();
    db()->prepare("INSERT INTO users(company_id, username, full_name, pw_hash, role, created_at) VALUES(?,?,?,?, 'admin', ?)")
        ->execute([$newId, $username, $full, password_hash($pw, PASSWORD_DEFAULT), time()]);
    db()->commit();
    audit((int)$me['company_id'], $me, 'Yeni firma açtı', "$name · yönetici: $username");
    audit($newId, $me, 'Firmayı açtı', "Yönetici: $full ($username)");
    json_out(['ok' => true, 'id' => $newId]);
}

if ($action === 'company_active' && $isPost) {
    need($me, 'companies');
    $c = company((int)($in['id'] ?? 0));
    if (!$c) fail('Firma bulunamadı.', 404);
    if ((int)$c['id'] === (int)$me['company_id']) fail('Kendi firmanızı kapatamazsınız.');
    $active = !empty($in['active']) ? 1 : 0;
    db()->prepare('UPDATE companies SET active = ? WHERE id = ?')->execute([$active, $c['id']]);
    audit((int)$me['company_id'], $me, $active ? 'Firmayı açtı' : 'Firmayı kapattı', $c['name']);
    json_out(['ok' => true]);
}

if ($action === 'company_switch' && $isPost) {
    need($me, 'companies');
    $c = company((int)($in['id'] ?? 0));
    if (!$c) fail('Firma bulunamadı.', 404);
    $_SESSION['cid'] = (int)$c['id'];
    if ((int)$c['id'] !== (int)$me['company_id']) audit((int)$c['id'], $me, 'Sistem sahibi firmanın ekranını açtı');
    json_out(['ok' => true]);
}

fail('Bilinmeyen işlem.', 404);
