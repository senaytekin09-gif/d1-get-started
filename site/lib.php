<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Istanbul');

const DATA_DIR = __DIR__ . '/data';
const ONLINE_SECONDS = 120;      // bu süreden eski konum "sinyal yok" sayılır
const KEEP_DAYS = 30;            // konum geçmişi bu kadar gün saklanır
const SCHEMA_VERSION = 6;
const WARN_DAYS = 30;            // belge bitişine bu kadar gün kala uyarı
const EVENT_KEEP_DAYS = 365;     // uyarı kayıtları bu kadar gün saklanır
const SPEED_COOLDOWN = 600;      // aynı şoför için hız uyarısı en fazla 10 dakikada bir
const STOP_RADIUS = 100;         // bu kadar metre içinde kalan araç "duruyor" sayılır
const SESSION_DAYS = 30;         // panel oturumu bu kadar gün açık kalır

/** Android uygulamalarının güncel sürümleri (uygulamalar buna bakıp "yeni sürüm var" der) */
const APP_VERSIONS = [
    'sofor'  => ['code' => 3, 'name' => '2.1', 'file' => 'indir/takipcim-sofor.apk'],
    'merkez' => ['code' => 2, 'name' => '2.0', 'file' => 'indir/takipcim-merkez.apk'],
];

/** Uyarı türleri */
const EVENT_TYPES = ['speed' => 'Hız sınırı aşıldı', 'stop' => 'Uzun duraklama', 'nosignal' => 'Sinyal kesildi',
                     'zone_in' => 'Bölgeye girdi', 'zone_out' => 'Bölgeden çıktı'];

/** Ehliyet sınıfları */
const LICENSE_CLASSES = ['B', 'BE', 'C1', 'C1E', 'C', 'CE', 'D1', 'D1E', 'D', 'DE', 'F', 'G', 'M', 'A1', 'A2', 'A'];

/** Yetki seviyeleri */
const ROLES = ['admin' => 'Yönetici', 'operator' => 'Operatör', 'viewer' => 'İzleyici'];

/** Hangi seviye neyi yapabilir */
const PERMS = [
    'admin'    => ['view', 'drivers.edit', 'drivers.delete', 'zones.edit', 'users', 'audit', 'company'],
    'operator' => ['view', 'drivers.edit', 'zones.edit'],
    'viewer'   => ['view'],
];

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0775, true);
    $ht = DATA_DIR . '/.htaccess';
    if (!file_exists($ht)) file_put_contents($ht, "Require all denied\nDeny from all\n");
    $pdo = new PDO('sqlite:' . DATA_DIR . '/takipcim.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA busy_timeout=5000');
    $pdo->exec('PRAGMA journal_mode=WAL');
    $pdo->exec('PRAGMA foreign_keys=ON');
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT);
        CREATE TABLE IF NOT EXISTS drivers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            phone TEXT NOT NULL UNIQUE,
            plate TEXT NOT NULL DEFAULT '',
            code TEXT NOT NULL,
            token TEXT,
            registered_at INTEGER,
            active INTEGER NOT NULL DEFAULT 0,
            last_lat REAL, last_lng REAL, last_acc REAL, last_speed REAL, last_ts INTEGER,
            created_at INTEGER NOT NULL
        );
        CREATE TABLE IF NOT EXISTS positions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            driver_id INTEGER NOT NULL REFERENCES drivers(id) ON DELETE CASCADE,
            lat REAL NOT NULL, lng REAL NOT NULL, acc REAL, speed REAL, ts INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS ix_positions ON positions(driver_id, ts);
        CREATE TABLE IF NOT EXISTS attempts (k TEXT NOT NULL, ts INTEGER NOT NULL);
        CREATE INDEX IF NOT EXISTS ix_attempts ON attempts(k, ts);
    ");
    migrate($pdo);
    return $pdo;
}

/** Veritabanını yeni sürüme taşır. Eski kayıtlar ve şifre korunur. */
function migrate(PDO $pdo): void {
    $ver = fn() => (int)($pdo->query("SELECT v FROM settings WHERE k = 'schema'")->fetchColumn() ?: 0);
    if ($ver() >= SCHEMA_VERSION) return;
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        if ($ver() < 2) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS companies (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name TEXT NOT NULL,
                    logo TEXT,
                    active INTEGER NOT NULL DEFAULT 1,
                    created_at INTEGER NOT NULL
                );
                CREATE TABLE IF NOT EXISTS users (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    company_id INTEGER NOT NULL REFERENCES companies(id),
                    username TEXT NOT NULL UNIQUE COLLATE NOCASE,
                    full_name TEXT NOT NULL DEFAULT '',
                    pw_hash TEXT NOT NULL,
                    role TEXT NOT NULL DEFAULT 'viewer',
                    super INTEGER NOT NULL DEFAULT 0,
                    active INTEGER NOT NULL DEFAULT 1,
                    created_at INTEGER NOT NULL,
                    last_login INTEGER
                );
                CREATE TABLE IF NOT EXISTS audit (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    company_id INTEGER,
                    user_id INTEGER,
                    username TEXT,
                    action TEXT NOT NULL,
                    detail TEXT,
                    ip TEXT,
                    ts INTEGER NOT NULL
                );
                CREATE INDEX IF NOT EXISTS ix_audit ON audit(company_id, ts);
            ");
            $cols = array_column($pdo->query('PRAGMA table_info(drivers)')->fetchAll(), 'name');
            if (!in_array('company_id', $cols, true)) {
                $pdo->exec('ALTER TABLE drivers ADD COLUMN company_id INTEGER NOT NULL DEFAULT 1');
            }
            $pdo->exec('CREATE INDEX IF NOT EXISTS ix_drivers_company ON drivers(company_id)');
            if (!(int)$pdo->query('SELECT COUNT(*) FROM companies')->fetchColumn()) {
                $pdo->prepare('INSERT INTO companies(id, name, created_at) VALUES(1, ?, ?)')->execute(['Takipçim', time()]);
            }
            // Eski tek şifre -> ilk Yönetici kullanıcısı (kullanıcı adı: yonetici)
            $hash = $pdo->query("SELECT v FROM settings WHERE k = 'admin_hash'")->fetchColumn();
            if ($hash && !(int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()) {
                $pdo->prepare("INSERT INTO users(company_id, username, full_name, pw_hash, role, super, created_at)
                               VALUES(1, 'yonetici', 'Yönetici', ?, 'admin', 1, ?)")->execute([$hash, time()]);
            }
        }
        if ($ver() < 3) {
            // Araçlar şoförlerden ayrı kayıt; şoföre araç atanır, atama geçmişi tutulur
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS vehicles (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    company_id INTEGER NOT NULL REFERENCES companies(id),
                    plate TEXT NOT NULL,
                    brand TEXT NOT NULL DEFAULT '',
                    model TEXT NOT NULL DEFAULT '',
                    year INTEGER,
                    inspection_date TEXT,
                    insurance_date TEXT,
                    casco_date TEXT,
                    notes TEXT NOT NULL DEFAULT '',
                    active INTEGER NOT NULL DEFAULT 1,
                    created_at INTEGER NOT NULL
                );
                CREATE UNIQUE INDEX IF NOT EXISTS ux_vehicles_plate ON vehicles(company_id, plate);
                CREATE TABLE IF NOT EXISTS assignments (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    company_id INTEGER NOT NULL,
                    driver_id INTEGER NOT NULL,
                    vehicle_id INTEGER NOT NULL,
                    start_ts INTEGER NOT NULL,
                    end_ts INTEGER,
                    username TEXT
                );
                CREATE INDEX IF NOT EXISTS ix_assign_driver ON assignments(driver_id, start_ts);
                CREATE INDEX IF NOT EXISTS ix_assign_vehicle ON assignments(vehicle_id, start_ts);
            ");
            $cols = array_column($pdo->query('PRAGMA table_info(drivers)')->fetchAll(), 'name');
            foreach (['vehicle_id INTEGER', "license_class TEXT NOT NULL DEFAULT ''", 'license_date TEXT', "notes TEXT NOT NULL DEFAULT ''"] as $def) {
                if (!in_array(strtok($def, ' '), $cols, true)) $pdo->exec("ALTER TABLE drivers ADD COLUMN $def");
            }
            $pcols = array_column($pdo->query('PRAGMA table_info(positions)')->fetchAll(), 'name');
            if (!in_array('vehicle_id', $pcols, true)) $pdo->exec('ALTER TABLE positions ADD COLUMN vehicle_id INTEGER');
            // Mevcut şoförlerin plakaları araç kartına dönüşür
            $now = time();
            $find = $pdo->prepare('SELECT id FROM vehicles WHERE company_id = ? AND plate = ?');
            $addV = $pdo->prepare('INSERT INTO vehicles(company_id, plate, created_at) VALUES(?,?,?)');
            $setD = $pdo->prepare('UPDATE drivers SET vehicle_id = ? WHERE id = ?');
            $addA = $pdo->prepare('INSERT INTO assignments(company_id, driver_id, vehicle_id, start_ts) VALUES(?,?,?,?)');
            foreach ($pdo->query("SELECT id, company_id, plate FROM drivers WHERE plate <> '' AND vehicle_id IS NULL ORDER BY id")->fetchAll() as $d) {
                $find->execute([$d['company_id'], $d['plate']]);
                $vid = $find->fetchColumn();
                if (!$vid) { $addV->execute([$d['company_id'], $d['plate'], $now]); $vid = $pdo->lastInsertId(); }
                $setD->execute([$vid, $d['id']]);
                $addA->execute([$d['company_id'], $d['id'], $vid, $now]);
            }
        }
        if ($ver() < 4) {
            // Bölgeler, uyarılar ve uyarı ayarları
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS zones (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    company_id INTEGER NOT NULL,
                    name TEXT NOT NULL,
                    lat REAL NOT NULL, lng REAL NOT NULL,
                    radius INTEGER NOT NULL DEFAULT 300,
                    color TEXT NOT NULL DEFAULT '#1d4ed8',
                    alert_in INTEGER NOT NULL DEFAULT 1,
                    alert_out INTEGER NOT NULL DEFAULT 1,
                    notes TEXT NOT NULL DEFAULT '',
                    created_at INTEGER NOT NULL
                );
                CREATE INDEX IF NOT EXISTS ix_zones_company ON zones(company_id);
                CREATE TABLE IF NOT EXISTS events (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    company_id INTEGER NOT NULL,
                    driver_id INTEGER,
                    vehicle_id INTEGER,
                    type TEXT NOT NULL,
                    zone_id INTEGER,
                    ts INTEGER NOT NULL,
                    lat REAL, lng REAL,
                    value REAL,
                    info TEXT NOT NULL DEFAULT ''
                );
                CREATE INDEX IF NOT EXISTS ix_events_company ON events(company_id, id);
                CREATE INDEX IF NOT EXISTS ix_events_driver ON events(driver_id, ts);
                CREATE TABLE IF NOT EXISTS driver_state (
                    driver_id INTEGER PRIMARY KEY,
                    zones TEXT NOT NULL DEFAULT '',
                    over_n INTEGER NOT NULL DEFAULT 0,
                    over_ts INTEGER NOT NULL DEFAULT 0,
                    stop_lat REAL, stop_lng REAL, stop_since INTEGER,
                    stop_done INTEGER NOT NULL DEFAULT 0,
                    nosig_ts INTEGER NOT NULL DEFAULT 0
                );
            ");
            $cols = array_column($pdo->query('PRAGMA table_info(companies)')->fetchAll(), 'name');
            foreach (['speed_limit INTEGER NOT NULL DEFAULT 110', 'stop_minutes INTEGER NOT NULL DEFAULT 30', 'nosignal_minutes INTEGER NOT NULL DEFAULT 30'] as $def) {
                if (!in_array(strtok($def, ' '), $cols, true)) $pdo->exec("ALTER TABLE companies ADD COLUMN $def");
            }
            $cols = array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(), 'name');
            if (!in_array('events_seen', $cols, true)) $pdo->exec('ALTER TABLE users ADD COLUMN events_seen INTEGER NOT NULL DEFAULT 0');
        }
        if ($ver() < 5) {
            // Raporlar: günlük özetler (kalıcı) ve bölge ziyaretleri
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS day_stats (
                    driver_id INTEGER NOT NULL,
                    day TEXT NOT NULL,
                    company_id INTEGER NOT NULL,
                    vehicle_id INTEGER,
                    km REAL NOT NULL DEFAULT 0,
                    moving_s INTEGER NOT NULL DEFAULT 0,
                    max_kmh INTEGER NOT NULL DEFAULT 0,
                    first_ts INTEGER, last_ts INTEGER,
                    stops INTEGER NOT NULL DEFAULT 0,
                    stop_s INTEGER NOT NULL DEFAULT 0,
                    dirty INTEGER NOT NULL DEFAULT 1,
                    PRIMARY KEY(driver_id, day)
                );
                CREATE INDEX IF NOT EXISTS ix_day_stats_company ON day_stats(company_id, day);
                CREATE INDEX IF NOT EXISTS ix_day_stats_dirty ON day_stats(dirty, day);
                CREATE TABLE IF NOT EXISTS zone_visits (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    company_id INTEGER NOT NULL,
                    driver_id INTEGER NOT NULL,
                    vehicle_id INTEGER,
                    zone_id INTEGER NOT NULL,
                    zone_name TEXT NOT NULL DEFAULT '',
                    in_ts INTEGER NOT NULL,
                    out_ts INTEGER
                );
                CREATE INDEX IF NOT EXISTS ix_zv_company ON zone_visits(company_id, in_ts);
                CREATE INDEX IF NOT EXISTS ix_zv_open ON zone_visits(driver_id, zone_id, out_ts);
            ");
            // Saklanan konumların günleri özetlenmek üzere işaretlenir
            $off = (int)date('Z');
            $ins = $pdo->prepare('INSERT OR IGNORE INTO day_stats(driver_id, day, company_id, vehicle_id) VALUES(?,?,?,?)');
            foreach ($pdo->query("SELECT p.driver_id, d.company_id, MAX(p.vehicle_id) AS vid, CAST((p.ts + $off) / 86400 AS INTEGER) AS dn
                FROM positions p JOIN drivers d ON d.id = p.driver_id GROUP BY p.driver_id, dn")->fetchAll() as $r) {
                $ins->execute([$r['driver_id'], gmdate('Y-m-d', (int)$r['dn'] * 86400), $r['company_id'], $r['vid']]);
            }
            // Şu an bir bölgenin içinde olan araçlar için açık ziyaret
            $addV = $pdo->prepare('INSERT INTO zone_visits(company_id, driver_id, vehicle_id, zone_id, zone_name, in_ts) VALUES(?,?,?,?,?,?)');
            foreach ($pdo->query("SELECT d.id, d.company_id, d.vehicle_id, d.last_ts, st.zones FROM drivers d JOIN driver_state st ON st.driver_id = d.id WHERE st.zones <> ''")->fetchAll() as $r) {
                foreach (array_filter(array_map('intval', explode(',', $r['zones']))) as $zid) {
                    $zn = $pdo->query('SELECT name FROM zones WHERE id = ' . $zid)->fetchColumn();
                    if ($zn !== false) $addV->execute([$r['company_id'], $r['id'], $r['vehicle_id'], $zid, $zn, (int)($r['last_ts'] ?: time())]);
                }
            }
        }
        if ($ver() < 6) {
            // Merkezden sefer başlat/bitir: driver_state'e komut alanı
            // cmd: '' (komut yok) | 'start' (merkez başlatma istedi) | 'stop' (merkez bitirdi)
            $cols = array_column($pdo->query('PRAGMA table_info(driver_state)')->fetchAll(), 'name');
            if (!in_array('cmd', $cols, true)) $pdo->exec("ALTER TABLE driver_state ADD COLUMN cmd TEXT NOT NULL DEFAULT ''");
            if (!in_array('cmd_ts', $cols, true)) $pdo->exec('ALTER TABLE driver_state ADD COLUMN cmd_ts INTEGER NOT NULL DEFAULT 0');
        }
        $pdo->prepare("INSERT INTO settings(k, v) VALUES('schema', ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v")
            ->execute([(string)SCHEMA_VERSION]);
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }
}

function setting(string $k): ?string {
    $s = db()->prepare('SELECT v FROM settings WHERE k = ?');
    $s->execute([$k]);
    $v = $s->fetchColumn();
    return $v === false ? null : (string)$v;
}

function set_setting(string $k, string $v): void {
    db()->prepare('INSERT INTO settings(k, v) VALUES(?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v')->execute([$k, $v]);
}

/** 0532 123 45 67, +90 532..., 532... hepsini 5321234567 yapar */
function norm_phone(string $p): string {
    $d = preg_replace('/\D+/', '', $p) ?? '';
    if (strlen($d) > 10) $d = substr($d, -10);
    return $d;
}

function new_code(): string {
    return str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
}

function client_ip(): string {
    return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/* ---------- Hatalı deneme sınırı ---------- */

/** Son $window saniyede $key için kaç hatalı deneme var */
function attempts_count(string $key, int $window): int {
    $s = db()->prepare('SELECT COUNT(*) FROM attempts WHERE k = ? AND ts > ?');
    $s->execute([$key, time() - $window]);
    return (int)$s->fetchColumn();
}

function attempt_fail(string $key): void {
    db()->prepare('INSERT INTO attempts(k, ts) VALUES(?, ?)')->execute([$key, time()]);
    if (random_int(1, 50) === 1) db()->prepare('DELETE FROM attempts WHERE ts < ?')->execute([time() - 86400]);
}

function attempts_clear(string $key): void {
    db()->prepare('DELETE FROM attempts WHERE k = ?')->execute([$key]);
}

/** Sınır aşılmışsa isteği reddeder */
function attempts_guard(array $rules): void {
    foreach ($rules as [$key, $max, $window]) {
        if (attempts_count($key, $window) >= $max) {
            $min = (int)ceil($window / 60);
            fail("Çok fazla hatalı deneme yapıldı. Lütfen {$min} dakika sonra tekrar deneyin.", 429);
        }
    }
}

/** 'YYYY-MM-DD' ya da boş; geçersizse hata */
function valid_date($v, string $label): ?string {
    $v = trim((string)($v ?? ''));
    if ($v === '') return null;
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v || (int)$d->format('Y') < 1990 || (int)$d->format('Y') > 2100) fail("$label tarihi geçersiz.");
    return $v;
}

/** Belge tarihi durumu: null (tarih yok), 'ok', 'soon' (WARN_DAYS içinde), 'past' (geçti) ve kalan gün */
function date_state(?string $date): ?array {
    if (!$date) return null;
    $days = (int)floor((strtotime($date . ' 00:00:00') - strtotime('today')) / 86400);
    return ['date' => $date, 'days' => $days, 'state' => $days < 0 ? 'past' : ($days <= WARN_DAYS ? 'soon' : 'ok')];
}

/* ---------- İşlem kaydı ---------- */

function audit(?int $companyId, ?array $user, string $action, string $detail = ''): void {
    db()->prepare('INSERT INTO audit(company_id, user_id, username, action, detail, ip, ts) VALUES(?,?,?,?,?,?,?)')
        ->execute([$companyId, $user['id'] ?? null, $user['username'] ?? null, $action, mb_substr($detail, 0, 500), client_ip(), time()]);
    if (random_int(1, 200) === 1) db()->prepare('DELETE FROM audit WHERE ts < ?')->execute([time() - 400 * 86400]);
}

function json_out(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function fail(string $msg, int $status = 400): never {
    json_out(['ok' => false, 'error' => $msg], $status);
}

function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('takipcim');
    // Oturumlar sitenin kendi klasöründe 30 gün saklanır (sunucunun varsayılanı 24 dakikada siliyordu)
    $dir = DATA_DIR . '/oturum';
    if (is_dir($dir) || @mkdir($dir, 0700, true)) {
        ini_set('session.save_path', $dir);
        ini_set('session.gc_maxlifetime', (string)(SESSION_DAYS * 86400));
    }
    session_set_cookie_params([
        'lifetime' => SESSION_DAYS * 86400,
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

/* ---------- Uyarılar ---------- */

const EVENT_SELECT = 'SELECT e.*, d.name AS driver, v.plate AS vplate, z.name AS zone FROM events e
    LEFT JOIN drivers d ON d.id = e.driver_id LEFT JOIN vehicles v ON v.id = e.vehicle_id LEFT JOIN zones z ON z.id = e.zone_id';

/** İki nokta arası metre */
function dist_m(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $r = 6371000.0;
    $dLat = deg2rad($lat2 - $lat1); $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return 2 * $r * asin(min(1.0, sqrt($a)));
}

function add_event(int $cid, ?int $driverId, ?int $vehicleId, string $type, int $ts, ?float $lat, ?float $lng, ?float $value = null, ?int $zoneId = null, string $info = ''): void {
    db()->prepare('INSERT INTO events(company_id, driver_id, vehicle_id, type, zone_id, ts, lat, lng, value, info) VALUES(?,?,?,?,?,?,?,?,?,?)')
        ->execute([$cid, $driverId, $vehicleId, $type, $zoneId, $ts, $lat, $lng, $value, $info]);
    if (random_int(1, 300) === 1) db()->prepare('DELETE FROM events WHERE ts < ?')->execute([time() - EVENT_KEEP_DAYS * 86400]);
}

function company_zones(int $cid): array {
    $s = db()->prepare('SELECT * FROM zones WHERE company_id = ? ORDER BY name COLLATE NOCASE');
    $s->execute([$cid]);
    return $s->fetchAll();
}

/** Bölgenin içinde mi? İçerideyse çıkmak için biraz daha uzaklaşması gerekir (GPS oynamasına karşı). */
function in_zone(array $z, float $lat, float $lng, bool $wasInside): bool {
    $d = dist_m((float)$z['lat'], (float)$z['lng'], $lat, $lng);
    return $d <= (int)$z['radius'] + ($wasInside ? 30 : 0);
}

/**
 * Şoförden gelen yeni konumlara bakıp uyarı üretir: hız, uzun duraklama, bölgeye giriş / çıkış.
 * $points: [lat, lng, acc, kmh, ts] zaman sırasına göre.
 */
function process_points(array $d, array $points): void {
    if (!$points) return;
    $cid = (int)$d['company_id']; $did = (int)$d['id'];
    $vid = $d['vehicle_id'] !== null ? (int)$d['vehicle_id'] : null;
    $c = db()->prepare('SELECT speed_limit, stop_minutes FROM companies WHERE id = ?');
    $c->execute([$cid]);
    $cfg = $c->fetch() ?: ['speed_limit' => 0, 'stop_minutes' => 0];
    $limit = (int)$cfg['speed_limit']; $stopMin = (int)$cfg['stop_minutes'];
    $zones = company_zones($cid);
    $byId = []; foreach ($zones as $z) $byId[(int)$z['id']] = $z;

    $s = db()->prepare('SELECT * FROM driver_state WHERE driver_id = ?');
    $s->execute([$did]);
    $st = $s->fetch();
    $fresh = !$st;
    if ($fresh) $st = ['zones' => '', 'over_n' => 0, 'over_ts' => 0, 'stop_lat' => null, 'stop_lng' => null, 'stop_since' => null, 'stop_done' => 0, 'nosig_ts' => 0];
    $inside = array_values(array_filter(array_map('intval', explode(',', (string)$st['zones'])), fn($id) => isset($byId[$id])));
    // Silinmiş/yeni bölgeler: ilk görüşte sessizce yerleştir
    $first = true;
    $prev = $d['last_ts'] !== null ? (int)$d['last_ts'] : null;

    foreach ($points as [$lat, $lng, $acc, $kmh, $ts]) {
        $good = $acc === null || $acc <= 100;
        $prevTs = $prev;
        // 2 saatten uzun boşluk (telefon kapalı vb.): duraklama sayacı baştan başlar
        if ($prev !== null && $ts - $prev > 7200) { $st['stop_since'] = null; $st['over_n'] = 0; }
        $prev = $ts;
        // Hız
        if ($limit > 0 && $kmh !== null && $good && $kmh > $limit) {
            $st['over_n']++;
            if ($st['over_n'] >= 2 && $ts - (int)$st['over_ts'] >= SPEED_COOLDOWN) {
                add_event($cid, $did, $vid, 'speed', $ts, $lat, $lng, round($kmh), null, (string)$limit);
                $st['over_ts'] = $ts;
            }
        } elseif ($kmh !== null) {
            $st['over_n'] = 0;
        }
        // Uzun duraklama
        if ($good) {
            if ($st['stop_since'] === null) {
                $st['stop_lat'] = $lat; $st['stop_lng'] = $lng; $st['stop_since'] = $ts; $st['stop_done'] = 0;
            } else {
                $moved = dist_m((float)$st['stop_lat'], (float)$st['stop_lng'], $lat, $lng);
                if ($moved > STOP_RADIUS) {
                    $st['stop_lat'] = $lat; $st['stop_lng'] = $lng; $st['stop_since'] = $ts; $st['stop_done'] = 0;
                } elseif ($stopMin > 0 && !(int)$st['stop_done'] && $ts - (int)$st['stop_since'] >= $stopMin * 60) {
                    add_event($cid, $did, $vid, 'stop', $ts, (float)$st['stop_lat'], (float)$st['stop_lng'], (float)$stopMin);
                    $st['stop_done'] = 1;
                }
            }
        }
        // Bölgeler
        if ($zones && ($acc === null || $acc <= 150)) {
            $now = [];
            foreach ($zones as $z) {
                $zid = (int)$z['id'];
                if (in_zone($z, $lat, $lng, in_array($zid, $inside, true))) $now[] = $zid;
            }
            if (!($fresh && $first)) {
                foreach (array_diff($now, $inside) as $zid) if ((int)$byId[$zid]['alert_in']) add_event($cid, $did, $vid, 'zone_in', $ts, $lat, $lng, null, $zid, $byId[$zid]['name']);
                foreach (array_diff($inside, $now) as $zid) if ((int)$byId[$zid]['alert_out']) add_event($cid, $did, $vid, 'zone_out', $ts, $lat, $lng, null, $zid, $byId[$zid]['name']);
            }
            // Ziyaret kayıtları (rapor için, uyarı açık olmasa da tutulur)
            foreach (array_diff($now, $inside) as $zid) visit_open($cid, $did, $vid, $zid, $byId[$zid]['name'], $ts);
            foreach (array_diff($inside, $now) as $zid) visit_close($did, $zid, ($prevTs !== null && $ts - $prevTs > 7200) ? $prevTs : $ts);
            $inside = $now;
            $first = false;
        }
    }
    db()->prepare('INSERT INTO driver_state(driver_id, zones, over_n, over_ts, stop_lat, stop_lng, stop_since, stop_done, nosig_ts) VALUES(?,?,?,?,?,?,?,?,?)
        ON CONFLICT(driver_id) DO UPDATE SET zones=excluded.zones, over_n=excluded.over_n, over_ts=excluded.over_ts, stop_lat=excluded.stop_lat,
        stop_lng=excluded.stop_lng, stop_since=excluded.stop_since, stop_done=excluded.stop_done')
        ->execute([$did, implode(',', $inside), (int)$st['over_n'], (int)$st['over_ts'], $st['stop_lat'], $st['stop_lng'], $st['stop_since'], (int)$st['stop_done'], (int)$st['nosig_ts']]);
}

/* ----- Ziyaretler ve günlük özetler (raporlar) ----- */

function visit_open(int $cid, int $did, ?int $vid, int $zid, string $name, int $ts): void {
    $s = db()->prepare('SELECT 1 FROM zone_visits WHERE driver_id = ? AND zone_id = ? AND out_ts IS NULL');
    $s->execute([$did, $zid]);
    if ($s->fetchColumn()) return;
    db()->prepare('INSERT INTO zone_visits(company_id, driver_id, vehicle_id, zone_id, zone_name, in_ts) VALUES(?,?,?,?,?,?)')->execute([$cid, $did, $vid, $zid, $name, $ts]);
}

function visit_close(int $did, ?int $zid, int $ts): void {
    if ($zid === null) db()->prepare('UPDATE zone_visits SET out_ts = MAX(in_ts, ?) WHERE driver_id = ? AND out_ts IS NULL')->execute([$ts, $did]);
    else db()->prepare('UPDATE zone_visits SET out_ts = MAX(in_ts, ?) WHERE driver_id = ? AND zone_id = ? AND out_ts IS NULL')->execute([$ts, $did, $zid]);
}

/** Konum gelen günleri "yeniden özetlenecek" diye işaretler */
function mark_days(int $did, int $cid, ?int $vid, array $tsList): void {
    $days = array_unique(array_map(fn($t) => date('Y-m-d', (int)$t), $tsList));
    $s = db()->prepare('INSERT INTO day_stats(driver_id, day, company_id, vehicle_id, dirty) VALUES(?,?,?,?,1) ON CONFLICT(driver_id, day) DO UPDATE SET dirty = 1');
    foreach ($days as $day) $s->execute([$did, $day, $cid, $vid]);
}

function day_summary(array $pos, int $minStop = 300): array {
    $km = 0.0; $moving = 0; $max = 0; $pts = []; $stops = [];
    $prev = null; $anchor = null;
    $closeStop = function ($a, $endTs, bool $open) use (&$stops, $minStop) {
        if ($a && $endTs - $a['ts'] >= $minStop) $stops[] = ['lat' => $a['lat'], 'lng' => $a['lng'], 'start' => $a['ts'], 'end' => $endTs, 'min' => (int)round(($endTs - $a['ts']) / 60), 'open' => $open];
    };
    foreach ($pos as $p) {
        $acc = $p['acc'] !== null ? (float)$p['acc'] : null;
        if ($acc !== null && $acc > 100) continue;
        $lat = (float)$p['lat']; $lng = (float)$p['lng']; $ts = (int)$p['ts'];
        $kmh = $p['speed'] !== null ? (float)$p['speed'] * 3.6 : null;
        if ($prev) {
            $dt = $ts - $prev['ts'];
            if ($dt <= 0) continue;
            $seg = dist_m($prev['lat'], $prev['lng'], $lat, $lng);
            if ($seg / $dt * 3.6 > 250) continue;                  // GPS sıçraması
            $isMoving = ($kmh !== null && $kmh >= 4) || $seg / $dt > 1.5;
            if ($isMoving && $seg > 5) { $km += $seg / 1000; if ($dt <= 300) $moving += $dt; }
        }
        if ($kmh !== null && $kmh > $max && $kmh < 250) $max = $kmh;
        // Duraklar: 100 m içinde 5 dakikadan fazla kalınan yerler
        if (!$anchor) $anchor = ['lat' => $lat, 'lng' => $lng, 'ts' => $ts];
        elseif (dist_m($anchor['lat'], $anchor['lng'], $lat, $lng) > STOP_RADIUS) {
            $closeStop($anchor, $prev['ts'], false);
            $anchor = ['lat' => $lat, 'lng' => $lng, 'ts' => $ts];
        }
        $prev = ['lat' => $lat, 'lng' => $lng, 'ts' => $ts];
        $pts[] = [round($lat, 6), round($lng, 6), $ts, $kmh !== null ? (int)round($kmh) : null];
    }
    if ($anchor && $prev) $closeStop($anchor, $prev['ts'], true);
    return ['km' => round($km, 1), 'moving_s' => $moving, 'max_kmh' => (int)round($max),
        'avg_kmh' => $moving > 60 ? (int)round($km / ($moving / 3600)) : null,
        'first_ts' => $pts ? $pts[0][2] : null, 'last_ts' => $pts ? end($pts)[2] : null, 'points' => $pts, 'stops' => $stops];
}

/** Bir şoförün bir gününü konumlardan hesaplar */
function day_compute(int $did, string $day): array {
    $t0 = strtotime($day . ' 00:00:00'); $t1 = strtotime('+1 day', $t0);
    $s = db()->prepare('SELECT lat, lng, acc, speed, ts, vehicle_id FROM positions WHERE driver_id = ? AND ts >= ? AND ts < ? ORDER BY ts LIMIT 30000');
    $s->execute([$did, $t0, $t1]);
    $pos = $s->fetchAll();
    $sum = day_summary($pos);
    $vc = [];
    foreach ($pos as $p) if ($p['vehicle_id'] !== null) $vc[(int)$p['vehicle_id']] = ($vc[(int)$p['vehicle_id']] ?? 0) + 1;
    arsort($vc);
    $stopS = 0; foreach ($sum['stops'] as $st) $stopS += $st['end'] - $st['start'];
    return ['n' => count($pos), 'vehicle_id' => $vc ? array_key_first($vc) : null, 'km' => $sum['km'], 'moving_s' => $sum['moving_s'],
        'max_kmh' => $sum['max_kmh'], 'first_ts' => $sum['first_ts'], 'last_ts' => $sum['last_ts'], 'stops' => count($sum['stops']), 'stop_s' => $stopS];
}

/** Bitmiş günlerin özetini kalıcı tabloya yazar (konumlar 30 gün sonra silinse de özet kalır) */
function summarize_days(?int $cid = null, int $limit = 300): int {
    $sql = 'SELECT driver_id, day FROM day_stats WHERE dirty = 1 AND day < ?' . ($cid !== null ? ' AND company_id = ' . (int)$cid : '') . ' ORDER BY day LIMIT ' . (int)$limit;
    $s = db()->prepare($sql);
    $s->execute([date('Y-m-d')]);
    $up = db()->prepare('UPDATE day_stats SET vehicle_id = COALESCE(?, vehicle_id), km = ?, moving_s = ?, max_kmh = ?, first_ts = ?, last_ts = ?, stops = ?, stop_s = ?, dirty = 0 WHERE driver_id = ? AND day = ?');
    $clean = db()->prepare('UPDATE day_stats SET dirty = 0 WHERE driver_id = ? AND day = ?');
    $n = 0;
    foreach ($s->fetchAll() as $r) {
        $c = day_compute((int)$r['driver_id'], $r['day']);
        if ($c['n'] === 0) { $clean->execute([$r['driver_id'], $r['day']]); continue; }   // konumlar silinmiş: eski özet kalır
        $up->execute([$c['vehicle_id'], $c['km'], $c['moving_s'], $c['max_kmh'], $c['first_ts'], $c['last_ts'], $c['stops'], $c['stop_s'], $r['driver_id'], $r['day']]);
        $n++;
    }
    return $n;
}

/** Seferdeyken uzun süre konum göndermeyen şoförler için "sinyal kesildi" uyarısı (panel açıkken kontrol edilir) */
function check_nosignal(int $cid): void {
    $c = db()->prepare('SELECT nosignal_minutes FROM companies WHERE id = ?');
    $c->execute([$cid]);
    $min = (int)$c->fetchColumn();
    if ($min <= 0) return;
    $s = db()->prepare("SELECT d.id, d.vehicle_id, d.last_lat, d.last_lng, d.last_ts, COALESCE(st.nosig_ts, 0) AS nosig_ts
        FROM drivers d LEFT JOIN driver_state st ON st.driver_id = d.id
        WHERE d.company_id = ? AND d.token IS NOT NULL AND d.active = 1 AND d.last_ts IS NOT NULL AND d.last_ts < ?");
    $s->execute([$cid, time() - $min * 60]);
    foreach ($s->fetchAll() as $d) {
        if ((int)$d['nosig_ts'] >= (int)$d['last_ts']) continue;   // bu kesinti için zaten uyarı verildi
        add_event($cid, (int)$d['id'], $d['vehicle_id'] !== null ? (int)$d['vehicle_id'] : null, 'nosignal', (int)$d['last_ts'] + $min * 60,
            $d['last_lat'] !== null ? (float)$d['last_lat'] : null, $d['last_lng'] !== null ? (float)$d['last_lng'] : null, (float)$min);
        db()->prepare('INSERT INTO driver_state(driver_id, nosig_ts) VALUES(?, ?) ON CONFLICT(driver_id) DO UPDATE SET nosig_ts = excluded.nosig_ts')
            ->execute([(int)$d['id'], (int)$d['last_ts']]);
    }
}
