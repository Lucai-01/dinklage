<?php
include 'booking_lib.php';

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) { header("Location: login.php"); exit(); }
$staff = isStaff();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email  = $_SESSION['email'];
    $id     = intval($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $msg    = ['error', 'That action is not allowed.'];

    if ($action == 'cancel') {
        $f = $conn->prepare("SELECT user_id, booking_date, time_slot FROM reservations WHERE id = ? AND status = 'Confirmed'");
        $f->bind_param("i", $id);
        $f->execute();
        $r = $f->get_result()->fetch_assoc();

        // RBAC: Players cancel only their own; Staff and Admin can cancel any
        if ($r && ($staff || $r['user_id'] == $user_id) && !slotStarted($r['booking_date'], intval($r['time_slot']))) {
            $u = $conn->prepare("UPDATE reservations SET status = 'Cancelled' WHERE id = ?");
            $u->bind_param("i", $id);
            $u->execute();
            saveAuditLog($conn, $email, "Cancelled reservation #$id", "Delete", "SUCCESS");
            $msg = ['success', 'Reservation cancelled.'];
        } else {
            saveAuditLog($conn, $email, "Denied cancel of reservation #$id", "Delete", "FAILED");
        }
    } elseif ($action == 'verify' && $staff) {
        $code = is_string($_POST['code'] ?? null) ? strtoupper(trim($_POST['code'])) : '';
        $bid  = intval($code); // the number before the dash

        $f = $conn->prepare("SELECT r.*, c.court_name, u.full_name FROM reservations r
                             JOIN courts c ON c.id = r.court_id JOIN users u ON u.id = r.user_id
                             WHERE r.id = ? AND r.status = 'Confirmed'");
        $f->bind_param("i", $bid);
        $f->execute();
        $b = $f->get_result()->fetch_assoc();

        if ($b && hash_equals(bookingCode($b), $code)) {
            saveAuditLog($conn, $email, "Verified booking #$bid", "Security", "SUCCESS");
            $msg = ['success', "Valid: {$b['full_name']}, {$b['court_name']}, " . date('D, M j', strtotime($b['booking_date'])) . ", " . rangeLabel(intval($b['time_slot']))];
        } else {
            saveAuditLog($conn, $email, "Invalid booking code entered", "Security", "FAILED");
            $msg = ['error', 'Invalid or cancelled booking code.'];
        }
    } elseif ($action == 'court') {
        if ($staff) {
            $u = $conn->prepare("UPDATE courts SET status = IF(status = 'Available', 'Maintenance', 'Available') WHERE id = ?");
            $u->bind_param("i", $id);
            $u->execute();
            if ($u->affected_rows == 1) {
                saveAuditLog($conn, $email, "Changed status of court #$id", "Edit", "SUCCESS");
                $msg = ['success', 'Court status updated.'];
            }
        } else {
            saveAuditLog($conn, $email, "Denied court status change", "Security", "FAILED");
        }
    }
    $_SESSION['flash'] = $msg;
    header("Location: my_bookings.php");
    exit();
}

$sql = "SELECT r.*, c.court_name, u.full_name FROM reservations r
        JOIN courts c ON c.id = r.court_id JOIN users u ON u.id = r.user_id"
     . ($staff ? "" : " WHERE r.user_id = ?")
     . " ORDER BY r.booking_date DESC, r.time_slot DESC";
$q = $conn->prepare($sql);
if (!$staff) $q->bind_param("i", $user_id);
$q->execute();
$rows = $q->get_result()->fetch_all(MYSQLI_ASSOC);
$courts = $staff ? $conn->query("SELECT * FROM courts ORDER BY id")->fetch_all(MYSQLI_ASSOC) : [];

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dinklage - My Bookings</title>
    <link rel="stylesheet" href="<?= css() ?>">
</head>
<body>
<?php navbar('mine'); ?>

<div class="container">
    <h1 class="page-title"><?= $staff ? 'All bookings' : 'My bookings' ?></h1>
    <?php if ($flash): ?><div class="alert-<?= $flash[0] == 'success' ? 'success' : 'error' ?>"><?= e($flash[1]) ?></div><?php endif; ?>

    <?php if ($staff): ?>
        <form method="POST" style="margin-bottom:16px">
            <input type="hidden" name="action" value="verify">
            <input type="text" name="code" placeholder="e.g. 12-A1B2C3D4" required>
            <button class="btn-outline">Verify code</button>
        </form>
    <?php endif; ?>

    <div class="card table-card">
        <table class="bookings">
            <thead><tr><th>DATE</th><th>TIME</th><th>COURT</th><th>PLAYER</th><th>CONTACT</th><th>NOTES</th><th>STATUS</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="8">No bookings yet.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): $h = intval($r['time_slot']); ?>
                <tr>
                    <td><?= date('D, M j', strtotime($r['booking_date'])) ?></td>
                    <td><?= rangeLabel($h) ?></td>
                    <td><?= e($r['court_name']) ?></td>
                    <td><?= e($r['full_name']) ?></td>
                    <td><?= e(decryptField($r['contact_encrypted'])) ?></td>
                    <td><?= $r['notes_encrypted'] ? e(decryptField($r['notes_encrypted'])) : '' ?></td>
                    <td>
                        <span class="badge-<?= $r['status'] == 'Confirmed' ? 'success' : 'failed' ?>"><?= e(strtoupper($r['status'])) ?></span>
                        <?php if ($r['status'] == 'Confirmed'): ?><br><small>Code: <?= e(bookingCode($r)) ?></small><?php endif; ?>
                    </td>
                    <td>
                        <?php if ($r['status'] == 'Confirmed' && !slotStarted($r['booking_date'], $h)): ?>
                            <form method="POST" onsubmit="return confirm('Cancel this reservation?')">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="id" value="<?= intval($r['id']) ?>">
                                <button class="btn-outline">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($staff): ?>
        <h2 class="section-title">Court status</h2>
        <div class="card">
            <?php foreach ($courts as $c): ?>
                <form method="POST" class="court-status">
                    <input type="hidden" name="action" value="court">
                    <input type="hidden" name="id" value="<?= intval($c['id']) ?>">
                    <span><?= e($c['court_name']) ?>: <strong><?= e($c['status']) ?></strong></span>
                    <button class="btn-outline"><?= $c['status'] == 'Available' ? 'Set to Maintenance' : 'Set to Available' ?></button>
                </form>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>