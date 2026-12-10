<?php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$db   = "dinklage_db";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Cache-busting: URL changes whenever style.css changes
function css() {
    return 'style.css?v=' . filemtime(__DIR__ . '/style.css');
}

// Function to record every login, add, edit, or delete in audit_logs
function saveAuditLog($conn, $email, $action, $category, $result) {
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_email, action, category, result) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $email, $action, $category, $result);
    $stmt->execute();

    // Every failed login is checked for a possible break-in attempt
    if ($category == 'Login' && $result == 'FAILED') {
        $target = $email;
        if ($email == 'unknown') $target = str_replace('Failed Log in for ', '', $action);
        try {
            checkIntrusion($conn, substr($target, 0, 100));
        } catch (mysqli_sql_exception $e) {
            error_log("Intrusion check failed: " . $e->getMessage());   // never block the login page
        }
    }
}

// Feature 5: raise an alert after 3 or more failed logins on one email within 15 minutes
function checkIntrusion($conn, $target) {
    $q = $conn->prepare("SELECT COUNT(*) AS total, MIN(created_at) AS first_at FROM audit_logs
                         WHERE category = 'Login' AND result = 'FAILED'
                         AND (user_email = ? OR action = CONCAT('Failed Log in for ', ?))
                         AND created_at >= NOW() - INTERVAL 15 MINUTE");
    $q->bind_param("ss", $target, $target);
    $q->execute();
    $found = $q->get_result()->fetch_assoc();
    if ($found['total'] < 3) return;

    $ip    = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $total = $found['total'];
    $first = $found['first_at'];

    // Update the open alert if there is one, otherwise create a new one
    $a = $conn->prepare("SELECT id FROM intrusion_alerts WHERE target_email = ? AND status = 'Active'
                         AND created_at >= NOW() - INTERVAL 15 MINUTE ORDER BY id DESC LIMIT 1");
    $a->bind_param("s", $target);
    $a->execute();
    $open = $a->get_result()->fetch_assoc();

    if ($open) {
        $u = $conn->prepare("UPDATE intrusion_alerts SET attempt_count = ?, ip_address = ? WHERE id = ?");
        $u->bind_param("isi", $total, $ip, $open['id']);
        $u->execute();
    } else {
        $desc = "Repeated failed logins";
        $i = $conn->prepare("INSERT INTO intrusion_alerts (target_email, ip_address, attempt_count, description, created_at) VALUES (?, ?, ?, ?, ?)");
        $i->bind_param("ssiss", $target, $ip, $total, $desc, $first);
        $i->execute();
    }
}
?>