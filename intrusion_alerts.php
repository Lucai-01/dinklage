<?php
include 'db.php';

// RBAC Check: Only Admin can access this page!
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Admin') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id     = intval($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    $f = $conn->prepare("SELECT target_email FROM intrusion_alerts WHERE id = ? AND status = 'Active'");
    $f->bind_param("i", $id);
    $f->execute();
    $alert = $f->get_result()->fetch_assoc();
    $msg = ['error', 'That alert is no longer active.'];
    $done = false;

    if ($alert && $action == 'lock') {
        $target = $alert['target_email'];
        if (strcasecmp($target, $_SESSION['email']) == 0) {
            $msg = ['error', 'You cannot lock your own account.'];
        } else {
            // Lock for 24 hours (login.php already refuses logins while locked_until is in the future)
            $until = date("Y-m-d H:i:s", time() + 24 * 60 * 60);
            $l = $conn->prepare("UPDATE users SET failed_attempts = 3, locked_until = ? WHERE email = ?");
            $l->bind_param("ss", $until, $target);
            $l->execute();
            if ($l->affected_rows > 0) {
                saveAuditLog($conn, $_SESSION['email'], "Locked account $target for 24 hours", "Security", "SUCCESS");
                $msg = ['success', "$target is locked for 24 hours."];
                $done = true;
            } else {
                $msg = ['error', 'No account was locked. That email may not be registered.'];
            }
        }
    } elseif ($alert && $action == 'dismiss') {
        saveAuditLog($conn, $_SESSION['email'], "Dismissed intrusion alert #$id", "Security", "SUCCESS");
        $msg = ['success', 'Alert dismissed.'];
        $done = true;
    }

    if ($done) {
        $r = $conn->prepare("UPDATE intrusion_alerts SET status = 'Resolved' WHERE id = ?");
        $r->bind_param("i", $id);
        $r->execute();
    }
    $_SESSION['flash'] = $msg;
    header("Location: intrusion_alerts.php");
    exit();
}

$recent = $conn->query("SELECT * FROM intrusion_alerts ORDER BY created_at DESC, id DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);

// Show the clicked alert, otherwise the newest active one
$wanted = intval($_GET['id'] ?? 0);
$current = null;
foreach ($recent as $a) {
    if ($wanted ? $a['id'] == $wanted : $a['status'] == 'Active') { $current = $a; break; }
}

$last = null;
$registered = false;
if ($current) {
    // The last attempt is the Nth failed login counted from the first one
    $skip = max(0, intval($current['attempt_count']) - 1);
    $t = $current['target_email'];
    $q = $conn->prepare("SELECT created_at FROM audit_logs
                         WHERE category = 'Login' AND result = 'FAILED'
                         AND (user_email = ? OR action = CONCAT('Failed Log in for ', ?))
                         AND created_at >= ? ORDER BY created_at, id LIMIT 1 OFFSET ?");
    $q->bind_param("sssi", $t, $t, $current['created_at'], $skip);
    $q->execute();
    $last = $q->get_result()->fetch_assoc()['created_at'] ?? $current['created_at'];

    $u = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $u->bind_param("s", $t);
    $u->execute();
    $registered = (bool)$u->get_result()->fetch_assoc();
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function when($d) { return date("M j, H:i", strtotime($d)); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dinklage - Intrusion Alert</title>
    <link rel="stylesheet" href="style.css?v=4">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand">Dinklage</a>
    <div class="nav-links">
        <a href="audit_log.php" class="active">Audit log</a>
        <a href="#" onclick="alert('Backups module Soon!')">Backups</a>
        <a href="logout.php" class="btn-lime" title="Logout">Admin <?= htmlspecialchars($_SESSION['full_name']) ?></a>
    </div>
</nav>

<main class="intrusion">
    <h1>Intrusion alert</h1>

    <?php if ($flash): ?><div class="alert-<?= $flash[0] == 'success' ? 'success' : 'error' ?>"><?= htmlspecialchars($flash[1]) ?></div><?php endif; ?>

    <?php if ($current && $current['status'] == 'Active'): ?>
        <div class="breakin">
            <h2>Possible break-in attempt</h2>
            <p>Several failed logins in a short time. Review and take action.</p>
        </div>
    <?php endif; ?>

    <div class="intrusion-grid">
        <section class="intrusion-card">
            <?php if (!$current): ?>
                <h2>No active alerts</h2>
                <p>Nothing needs your attention right now.</p>
            <?php else:
                $minutes = max(1, (int)ceil((strtotime($last) - strtotime($current['created_at'])) / 60)); ?>
                <h2><?= intval($current['attempt_count']) ?> failed logins in <?= $minutes ?> minute<?= $minutes == 1 ? '' : 's' ?></h2>
                <dl>
                    <dt>Account</dt><dd><?= htmlspecialchars($current['target_email']) ?></dd>
                    <dt>Source</dt><dd><?= htmlspecialchars($current['ip_address']) ?></dd>
                    <dt>First attempt</dt><dd><?= when($current['created_at']) ?></dd>
                    <dt>Last attempt</dt><dd><?= when($last) ?></dd>
                </dl>
                <?php if ($current['status'] == 'Active'): ?>
                    <form method="POST" action="intrusion_alerts.php" class="intrusion-actions">
                        <input type="hidden" name="id" value="<?= intval($current['id']) ?>">
                        <button name="action" value="lock" class="btn-danger" <?= $registered ? '' : 'disabled title="Email is not registered"' ?>>Lock Account</button>
                        <button name="action" value="dismiss" class="btn-ghost">Dismiss</button>
                    </form>
                <?php else: ?>
                    <p><span class="badge-success">RESOLVED</span></p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <section class="intrusion-card">
            <h2>Recent Alerts</h2>
            <div class="alert-list">
                <?php if (!$recent): ?><p>No alerts yet.</p><?php endif; ?>
                <?php foreach ($recent as $a):
                    $today = date('Y-m-d', strtotime($a['created_at'])) == date('Y-m-d'); ?>
                    <a href="intrusion_alerts.php?id=<?= intval($a['id']) ?>">
                        <strong><?= htmlspecialchars($a['description']) ?></strong>
                        <small><?= $today ? 'Today, ' . date('H:i', strtotime($a['created_at'])) : when($a['created_at']) ?> · <?= htmlspecialchars($a['target_email']) ?> · <?= htmlspecialchars($a['status']) ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>
</body>
</html>