<?php
include 'booking_lib.php';

$user_id = $_SESSION['user_id'] ?? null;

$days = [];
for ($i = 0; $i < DAYS_SHOWN; $i++) $days[] = date('Y-m-d', strtotime("+$i days"));

// Build a page link that keeps the current selection
function pageUrl($date, $hours, $court = 0, $time = 0) {
    $q = ['date' => $date];
    if ($hours) $q['hours'] = implode(',', $hours);
    if ($court) $q['court'] = $court;
    if ($time)  $q['time']  = $time;
    return 'index.php?' . http_build_query($q);
}

// ---------- Confirm reservation ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!$user_id) { header("Location: login.php"); exit(); }

    $court_id = intval($_POST['court_id'] ?? 0);
    $hour     = intval($_POST['hour'] ?? 0);
    $bdate    = is_string($_POST['date'] ?? null) ? $_POST['date'] : '';
    $contact  = preg_replace('/[\s-]/', '', is_string($_POST['contact'] ?? null) ? $_POST['contact'] : '');
    $notes    = trim(is_string($_POST['notes'] ?? null) ? $_POST['notes'] : '');
    $email    = $_SESSION['email'];
    $error    = '';

    if (!in_array($bdate, $days, true) || $hour < FIRST_HOUR || $hour > LAST_HOUR || slotStarted($bdate, $hour)) {
        $error = 'That time is not available.';
    } elseif (!preg_match('/^(09|\+639)\d{9}$/', $contact)) {
        $error = 'Enter a valid mobile number, e.g. 09171234567.';
    } elseif (strlen($notes) > 200) {
        $error = 'Notes must be 200 characters or less.';
    } else {
        $slot = slotValue($hour);
        // Lock the court row so two people cannot reserve the same slot at the same moment
        $conn->begin_transaction();
        try {
            $c = $conn->prepare("SELECT court_name FROM courts WHERE id = ? AND status = 'Available' FOR UPDATE");
            $c->bind_param("i", $court_id);
            $c->execute();
            $court = $c->get_result()->fetch_assoc();

            $d = $conn->prepare("SELECT id FROM reservations WHERE court_id = ? AND booking_date = ? AND time_slot = ? AND status = 'Confirmed'");
            $d->bind_param("iss", $court_id, $bdate, $slot);
            $d->execute();

            if (!$court) {
                $error = 'That court is not available.';
            } elseif ($d->get_result()->fetch_assoc()) {
                $error = 'Sorry, that slot was just taken.';
            } else {
                $enc_contact = encryptField($contact);
                $enc_notes   = $notes === '' ? null : encryptField($notes);
                $ins = $conn->prepare("INSERT INTO reservations (user_id, court_id, booking_date, time_slot, contact_encrypted, notes_encrypted) VALUES (?, ?, ?, ?, ?, ?)");
                $ins->bind_param("iissss", $user_id, $court_id, $bdate, $slot, $enc_contact, $enc_notes);
                if (!$ins->execute()) $error = 'Could not save the reservation.';
            }
            $error ? $conn->rollback() : $conn->commit();
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            $error = 'Could not save the reservation.';
        }
    }

    if ($error) {
        saveAuditLog($conn, $email, "Failed reservation: $error", "Booking", "FAILED");
        $_SESSION['flash'] = ['error', $error];
        header("Location: index.php");
    } else {
        saveAuditLog($conn, $email, "Reserved " . $court['court_name'] . " on $bdate $slot", "Booking", "SUCCESS");
        $_SESSION['flash'] = ['success', "Reservation confirmed: " . $court['court_name'] . ", " . date('D, M j', strtotime($bdate)) . ", " . rangeLabel($hour) . "."];
        header("Location: my_bookings.php");
    }
    exit();
}

// ---------- Read the selection ----------
$date = $_GET['date'] ?? $days[0];
if (!in_array($date, $days, true)) $date = $days[0];

$hours = [];
foreach (explode(',', is_string($_GET['hours'] ?? null) ? $_GET['hours'] : '') as $h) {
    if (preg_match('/^\d+$/', $h) && $h >= FIRST_HOUR && $h <= LAST_HOUR && !slotStarted($date, (int)$h)) $hours[] = (int)$h;
}
$hours = array_values(array_unique($hours));
sort($hours);

$s = $conn->prepare("SELECT court_id, time_slot FROM reservations WHERE booking_date = ? AND status = 'Confirmed'");
$s->bind_param("s", $date);
$s->execute();
$taken = [];
foreach ($s->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $taken[$r['court_id']][$r['time_slot']] = true;

// Courts that are open for at least one of the chosen hours
$open = [];
foreach ($conn->query("SELECT * FROM courts WHERE status = 'Available' ORDER BY id")->fetch_all(MYSQLI_ASSOC) as $c) {
    $free = array_values(array_filter($hours, fn($h) => empty($taken[$c['id']][slotValue($h)])));
    if ($free) $open[$c['id']] = $c + ['free' => $free];
}

// Best match = the court open for the most chosen hours (first one wins a tie)
$best = 0;
foreach ($open as $id => $c) {
    if (!$best || count($c['free']) > count($open[$best]['free'])) $best = $id;
}

$court_id = intval($_GET['court'] ?? 0);
if (!isset($open[$court_id])) $court_id = $best;
$sel  = $open[$court_id] ?? null;
$time = intval($_GET['time'] ?? 0);
if (!$sel) $time = 0;
elseif (!in_array($time, $sel['free'], true)) $time = $sel['free'][0];

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function courtParts($name) { return array_pad(explode(' - ', $name, 2), 2, ''); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dinklage - Book a Court</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body>
<?php navbar('book'); ?>

<main class="booking">
    <section>
        <?php if ($flash): ?><div class="alert-<?= $flash[0] == 'success' ? 'success' : 'error' ?>"><?= e($flash[1]) ?></div><?php endif; ?>

        <h1 class="booking-title">When are you free?</h1>
        <div class="date-row">
            <?php foreach ($days as $d): $t = strtotime($d); ?>
                <a class="date-card <?= $d == $date ? 'active' : '' ?>" href="<?= e(pageUrl($d, $hours)) ?>">
                    <span><?= date('D', $t) ?></span><span><?= date('j', $t) ?></span><span><?= date('M', $t) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <h3 class="hours-title">Hours you are available?</h3>
        <div class="hour-grid">
            <?php for ($h = FIRST_HOUR; $h <= LAST_HOUR; $h++):
                $on = in_array($h, $hours, true);
                $next = $on ? array_diff($hours, [$h]) : array_merge($hours, [$h]);
                sort($next);
                if (slotStarted($date, $h)): ?>
                    <span class="hour-chip disabled"><?= hourLabel($h) ?></span>
                <?php else: ?>
                    <a class="hour-chip <?= $on ? 'active' : '' ?>" href="<?= e(pageUrl($date, $next)) ?>"><?= hourLabel($h) ?></a>
                <?php endif;
            endfor; ?>
        </div>

        <div class="courts-panel">
            <span class="tag">Open Courts</span>
            <?php if (!$hours): ?>
                <p class="panel-note">Pick one or more hours to see open courts.</p>
            <?php elseif (!$open): ?>
                <p class="panel-note">No courts are open at those hours. Try another time or date.</p>
            <?php endif; ?>
            <?php foreach ($open as $id => $c): [$name, $type] = courtParts($c['court_name']);
                $list = implode(', ', array_map(fn($h) => date('g', mktime($h, 0)) . (count($c['free']) > 1 && date('A', mktime($h, 0)) == date('A', mktime(end($c['free']), 0)) && $h != end($c['free']) ? '' : ' ' . date('A', mktime($h, 0))), $c['free'])); ?>
                <a class="court-card <?= $id == $court_id ? 'active' : '' ?>" href="<?= e(pageUrl($date, $hours, $id)) ?>">
                    <span>
                        <strong><?= e($name) ?></strong> <?= e($type) ?>
                        <?php if ($id == $best): ?><em class="tag small">Best Match</em><?php endif; ?>
                        <br>Open <?= e($list) ?>
                    </span>
                    <b>₱<?= number_format($c['hourly_rate'], 2) ?></b>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <aside class="summary">
        <h3>Your Reservation</h3>
        <svg class="court-art" viewBox="0 0 350 228" role="img" aria-label="Pickleball court">
            <rect width="350" height="228" rx="18" fill="#1351b4"/>
            <g stroke="#fff" stroke-width="5" fill="none">
                <rect x="43" y="47" width="270" height="136"/>
                <path d="M112 47V183M161 47V183M191 47V183M244 47V183M43 116H112M244 116H313"/>
            </g>
            <path d="M176 35V195" stroke="#c4e812" stroke-width="5"/>
        </svg>

        <?php if (!$sel): ?>
            <p class="muted">Choose your hours and a court to see your reservation here.</p>
        <?php else: ?>
            <dl>
                <dt>Date</dt><dd><?= date('D, M j', strtotime($date)) ?></dd>
                <dt>Time</dt><dd>
                    <?php if (count($sel['free']) > 1): foreach ($sel['free'] as $h): ?>
                        <a class="time-pick <?= $h == $time ? 'active' : '' ?>" href="<?= e(pageUrl($date, $hours, $court_id, $h)) ?>"><?= hourLabel($h) ?></a>
                    <?php endforeach; echo '<br>'; endif; ?>
                    <?= rangeLabel($time) ?>
                </dd>
                <dt>Court</dt><dd><?= e($sel['court_name']) ?></dd>
                <dt>Duration</dt><dd>60 minutes</dd>
            </dl>
            <div class="total"><span>Total</span><strong>₱<?= number_format($sel['hourly_rate'], 2) ?></strong></div>

            <?php if (!$user_id): ?>
                <a class="btn-confirm" href="login.php">Sign in to reserve</a>
            <?php else: ?>
                <form method="POST" action="index.php">
                    <input type="hidden" name="court_id" value="<?= intval($court_id) ?>">
                    <input type="hidden" name="date" value="<?= e($date) ?>">
                    <input type="hidden" name="hour" value="<?= intval($time) ?>">
                    <div class="form-group"><label>Mobile number</label><input type="tel" name="contact" placeholder="09171234567" required></div>
                    <div class="form-group"><label>Notes (optional)</label><input type="text" name="notes" maxlength="200"></div>
                    <button type="submit" class="btn-confirm">Confirm Reservation</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </aside>
</main>
</body>
</html>