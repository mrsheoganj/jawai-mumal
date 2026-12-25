<?php
/**
 * Database bootstrap: MySQL when reachable (Hostinger), otherwise SQLite in /data so the site always runs.
 * Creates the schema and demo content on first run.
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/functions.php';

$pdo = null;
$dbType = 'mysql';
$dataDir = __DIR__ . '/../data';
if (!is_dir($dataDir)) { @mkdir($dataDir, 0755, true); }

try {
    if (defined('DB_DRIVER') && DB_DRIVER === 'sqlite') { throw new RuntimeException('sqlite forced'); }
    $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 2,
    ]);
    try { $pdo->exec("SET time_zone = '+05:30'"); } catch (Throwable $e) {}   // new timestamps (bookings, logs) in Indian time
} catch (Throwable $e) {
    if (DB_EXPLICIT) {   // a MySQL database was configured on purpose: never hide a broken connection behind a different database
        error_log('Jawai Mumal: MySQL connection failed: ' . $e->getMessage());
        http_response_code(503); header('Retry-After: 120'); header('Content-Type: text/html; charset=utf-8');
        exit('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Temporarily unavailable</title><body style="font-family:system-ui,sans-serif;text-align:center;padding:4rem 1rem"><h1>We will be right back</h1><p>The website cannot reach its database at the moment. Please try again in a few minutes.</p><p style="color:#777;font-size:.9rem">(Site owner: check the database name, user and password in config.local.php.)</p>');
    }
    try {
        $pdo = new PDO('sqlite:' . $dataDir . '/jawai_mumal.sqlite', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $dbType = 'sqlite';
    } catch (Throwable $e2) {
        http_response_code(500);
        exit('Database error. Please check config.php');
    }
}

function db(): PDO { global $pdo; return $pdo; }
function db_type(): string { global $dbType; return $dbType; }

function jm_install_schema(PDO $pdo, string $type): void {
    $pk = $type === 'mysql' ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $tail = $type === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    $ts = 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP';
    $t = [
        "CREATE TABLE IF NOT EXISTS jm_settings (skey VARCHAR(100) PRIMARY KEY, svalue TEXT)$tail",
        "CREATE TABLE IF NOT EXISTS jm_admins (id $pk, username VARCHAR(100) UNIQUE NOT NULL, password_hash VARCHAR(255) NOT NULL, full_name VARCHAR(150), created_at $ts)$tail",
        "CREATE TABLE IF NOT EXISTS jm_rooms (id $pk, slug VARCHAR(120) UNIQUE, name VARCHAR(200) NOT NULL, category VARCHAR(100), tagline VARCHAR(255), price INT NOT NULL DEFAULT 0, size VARCHAR(60), capacity VARCHAR(100), beds VARCHAR(100), view_type VARCHAR(150), image VARCHAR(500), gallery TEXT, description TEXT, amenities TEXT, inventory INT DEFAULT 1, featured INT DEFAULT 0, status VARCHAR(20) DEFAULT 'active', sort_order INT DEFAULT 0, inclusions TEXT, created_at $ts)$tail",
        "CREATE TABLE IF NOT EXISTS jm_menu (id $pk, name VARCHAR(200) NOT NULL, category VARCHAR(100), price INT NOT NULL DEFAULT 0, veg INT DEFAULT 1, spice VARCHAR(30), description TEXT, image VARCHAR(500), tag VARCHAR(60), available INT DEFAULT 1, sort_order INT DEFAULT 0)$tail",
        "CREATE TABLE IF NOT EXISTS jm_safaris (id $pk, slug VARCHAR(120) UNIQUE, title VARCHAR(200) NOT NULL, duration VARCHAR(100), timing VARCHAR(200), price_pp INT NOT NULL DEFAULT 0, private_price INT NOT NULL DEFAULT 0, vehicle VARCHAR(150), difficulty VARCHAR(60), image VARCHAR(500), description TEXT, highlights TEXT, badge VARCHAR(60), status VARCHAR(20) DEFAULT 'active', sort_order INT DEFAULT 0)$tail",
        "CREATE TABLE IF NOT EXISTS jm_attractions (id $pk, name VARCHAR(200) NOT NULL, category VARCHAR(60), distance VARCHAR(80), description TEXT, image VARCHAR(500), status VARCHAR(20) DEFAULT 'active', sort_order INT DEFAULT 0)$tail",
        "CREATE TABLE IF NOT EXISTS jm_gallery (id $pk, title VARCHAR(200), category VARCHAR(60), image VARCHAR(500) NOT NULL, sort_order INT DEFAULT 0)$tail",
        "CREATE TABLE IF NOT EXISTS jm_testimonials (id $pk, name VARCHAR(150) NOT NULL, origin VARCHAR(150), rating INT DEFAULT 5, quote TEXT NOT NULL, status VARCHAR(20) DEFAULT 'hidden', sort_order INT DEFAULT 0)$tail",
        "CREATE TABLE IF NOT EXISTS jm_blog (id $pk, slug VARCHAR(160) UNIQUE, title VARCHAR(250) NOT NULL, excerpt TEXT, body MEDIUMTEXT, image VARCHAR(500), meta_title VARCHAR(250), meta_description VARCHAR(400), keywords VARCHAR(400), category VARCHAR(80), status VARCHAR(20) DEFAULT 'published', published_at DATETIME, sort_order INT DEFAULT 0)$tail",
        "CREATE TABLE IF NOT EXISTS jm_faqs (id $pk, question VARCHAR(300) NOT NULL, answer TEXT NOT NULL, sort_order INT DEFAULT 0)$tail",
        "CREATE TABLE IF NOT EXISTS jm_slides (id $pk, image VARCHAR(500) NOT NULL, eyebrow VARCHAR(150), title VARCHAR(250), text TEXT, cta_label VARCHAR(60), cta_url VARCHAR(300), cta2_label VARCHAR(60), cta2_url VARCHAR(300), status VARCHAR(20) DEFAULT 'active', sort_order INT DEFAULT 0, device VARCHAR(10) DEFAULT 'both', image_mobile VARCHAR(500))$tail",
        "CREATE TABLE IF NOT EXISTS jm_routes (id $pk, name VARCHAR(200) NOT NULL, kind VARCHAR(20) DEFAULT 'rail', code VARCHAR(20), km DECIMAL(8,1) DEFAULT 0, travel_time VARCHAR(60), note VARCHAR(255), lat VARCHAR(30), lng VARCHAR(30), geom TEXT, status VARCHAR(20) DEFAULT 'active', sort_order INT DEFAULT 0)$tail",
        "CREATE TABLE IF NOT EXISTS jm_mail_log (id $pk, created_at $ts, kind VARCHAR(30), to_addr VARCHAR(250), subject VARCHAR(300), status VARCHAR(12), error TEXT)$tail",
        "CREATE TABLE IF NOT EXISTS jm_attempts (id $pk, ip VARCHAR(64), created_at INT)$tail",
        "CREATE TABLE IF NOT EXISTS jm_hits (id $pk, ts INT NOT NULL, d VARCHAR(10), h INT, sid VARCHAR(24), sn VARCHAR(16), ev VARCHAR(12), ent INT DEFAULT 0, path VARCHAR(190), ref VARCHAR(120), src VARCHAR(30), dev VARCHAR(10), br VARCHAR(24), os VARCHAR(24), cc VARCHAR(3), lg VARCHAR(12), sw INT)$tail",
        "CREATE TABLE IF NOT EXISTS jm_bookings (id $pk, code VARCHAR(30) UNIQUE, type VARCHAR(20) NOT NULL, guest_name VARCHAR(150) NOT NULL, phone VARCHAR(40) NOT NULL, email VARCHAR(150), item_id INT, item_name VARCHAR(250), date_from DATE, date_to DATE, time_slot VARCHAR(40), guests INT DEFAULT 1, rooms INT DEFAULT 0, nights INT DEFAULT 0, amount INT DEFAULT 0, tax INT DEFAULT 0, status VARCHAR(30) DEFAULT 'New', notes TEXT, admin_notes TEXT, created_at $ts)$tail",
    ];
    foreach ($t as $sql) { $pdo->exec($sql); }
}

jm_install_schema($pdo, $dbType);
// Visit statistics: indexes (created once; ignored if they already exist)
try { $pdo->query("SELECT 1 FROM jm_hits WHERE ts > 0 LIMIT 1"); if (!is_file(__DIR__ . '/../data/.hits_idx')) {
    foreach (['CREATE INDEX jm_hits_ts ON jm_hits (ts)', 'CREATE INDEX jm_hits_d ON jm_hits (d)', 'CREATE INDEX jm_hits_ev ON jm_hits (ev)'] as $__ix) { try { $pdo->exec($__ix); } catch (Throwable $__e) {} }
    @file_put_contents(__DIR__ . '/../data/.hits_idx', '1'); } } catch (Throwable $e) {}
// Older databases: add the route geometry column
try { $pdo->query('SELECT geom FROM jm_routes LIMIT 1'); } catch (Throwable $e) { try { $pdo->exec('ALTER TABLE jm_routes ADD COLUMN geom TEXT'); } catch (Throwable $e2) {} }

// Older databases: admin accounts get an email address (used for password reset)
try { $pdo->query('SELECT email FROM jm_admins LIMIT 1'); } catch (Throwable $e) { try { $pdo->exec('ALTER TABLE jm_admins ADD COLUMN email VARCHAR(190)'); } catch (Throwable $e2) {} }
try { $pdo->exec("UPDATE jm_admins SET email = 'info@jawaimumal.com' WHERE (email IS NULL OR email = '') AND id = (SELECT MIN(id) FROM (SELECT id FROM jm_admins) t)"); } catch (Throwable $e) {}

// Admin login: never a known password. Uses DEFAULT_ADMIN_PASS from config.local.php, otherwise a random one saved to data/first-login.txt
function jm_random_password(): string { $c = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $p = ''; for ($i = 0; $i < 14; $i++) $p .= $c[random_int(0, strlen($c) - 1)]; return $p; }
function jm_set_admin_password(PDO $pdo, string $pw, bool $announce): void {
    $id = (int)$pdo->query('SELECT MIN(id) FROM jm_admins')->fetchColumn();
    $pdo->prepare('UPDATE jm_admins SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
    if ($announce) {
        $u = $pdo->query('SELECT username FROM jm_admins WHERE id = ' . $id)->fetchColumn();
        @file_put_contents(__DIR__ . '/../data/first-login.txt', "Jawai Mumal admin login\nAddress : /admin-jm/login.php\nUsername: $u\nPassword: $pw\n\nSign in, change the password under My account, then DELETE this file.\n");
    }
}
if ((int)$pdo->query('SELECT COUNT(*) FROM jm_admins')->fetchColumn() === 0) {
    $pdo->prepare('INSERT INTO jm_admins (username, password_hash, full_name) VALUES (?,?,?)')->execute([DEFAULT_ADMIN_USER, 'x', 'Site Admin']);
    if (defined('DEFAULT_ADMIN_PASS') && DEFAULT_ADMIN_PASS !== '') jm_set_admin_password($pdo, DEFAULT_ADMIN_PASS, false); else jm_set_admin_password($pdo, jm_random_password(), true);
}
// A password set in config.local.php is (re)applied whenever you change it there
if (defined('DEFAULT_ADMIN_PASS') && DEFAULT_ADMIN_PASS !== '') {
    $fp = hash('sha256', 'jm-admin|' . DEFAULT_ADMIN_PASS);
    if (get_setting_raw('admin_pw_fp') !== $fp) { jm_set_admin_password($pdo, DEFAULT_ADMIN_PASS, false); set_setting('admin_pw_fp', $fp); @unlink(__DIR__ . '/../data/first-login.txt'); }
}
// Safety net for databases that were created with the old public default password
foreach ($pdo->query('SELECT id, password_hash FROM jm_admins')->fetchAll() as $__a) {
    if (password_verify('admin123', $__a['password_hash'])) {
        $np = (defined('DEFAULT_ADMIN_PASS') && DEFAULT_ADMIN_PASS !== '') ? DEFAULT_ADMIN_PASS : jm_random_password();
        $pdo->prepare('UPDATE jm_admins SET password_hash = ? WHERE id = ?')->execute([password_hash($np, PASSWORD_DEFAULT), $__a['id']]);
        if (!defined('DEFAULT_ADMIN_PASS') || DEFAULT_ADMIN_PASS === '') @file_put_contents(__DIR__ . '/../data/first-login.txt', "Jawai Mumal admin login\nAddress : /admin-jm/login.php\nUsername: admin\nPassword: $np\n\nSign in, change the password under My account, then DELETE this file.\n");
    }
}

// First run: seed demo content
if ((int)$pdo->query('SELECT COUNT(*) FROM jm_rooms')->fetchColumn() === 0 && !get_setting_raw('seeded')) {
    require __DIR__ . '/seed.php';
    jm_seed($pdo);
    set_setting('seeded', '1');
}

// Hero slides are seeded once (also for databases created before slides existed)
if (!get_setting_raw('slides_seeded')) {
    if ((int)$pdo->query('SELECT COUNT(*) FROM jm_slides')->fetchColumn() === 0) {
        require_once __DIR__ . '/seed.php';
        jm_seed_slides($pdo);
    }
    set_setting('slides_seeded', '1');
}

// Travel routes (distance cards) are seeded once, also for databases created earlier
if (!get_setting_raw('routes_seeded')) {
    if ((int)$pdo->query('SELECT COUNT(*) FROM jm_routes')->fetchColumn() === 0) {
        require_once __DIR__ . '/seed.php';
        jm_seed_routes($pdo);
    }
    set_setting('routes_seeded', '1');
}

// The site only takes plain text parameters: drop array-style input (?x[]=1) so it can never cause type errors.
if (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/' . ADMIN_DIR . '/') === false) {   // (admin forms legitimately post arrays)
    foreach ($_GET as $k => $v) if (is_array($v)) unset($_GET[$k]);
    foreach ($_POST as $k => $v) if (is_array($v)) unset($_POST[$k]);
}
if (PHP_SAPI !== 'cli' && !headers_sent()) {   // basic security headers (also set in .htaccess)
    header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: SAMEORIGIN'); header('Referrer-Policy: strict-origin-when-cross-origin');
}
require_once __DIR__ . '/updater.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/track.php';
require_once __DIR__ . '/crm.php';
function jm_mark_spam_v1(): void { if (get_setting_raw('spam_v1') === '1') return; try { foreach (rows("SELECT id, guest_name, email, notes FROM jm_bookings WHERE status = 'New'") as $b) if (booking_looks_spam((string)$b['guest_name'], (string)$b['email'], (string)$b['notes'])) q("UPDATE jm_bookings SET status = 'Spam' WHERE id = ?", [(int)$b['id']]); set_setting('spam_v1', '1'); } catch (Throwable $e) {} }
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/validate.php';

/** One-off clean-up: stock photos that did not belong to Jawai were replaced; point old references at the related photos. */
function jm_migrate_images(): void {
    if (get_setting_raw('img_remap_v1') === '1') return;
    $map = ['hero-savanna' => 'hills-green', 'safari-sunset' => 'leopard-log', 'culture-hawamahal' => 'hills-terrace', 'culture-fort' => 'hills-green',
            'resort-night' => 'hotel-front', 'villa-pool' => 'hotel-day', 'resort-deck' => 'hotel-front', 'dining-hall' => 'food-bowls', 'dining-fine' => 'food-thali'];
    $tables = ['jm_settings', 'jm_rooms', 'jm_menu', 'jm_safaris', 'jm_attractions', 'jm_gallery', 'jm_testimonials', 'jm_slides', 'jm_routes'];
    foreach ($tables as $t) {
        try {
            $cols = [];
            if (db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') { foreach (rows("PRAGMA table_info($t)") as $c) if (stripos($c['type'], 'INT') === false) $cols[] = $c['name']; }
            else { foreach (rows("SHOW COLUMNS FROM $t") as $c) if (preg_match('/char|text/i', $c['Type'])) $cols[] = $c['Field']; }
            foreach ($cols as $c) foreach ($map as $a => $b)
                q("UPDATE $t SET `$c` = REPLACE(`$c`, ?, ?) WHERE `$c` LIKE ?", ["assets/images/$a.jpg", "assets/images/$b.jpg", "%assets/images/$a.jpg%"]);
        } catch (Throwable $e) { /* table or column not present: ignore */ }
    }
    try { q("UPDATE jm_settings SET svalue = 'Reservations' WHERE skey IN ('owner1_role','owner2_role') AND svalue = 'Owner'"); } catch (Throwable $e) {}
    set_setting('img_remap_v1', '1');
}
/** v2: no generic stock landscapes – only real hotel photos, the leopard and the food. Other places show the emblem until real photos are uploaded. */
function jm_migrate_images_v2(): void {
    if (get_setting_raw('img_remap_v2') === '1') return;
    $gen = ['assets/images/hills-green.jpg', 'assets/images/hills-terrace.jpg'];
    try {
        q("UPDATE jm_slides SET image = ? WHERE image IN (?, ?)", array_merge(['assets/images/hotel-front.jpg'], $gen));
        q("DELETE FROM jm_gallery WHERE image IN (?, ?)", $gen);
        q("UPDATE jm_safaris SET image = ? WHERE slug = ?", ['assets/images/jawai-leopard-walk.jpg', 'wildlife-photography-safari']);
        foreach (['jm_safaris', 'jm_attractions', 'jm_blog', 'jm_rooms', 'jm_menu'] as $t) q("UPDATE $t SET image = '' WHERE image IN (?, ?)", $gen);
        foreach (['best-time-to-visit-jawai' => 'assets/images/hotel-day.jpg', 'how-to-reach-jawai-from-udaipur-jodhpur-jaipur' => 'assets/images/hotel-front.jpg', 'romantic-getaway-jawai-couples-honeymoon' => 'assets/images/hotel-front.jpg', 'jawai-wildlife-photography-tips' => 'assets/images/jawai-leopard-walk.jpg'] as $sl => $im) q("UPDATE jm_blog SET image = ? WHERE slug = ? AND (image = '' OR image IS NULL)", [$im, $sl]);
        q("UPDATE jm_gallery SET title = 'Rajasthani bowls' WHERE title = 'Restaurant hall'");
    } catch (Throwable $e) { /* optional tables may not exist */ }
    set_setting('img_remap_v2', '1');
}
/** v4: real Jawai-area photos (Wikimedia Commons, credited in the footer) replace the zoo leopard, European rooms and stock food. */
function jm_migrate_images_v4(): void {
    if (get_setting_raw('img_remap_v4') === '1') return;
    $map = ['leopard-log' => 'jawai-leopard-walk', 'food-thali' => 'food-thali-rajasthan', 'food-bowls' => 'food-dal-baati-churma', 'food-paneer' => 'food-thali-rajasthan',
            'room-modern' => 'hotel-day', 'room-bed' => 'hotel-front', 'room-heritage' => 'hotel-day', 'room-desert-suite' => 'hotel-front'];
    foreach (['jm_settings', 'jm_rooms', 'jm_menu', 'jm_safaris', 'jm_attractions', 'jm_gallery', 'jm_testimonials', 'jm_slides', 'jm_routes', 'jm_blog'] as $t) {
        try {
            $cols = [];
            if (db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') { foreach (rows("PRAGMA table_info($t)") as $c) if (stripos($c['type'], 'INT') === false) $cols[] = $c['name']; }
            else { foreach (rows("SHOW COLUMNS FROM $t") as $c) if (preg_match('/char|text/i', $c['Type'])) $cols[] = $c['Field']; }
            foreach ($cols as $c) { if ($t === 'jm_blog' && !in_array($c, ['image'], true)) continue; foreach ($map as $a => $b)
                q("UPDATE $t SET `$c` = REPLACE(`$c`, ?, ?) WHERE `$c` LIKE ?", ["assets/images/$a.jpg", "assets/images/$b.jpg", "%assets/images/$a.jpg%"]); }
        } catch (Throwable $e) { /* table or column not present: ignore */ }
    }
    $att = ['Jawai Bandh Leopard Conservation Reserve' => 'jawai-leopard-padma', 'Jawai Dam (Jawai Bandh)' => 'jawai-hills-view', 'Rabari Villages' => 'jawai-rabari', 'Granite Hill Sunrise & Sunset Points' => 'jawai-bandh'];
    foreach ($att as $n => $im) { try { q("UPDATE jm_attractions SET image = ? WHERE name = ? AND (image IS NULL OR image = '')", ["assets/images/$im.jpg", $n]); } catch (Throwable $e) {} }
    $blog = ['best-time-to-visit-jawai' => 'jawai-hills-view', 'how-to-reach-jawai-from-udaipur-jodhpur-jaipur' => 'jawai-bandh', 'jawai-3-day-itinerary-safari-kumbhalgarh-ranakpur' => 'jawai-rabari', 'jawai-wildlife-photography-tips' => 'jawai-leopard-padma', 'jawai-safari-rules-etiquette-responsible-travel' => 'jawai-leopard-temple'];
    foreach ($blog as $slug => $im) { try { q("UPDATE jm_blog SET image = ? WHERE slug = ?", ["assets/images/$im.jpg", $slug]); } catch (Throwable $e) {} }
    try {
        $has = (int)val("SELECT COUNT(*) FROM jm_gallery WHERE image = ?", ['assets/images/jawai-rabari.jpg']);
        if (!$has) { $n = (int)val("SELECT COALESCE(MAX(sort_order),0) FROM jm_gallery");
            foreach ([['Rabari herder at Jawai', 'Safari', 'jawai-rabari'], ['Jawai Dam and granite hills', 'Safari', 'jawai-hills-view'], ['Leopard and safari jeep', 'Safari', 'jawai-leopard-padma'], ['Greater flamingo, Jawai', 'Safari', 'jawai-flamingo'], ['Village life, Bera', 'Safari', 'jawai-village-hut']] as $g)
                q("INSERT INTO jm_gallery (title,category,image,sort_order) VALUES (?,?,?,?)", [$g[0], $g[1], "assets/images/$g[2].jpg", ++$n]); }
    } catch (Throwable $e) {}
    set_setting('img_remap_v4', '1');
}
/** v5: proper room photos for the three room types. */
function jm_migrate_rooms_v5(): void {
    if (get_setting_raw('rooms_v5') === '1') return;
    $m = ['premium-room' => ['room-premium', ''], 'deluxe-room' => ['room-deluxe', ''], 'super-deluxe-room' => ['room-suite', '']];
    foreach ($m as $slug => $im) { try { q("UPDATE jm_rooms SET image = ?, gallery = ? WHERE slug = ?", ["assets/images/{$im[0]}.jpg", $im[1], $slug]); } catch (Throwable $e) {} }
    set_setting('rooms_v5', '1');
}
/** v6: one distinct real photo per place across the site; gallery rebuilt with many Jawai photos. Admin uploads are never touched. */
function jm_migrate_images_v6(): void {
    if (get_setting_raw('img_remap_v6') === '1') return;
    $I = 'assets/images/';
    foreach ([['classic-leopard-tracking-safari', 'jawai-leopard-stride'], ['jawai-dam-wetland-birding-drive', 'jawai-lake-birds'], ['private-4x4-expedition', 'jawai-leopard-rest'], ['wildlife-photography-safari', 'jawai-leopard-watch'], ['rabari-village-culture-visit', 'jawai-rabari-man']] as $r) { try { q("UPDATE jm_safaris SET image = ? WHERE slug = ?", [$I . $r[1] . '.jpg', $r[0]]); } catch (Throwable $e) {} }
    foreach ([['Jawai Leopard Hills', 'jawai-leopard-boulder'], ['Jawai Bandh Leopard Conservation Reserve', 'jawai-jackal-sit'], ['Jawai Dam (Jawai Bandh)', 'jawai-hills-view'], ['Rabari Villages', 'jawai-women-bangles'], ['Village Food & Chai Stops', 'food-ker-sangri'], ['Granite Hill Sunrise & Sunset Points', 'jawai-granite-plain'], ['Stargazing & Campfire', 'jawai-leopard-sunset'], ['Ranakpur Jain Temples', 'place-ranakpur'], ['Kumbhalgarh Fort', 'place-kumbhalgarh'], ['Mount Abu', 'place-mount-abu'], ['Udaipur, City of Lakes', 'place-udaipur'], ['Jodhpur, Mehrangarh Fort', 'place-jodhpur']] as $r) { try { q("UPDATE jm_attractions SET image = ? WHERE name = ?", [$I . $r[1] . '.jpg', $r[0]]); } catch (Throwable $e) {} }
    foreach ([['jawai-leopard-safari-complete-guide', 'jawai-leopard-walk'], ['best-time-to-visit-jawai', 'jawai-bandh'], ['how-to-reach-jawai-from-udaipur-jodhpur-jaipur', 'jawai-bullock-cart'], ['where-to-stay-in-jawai-bera-hotels-camps', 'hotel-front'], ['jawai-3-day-itinerary-safari-kumbhalgarh-ranakpur', 'place-kumbhalgarh'], ['jawai-vs-ranthambore-which-safari', 'jawai-leopard-boulder'], ['jawai-safari-cost-booking-what-is-included', 'jawai-leopard-portrait'], ['jawai-wildlife-photography-tips', 'jawai-leopard-padma'], ['rajasthani-vegetarian-food-to-eat-in-jawai', 'food-thali-rajasthan'], ['jawai-with-kids-family-travel-tips', 'jawai-squirrel-chai'], ['romantic-getaway-jawai-couples-honeymoon', 'jawai-leopard-sunset'], ['jawai-safari-rules-etiquette-responsible-travel', 'jawai-leopard-temple'], ['private-parties-events-celebrations-in-jawai-bera', 'jawai-village-celebration']] as $r) { try { q("UPDATE jm_blog SET image = ? WHERE slug = ?", [$I . $r[1] . '.jpg', $r[0]]); } catch (Throwable $e) {} }
    foreach ([['Jawai Village Thali', 'food-thali-rajasthan'], ['Dal Baati Churma', 'food-dal-baati-churma'], ['Ker Sangri', 'food-ker-sangri'], ['Gatte ki Sabzi', 'food-gatte'], ['Bajra Roti%', 'food-bajra-dal'], ['Pyaaz Kachori', 'food-kachori']] as $r) { try { q("UPDATE jm_menu SET image = ? WHERE name LIKE ?", [$I . $r[1] . '.jpg', $r[0]]); } catch (Throwable $e) {} }
    try {
        q("UPDATE jm_menu SET image = '' WHERE name = 'Paneer Tikka' AND image LIKE 'assets/images/%'");
        q("DELETE FROM jm_gallery WHERE image LIKE 'assets/images/%'");
        $n = 0;
        foreach ([['Leopard "Padma" near a jeep', 'Safari', 'jawai-leopard-padma'], ['Bajra roti with dal', 'Dining', 'food-bajra-dal'], ['Rabari herder', 'People', 'jawai-rabari-man'], ['Indian peafowl', 'Wildlife', 'jawai-peafowl'], ['Golden jackal on the run', 'Wildlife', 'jawai-jackal-run'], ['Village elder', 'People', 'jawai-elder'], ['Jawai Mumal, Bera', 'Hotel', 'hotel-day'], ['Leopard crossing the granite rocks', 'Safari', 'jawai-leopard-walk'], ['Rajasthani thali', 'Dining', 'food-thali-rajasthan'], ['Jawai Dam and hills', 'Landscape', 'jawai-hills-view'], ['Premium room', 'Rooms', 'room-premium'], ['Jawai Mumal at dusk', 'Hotel', 'hotel-front'], ['Leopard on a boulder', 'Safari', 'jawai-leopard-boulder'], ['Dal baati churma', 'Dining', 'food-dal-baati-churma'], ['Jawai Bandh reservoir', 'Landscape', 'jawai-bandh'], ['Deluxe room', 'Rooms', 'room-deluxe'], ['Leopard at sunset', 'Safari', 'jawai-leopard-sunset'], ['Leopard keeping watch', 'Safari', 'jawai-leopard-watch'], ['Leopard portrait', 'Safari', 'jawai-leopard-portrait'], ['Leopard on the move', 'Safari', 'jawai-leopard-stride'], ['Leopard at rest', 'Safari', 'jawai-leopard-rest'], ['Leopard on a rock', 'Safari', 'jawai-leopard-rock'], ['Leopard and priest', 'Safari', 'jawai-leopard-temple'], ['Golden jackal', 'Wildlife', 'jawai-jackal-sit'], ['Palm squirrel at tea time', 'Wildlife', 'jawai-squirrel-chai'], ['Greater flamingo', 'Wildlife', 'jawai-flamingo'], ['Granite plain', 'Landscape', 'jawai-granite-plain'], ['Granite hill', 'Landscape', 'jawai-granite-hill'], ['Boulders of Jawai', 'Landscape', 'jawai-boulders'], ['Rabari herder and flock', 'People', 'jawai-rabari'], ['Women of Jawai', 'People', 'jawai-women-bangles'], ['Bullock cart', 'People', 'jawai-bullock-cart'], ['Village hut', 'People', 'jawai-village-hut'], ['Wedding guests', 'People', 'jawai-village-celebration'], ['Gatte ki sabzi', 'Dining', 'food-gatte'], ['Pyaaz kachori', 'Dining', 'food-kachori'], ['Ghevar', 'Dining', 'food-ghevar'], ['Ker sangri', 'Dining', 'food-ker-sangri'], ['Suite bedroom', 'Rooms', 'room-suite'], ['Ranakpur Jain temple', 'Heritage', 'place-ranakpur'], ['Kumbhalgarh Fort', 'Heritage', 'place-kumbhalgarh'], ['Nakki Lake, Mount Abu', 'Heritage', 'place-mount-abu'], ['City Palace, Udaipur', 'Heritage', 'place-udaipur'], ['Mehrangarh Fort, Jodhpur', 'Heritage', 'place-jodhpur']] as $g) q("INSERT INTO jm_gallery (title,category,image,sort_order) VALUES (?,?,?,?)", [$g[0], $g[1], $I . $g[2] . '.jpg', ++$n]);
    } catch (Throwable $e) {}
    set_setting('img_remap_v6', '1');
}
/** v3: safari and table rates are no longer published (enquiry only). Update the one article that mentioned them. */
function jm_migrate_pricing_v3(): void {
    if (get_setting_raw('pricing_v3') === '1') return;
    try {
        $rep = ['Prices change with the season, so we avoid quoting numbers that go out of date.' => 'Safari rates depend on the season, the group size and the kind of drive, so we share them on enquiry rather than print numbers that go out of date.',
                'See the live prices and timings on our <a href="{{safari}}">safari page</a>.' => 'See the timings and what each drive covers on our <a href="{{safari}}">safari page</a>, then ask for the current rate.',
                'We confirm availability and the final rate on WhatsApp.' => 'We confirm availability and share the rate on WhatsApp.'];
        foreach ($rep as $a => $b) q("UPDATE jm_blog SET body = REPLACE(body, ?, ?) WHERE slug = ?", [$a, $b, 'jawai-safari-cost-booking-what-is-included']);
    } catch (Throwable $e) {}
    set_setting('pricing_v3', '1');
}
/** v5: separate banner slides for phones and for computers / big screens. */
function jm_migrate_slides_device(): void {
    try { q('SELECT image_mobile FROM jm_slides LIMIT 1'); } catch (Throwable $e) { try { q('ALTER TABLE jm_slides ADD COLUMN image_mobile VARCHAR(500)'); } catch (Throwable $e2) {} }
    try { q('SELECT device FROM jm_slides LIMIT 1'); }
    catch (Throwable $e) { try { q("ALTER TABLE jm_slides ADD COLUMN device VARCHAR(10) DEFAULT 'both'"); } catch (Throwable $e2) {} }
    try { q("UPDATE jm_slides SET device = 'both' WHERE device IS NULL OR device = ''"); } catch (Throwable $e) {}
}
jm_migrate_slides_device();
jm_migrate_images();
jm_migrate_images_v2();
/** v4: calmer copy. Replace spaced em dashes in saved content with commas. */
function jm_migrate_copy_v4(): void {
    if (get_setting_raw('copy_v4') === '1') return;
    $tables = ['jm_settings' => ['svalue'], 'jm_rooms' => ['tagline', 'description'], 'jm_menu' => ['description'], 'jm_safaris' => ['description', 'highlights'], 'jm_attractions' => ['description'], 'jm_faqs' => ['question', 'answer'], 'jm_slides' => ['text', 'title'], 'jm_blog' => ['body', 'excerpt', 'meta_description']];
    foreach ($tables as $t => $cols) foreach ($cols as $c) {
        try { q("UPDATE $t SET $c = REPLACE($c, ?, ?) WHERE $c LIKE ?", [' — ', ', ', '% — %']); } catch (Throwable $e) {}
    }
    set_setting('copy_v4', '1');
}
jm_migrate_pricing_v3();
jm_migrate_images_v4();
jm_migrate_rooms_v5();
jm_migrate_images_v6();
/** v6: one room type, the Premium Room (rate starts from the price and varies by season). */
function jm_migrate_single_room(): void {
    if (get_setting_raw('single_room_v6') === '1') return;
    try {
        $std = row("SELECT * FROM jm_rooms WHERE slug = 'standard-room'");
        if ($std && $std['name'] === 'Standard Room') {
            q("UPDATE jm_rooms SET slug='premium-room', name='Premium Room', category='Premium', tagline=?, description=?, image=?, featured=1, sort_order=1 WHERE id=?",
              ['Calm, bright and made for easy stays', 'Our one room type: a comfortable air-conditioned Premium Room with a king bed, soft lighting and a quiet work corner, a good base for travellers and couples exploring Jawai. Rates start from the price shown and vary with the season; we confirm the exact rate for your dates on WhatsApp.', 'assets/images/hotel-day.jpg', $std['id']]);
        }
        foreach (['deluxe-room' => 'Deluxe Room', 'heritage-suite' => 'Heritage Suite', 'granite-hill-room' => 'Granite Hill Room', 'family-room' => 'Family Room', 'terrace-suite' => 'Terrace Suite'] as $sl => $nm)
            q("UPDATE jm_rooms SET status='hidden', featured=0 WHERE slug = ? AND name = ?", [$sl, $nm]);
        q("UPDATE jm_gallery SET title='Premium Room' WHERE title IN ('Heritage suite','Granite Hill Room','Terrace Suite','Deluxe Room')");
    } catch (Throwable $e) {}
    set_setting('single_room_v6', '1');
}
jm_migrate_copy_v4();
/** v7: room types Premium (from 2500), Deluxe 3000, Super Deluxe 3500. */
function jm_migrate_room_types_v7(): void {
    if (get_setting_raw('room_types_v7') === '1') return;
    try {
        $am = "Air conditioning\nFree Wi-Fi\nHot water 24 hours\nTea & coffee maker\nWork desk\nDaily housekeeping";
        q("UPDATE jm_rooms SET description = ?, featured = 1, sort_order = 1 WHERE slug = 'premium-room' AND description LIKE ?", ['A comfortable air-conditioned room with a king bed, soft lighting and a quiet work corner. Our starting rate; rates vary with the season and we confirm the exact rate for your dates on WhatsApp.', 'Our one room type%']);
        $def = [
            ['deluxe-room', 'Deluxe Room', 'Deluxe', 'A little more space to spread out', 3000, '280 sq ft', '2 adults + 1 child', '1 King bed', 'Garden side', 'assets/images/hotel-front.jpg', 'assets/images/hotel-day.jpg', 'A roomier air-conditioned room with a king bed, sitting corner and good natural light, a relaxed base for a few days around Jawai.', 6, 1, 2],
            ['super-deluxe-room', 'Super Deluxe Room', 'Super Deluxe', 'Our most spacious double room', 3500, '320 sq ft', '2 adults + 2 children', '1 King bed + sofa', 'Hill side', 'assets/images/hotel-day.jpg', 'assets/images/hotel-front.jpg', 'Our most spacious double room, with a king bed, sofa seating and a large window, good for longer stays and small families.', 4, 1, 3],
        ];
        foreach ($def as $r) {
            $ex = row('SELECT * FROM jm_rooms WHERE slug = ?', [$r[0]]);
            if (!$ex) {
                q("INSERT INTO jm_rooms (slug,name,category,tagline,price,size,capacity,beds,view_type,image,gallery,description,amenities,inventory,featured,status,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", [$r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6], $r[7], $r[8], $r[9], $r[10], $r[11], $am, $r[12], $r[13], 'active', $r[14]]);
            } elseif ($ex['status'] === 'hidden' && $ex['name'] === $r[1]) {   // the old hidden demo room: bring it back with the new rate
                q("UPDATE jm_rooms SET status='active', price=?, category=?, tagline=?, description=?, featured=?, sort_order=? WHERE id=?", [$r[4], $r[2], $r[3], $r[11], $r[13], $r[14], $ex['id']]);
            }
        }
    } catch (Throwable $e) {}
    set_setting('room_types_v7', '1');
}
jm_migrate_single_room();
/** v8: the Family Room is removed. */
function jm_migrate_remove_family_v8(): void {
    if (get_setting_raw('family_v8') === '1') return;
    try { q("DELETE FROM jm_rooms WHERE slug = 'family-room' AND name = 'Family Room'"); } catch (Throwable $e) {}
    set_setting('family_v8', '1');
}
jm_migrate_room_types_v7();
/** v10: Nilesh Singh Chouhan's number (also the main WhatsApp Business number) changed to +91 83066 39203. Only replaces the old number; any other value typed in Admin is kept. */
function jm_migrate_phone_v10(): void {
    if (get_setting_raw('phone_v10') === '1') return;
    try {
        q("UPDATE jm_settings SET svalue = ? WHERE skey = 'owner1_phone' AND REPLACE(REPLACE(svalue, ' ', ''), '-', '') IN ('+916367968353', '6367968353', '916367968353')", ['+91 83066 39203']);
        q("UPDATE jm_settings SET svalue = ? WHERE skey = 'whatsapp' AND REPLACE(REPLACE(REPLACE(svalue, ' ', ''), '+', ''), '-', '') IN ('916367968353', '6367968353')", ['918306639203']);
    } catch (Throwable $e) {}
    set_setting('phone_v10', '1');
}
/** v13: the restaurant menu is replaced once by the printed menu card (all previous dishes are removed; edit freely in Admin afterwards). */
function jm_migrate_menu_v13(): void {
    if (get_setting_raw('menu_v13') === '1') return;
    try {
        require_once __DIR__ . '/seed_menu.php';
        db()->beginTransaction();
        q('DELETE FROM jm_menu');
        jm_menu_insert_card();
        db()->commit();
        set_setting('menu_v13', '1');
    } catch (Throwable $e) { try { db()->rollBack(); } catch (Throwable $e2) {} }
}
/** v14: wording follows the new menu card (no Rajasthani village dishes claimed). Only replaces the old default wording; text typed in Admin is kept. */
function jm_migrate_menu_copy_v14(): void {
    if (get_setting_raw('menu_copy_v14') === '1') return;
    try {
        $set = [
            'meta_description' => ['pure-vegetarian Rajasthani restaurant and leopard safaris', 'pure-vegetarian restaurant and leopard safaris'],
            'facilities' => ['Pure-veg Rajasthani village food, tandoor dishes and café', 'Pure-veg breakfast, curries, Chinese and café'],
        ];
        foreach ($set as $k => $r) q("UPDATE jm_settings SET svalue = REPLACE(svalue, ?, ?) WHERE skey = ?", [$r[0], $r[1], $k]);
        q("UPDATE jm_slides SET eyebrow = 'From our kitchen', title = 'Fresh vegetarian food in Bera', text = 'Tea, breakfast, Chinese, rice, rotis and paneer and vegetable curries, a 100% vegetarian kitchen.' WHERE title = 'Rajasthani food, the village way'");
        q("UPDATE jm_faqs SET answer = REPLACE(answer, 'with Rajasthani village food, tandoor dishes and a café', 'with breakfast, Chinese, rice, rotis, vegetable and paneer curries and a café') WHERE answer LIKE '%Rajasthani village food, tandoor dishes%'");
        q("UPDATE jm_slides SET text = REPLACE(text, 'pure-vegetarian Rajasthani kitchen', 'pure-vegetarian kitchen') WHERE text LIKE '%Rajasthani kitchen%'");
        $rep = [
            ['Our restaurant is pure vegetarian and cooks Rajasthani village food alongside tandoor and everyday favourites.', 'Our restaurant is pure vegetarian, with breakfast, Chinese, rice, rotis and a wide range of vegetable and paneer curries.'],
            ['Our kitchen is 100% vegetarian and cooks Rajasthani village food.', 'Our kitchen is 100% vegetarian and cooks fresh to order.'],
            ['Our restaurant serves a pure-vegetarian menu with village and tandoor dishes.', 'Our restaurant serves a pure-vegetarian menu of breakfast, curries, rice and rotis.'],
            ['with Rajasthani village food, tandoor dishes and a café menu', 'with breakfast, Chinese, rice, rotis, vegetable and paneer curries and a café menu'],
            ['with Rajasthani village food and tandoor dishes', 'with breakfast, Chinese, rice, rotis and vegetable and paneer curries'],
            ['and cooks Rajasthani village food. See the', 'and cooks fresh to order. See the'],
        ];
        foreach ($rep as $r) q("UPDATE jm_blog SET body = REPLACE(body, ?, ?) WHERE body LIKE ?", [$r[0], $r[1], '%' . $r[0] . '%']);
        // the "what to order" article described dishes that are not on the menu: rebuild it from the updated text
        require_once __DIR__ . '/seed_blog_lib.php'; require_once __DIR__ . '/seed_blog6.php';
        $specs = jm_blog_specs_6(); $slug = 'what-to-order-at-a-vegetarian-restaurant-in-bera';
        $pool = ['jawai-leopard-walk', 'jawai-leopard-padma', 'jawai-leopard-rock', 'jawai-leopard-watch', 'jawai-leopard-stride', 'jawai-leopard-boulder', 'jawai-bandh', 'jawai-hills-view', 'jawai-granite-hill', 'jawai-lake-birds', 'jawai-rabari', 'jawai-village-hut', 'jawai-flamingo', 'jawai-peafowl', 'jawai-leopard-sunset'];
        foreach ($specs as $k => $sp) if ($sp[0] === $slug) {
            $r = jm_blog_build([$sp], 90 + $k, $pool)[0];
            if (val('SELECT COUNT(*) FROM jm_blog WHERE slug = ?', [$slug])) q('UPDATE jm_blog SET title=?, excerpt=?, meta_title=?, meta_description=?, keywords=?, body=? WHERE slug=?', [$r[1], $r[5], $r[6], $r[7], $r[8], $r[9], $slug]);
        }
    } catch (Throwable $e) {}
    set_setting('menu_copy_v14', '1');
}
/** v15: five room types with the hotel's own photos and what each rate includes (tea, breakfast, dinner, water). */
function jm_migrate_rooms_v15(): void {
    try { q('SELECT inclusions FROM jm_rooms LIMIT 1'); } catch (Throwable $e) { try { q('ALTER TABLE jm_rooms ADD COLUMN inclusions TEXT'); } catch (Throwable $e2) {} }
    if (get_setting_raw('rooms_v15') === '1') return;
    try {
        require_once __DIR__ . '/seed_rooms.php';
        jm_rooms_apply();
        set_setting('rooms_v15', '1');
    } catch (Throwable $e) {}
}
/** v16: the rooms are air-conditioned and have Wi-Fi (confirmed by the hotel). Adds both to the five room types once. */
function jm_migrate_rooms_ac_wifi_v16(): void {
    if (get_setting_raw('rooms_acwifi_v16') === '1') return;
    try {
        foreach (rows("SELECT id, amenities FROM jm_rooms WHERE slug IN ('premium-room','deluxe-room','super-deluxe-room','executive-room','signature-room')") as $r) {
            $a = (string)$r['amenities']; $add = '';
            if (stripos($a, 'air condition') === false) $add .= "Air conditioning\n";
            if (stripos($a, 'wi-fi') === false && stripos($a, 'wifi') === false) $add .= "Wi-Fi\n";
            if ($add !== '') q('UPDATE jm_rooms SET amenities = ? WHERE id = ?', [$add . $a, (int)$r['id']]);
        }
    } catch (Throwable $e) {}
    set_setting('rooms_acwifi_v16', '1');
}
/** v17: weaker room photos removed (blurred, tilted, lens flare, duplicates). Takes them out of the rooms and the gallery; anything added in Admin is kept. */
function jm_migrate_room_photos_v17(): void {
    if (get_setting_raw('room_photos_v17') === '1') return;
    try {
        $drop = ['premium-room' => [2, 5, 6, 7], 'deluxe-room' => [2, 3, 7], 'super-deluxe-room' => [2, 4, 5, 7], 'executive-room' => [2, 6, 7], 'signature-room' => [2, 5, 6, 7]];
        foreach ($drop as $slug => $nums) {
            $bad = array_map(fn($n) => "assets/images/rooms/$slug-$n.jpg", $nums);
            foreach (rows('SELECT id, gallery FROM jm_rooms WHERE slug = ?', [$slug]) as $r) {
                q('UPDATE jm_rooms SET gallery = ? WHERE id = ?', [implode("\n", array_values(array_diff(lines((string)$r['gallery']), $bad))), (int)$r['id']]);
            }
            foreach ($bad as $b) q('DELETE FROM jm_gallery WHERE image = ?', [$b]);
        }
        set_setting('room_photos_v17', '1');
    } catch (Throwable $e) {}
}
/** v18: second contact number changed from 95113 09522 to +91 91664 59545. Only replaces the old number; any other value typed in Admin is kept. */
function jm_migrate_phone2_v18(): void {
    if (get_setting_raw('phone2_v18') === '1') return;
    try {
        q("UPDATE jm_settings SET svalue = ? WHERE REPLACE(REPLACE(REPLACE(svalue, ' ', ''), '+', ''), '-', '') IN ('919511309522', '9511309522') AND skey = 'owner2_phone'", ['+91 91664 59545']);
        q("UPDATE jm_settings SET svalue = ? WHERE skey = 'whatsapp' AND REPLACE(REPLACE(REPLACE(svalue, ' ', ''), '+', ''), '-', '') IN ('919511309522', '9511309522')", ['919166459545']);
        set_setting('phone2_v18', '1');
    } catch (Throwable $e) {}
}
/** v19: stay requests store how many rooms are needed; every room takes 2 guests (Admin > Site content > Booking rules). A capacity typed in Admin is kept. */
function jm_migrate_rooms_count_v19(): void {
    if (get_setting_raw('rooms_count_v19') === '1') return;
    try {
        try { q('SELECT rooms FROM jm_bookings LIMIT 1'); } catch (Throwable $e) { q('ALTER TABLE jm_bookings ADD COLUMN rooms INT DEFAULT 0'); }
        q("UPDATE jm_rooms SET capacity = ? WHERE capacity IS NULL OR capacity = ''", ['2 guests']);
        set_setting('rooms_count_v19', '1');
    } catch (Throwable $e) {}
}
/** v20: no upper limit on guests per booking any more. A limit can be set again in Admin > Site content > Booking rules. */
function jm_migrate_no_guest_limit_v20(): void {
    if (get_setting_raw('no_guest_limit_v20') === '1') return;
    try {
        if (get_setting_raw('max_guests') !== null) set_setting('max_guests', '0');
        set_setting('no_guest_limit_v20', '1');
    } catch (Throwable $e) {}
}
/** v9: safaris are private jeeps only. */
function jm_migrate_private_only_v9(): void {
    if (get_setting_raw('private_v9') === '1') return;
    try {
        q("UPDATE jm_safaris SET vehicle = REPLACE(vehicle, 'Open 4x4 jeep', 'Private open 4x4 jeep') WHERE vehicle LIKE 'Open 4x4 jeep%'");
        $sl = 'jawai-safari-cost-booking-what-is-included';
        $rep = ["<h2>Shared vs private</h2>\n<ul>\n<li><strong>Per-person (shared):</strong> you join other guests in an open jeep, usually up to six. The most affordable option.</li>\n<li><strong>Private jeep:</strong> the whole vehicle is yours. Best for families, couples, photographers and anyone who wants to set the pace.</li>\n</ul>" => "<h2>Private jeep only</h2>\n<p>Every safari we run is in a private open jeep: the whole vehicle is yours, with your own driver and tracker. It suits families, couples and photographers, and lets you set the pace, stop for photographs and take breaks when you need them.</p>",
                'depends on the season, the group size and the kind of drive' => 'depends on the season, the length of the drive and the kind of experience'];
        foreach ($rep as $a => $b) q("UPDATE jm_blog SET body = REPLACE(body, ?, ?) WHERE slug = ?", [$a, $b, $sl]);
        q("UPDATE jm_blog SET meta_title = 'Jawai Safari Cost & Booking Guide: Private Jeep', excerpt = 'How Jawai safaris work, what a private jeep includes and how to book without surprises.', meta_description = 'How much does a Jawai leopard safari cost? Private jeep safaris, what is included, how to book from Bera and tips to avoid surprises.' WHERE slug = ?", [$sl]);
    } catch (Throwable $e) {}
    set_setting('private_v9', '1');
}
jm_migrate_remove_family_v8();
jm_migrate_private_only_v9();
jm_migrate_phone_v10();
jm_migrate_menu_v13();
jm_migrate_menu_copy_v14();
jm_migrate_rooms_v15();
jm_migrate_rooms_ac_wifi_v16();
jm_migrate_room_photos_v17();
jm_migrate_phone2_v18();
jm_migrate_rooms_count_v19();
jm_migrate_no_guest_limit_v20();
if (get_setting_raw('blog_seeded') !== '1') { require_once __DIR__ . '/seed_blog.php'; jm_seed_blog(); }
if (get_setting_raw('blog_batches_v1') !== '1') { require_once __DIR__ . '/seed_blog_lib.php'; jm_seed_blog_batches(); }
jm_mark_spam_v1();
if (get_setting_raw('blog_batch6_v1') !== '1') { require_once __DIR__ . '/seed_blog_lib.php'; jm_seed_blog_batch6(); }
if (get_setting_raw('blog_ext1_v1') !== '1') { require_once __DIR__ . '/seed_blog_lib.php'; jm_blog_extend_v1(); }
if (get_setting_raw('blog_more_v1') !== '1' || get_setting_raw('blog_img_v7') !== '1') { require_once __DIR__ . '/seed_blog2.php'; jm_seed_blog_more(); jm_fix_blog_images(); }
upd_maybe_auto();   // live sync with GitHub (if enabled)
jm_gate();
