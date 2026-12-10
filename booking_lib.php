<?php
// Shared helpers for the booking pages
include_once 'db.php';
date_default_timezone_set('Asia/Manila');

const FIRST_HOUR = 8;    // 8 AM
const LAST_HOUR  = 21;   // 9 PM slot, ends 10 PM
const DAYS_SHOWN = 5;

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES); }

function isStaff() { return in_array($_SESSION['role'] ?? '', ['Admin', 'Staff'], true); }

// ----- AES-256-GCM for sensitive fields -----
// The key lives in its own file, never in the database. It is created on first use.
// Do NOT upload secret_key.php to GitHub. If it is lost, encrypted data cannot be read.
function encryptionKey() {
    $file = __DIR__ . '/secret_key.php';
    if (!file_exists($file)) {
        $f = @fopen($file, 'x');   // 'x' never overwrites an existing key
        if ($f) {
            fwrite($f, "<?php return '" . base64_encode(random_bytes(32)) . "';\n");
            fclose($f);
        }
    }
    if (!file_exists($file)) die("Cannot create the encryption key file.");
    return base64_decode(include $file);
}

function encryptField($plain) {
    $iv  = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', encryptionKey(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) die("Encryption failed.");
    return base64_encode($iv . $tag . $cipher);
}

function decryptField($stored) {
    $raw = base64_decode((string)$stored, true);
    if ($raw === false || strlen($raw) < 28) return '(unreadable)';
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', encryptionKey(), OPENSSL_RAW_DATA,
                             substr($raw, 0, 12), substr($raw, 12, 16));
    return $plain === false ? '(unreadable)' : $plain;
}

// ----- Time slots, stored as "18:00-19:00" -----
function slotValue($h) { return sprintf('%02d:00-%02d:00', $h, $h + 1); }
function hourLabel($h) { return date('g A', mktime($h, 0)); }
function rangeLabel($h) { return date('g A', mktime($h, 0)) . ' - ' . date('g A', mktime($h + 1, 0)); }
function slotStarted($date, $h) { return strtotime(sprintf('%s %02d:00:00', $date, $h)) <= time(); }

function navbar($active) {
    $role = $_SESSION['role'] ?? null; ?>
    <nav class="navbar">
        <a href="index.php" class="brand">Dinklage</a>
        <div class="nav-links">
            <a href="index.php" class="<?= $active == 'book' ? 'active' : '' ?>">Book a court</a>
            <a href="my_bookings.php" class="<?= $active == 'mine' ? 'active' : '' ?>">My bookings</a>
            <?php if ($role == 'Admin'): ?><a href="audit_log.php" class="<?= $active == 'audit' ? 'active' : '' ?>">Audit log</a><?php endif; ?>
            <?php if ($role): ?>
                <a href="logout.php" class="btn-lime"><?= e($role) ?>: <?= e($_SESSION['full_name']) ?> (Logout)</a>
            <?php else: ?>
                <a href="login.php" class="btn-lime">Sign In</a>
            <?php endif; ?>
        </div>
    </nav>
<?php }

// HMAC-SHA256 code: changes if any booking detail changes
function bookingCode($r) {
    $data = implode('|', [$r['id'], $r['user_id'], $r['court_id'], $r['booking_date'], $r['time_slot']]);
    $hash = hash_hmac('sha256', $data, encryptionKey());
    return $r['id'] . '-' . strtoupper(substr($hash, 0, 8));
}
