<?php
include 'db.php';

$error = "";
$locked_seconds = 0;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    // Join users with roles so we get role_type ('Admin', 'Staff', 'Player')
    $stmt = $conn->prepare("
        SELECT users.*, roles.role_type 
        FROM users 
        JOIN roles ON users.role_id = roles.id 
        WHERE users.email = ?
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        // Email does not exist -> log failed attempt as 'unknown' just like Figma
        saveAuditLog($conn, "unknown", "Failed Log in for " . $email, "Login", "FAILED");
        $error = "Invalid email or password.";
    } else {
        $user = $result->fetch_assoc();
        $now  = time();

        // 1. Check if account is currently locked
        if ($user['locked_until'] != null && strtotime($user['locked_until']) > $now) {
            $locked_seconds = strtotime($user['locked_until']) - $now;
            saveAuditLog($conn, $email, "Blocked login attempt while account locked", "Login", "FAILED");
        } else {
            // 2. Verify salted password hash
            if (password_verify($password, $user['password_hash'])) {
                // Reset failed attempts & lockout on success
                $reset = $conn->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?");
                $reset->bind_param("i", $user['id']);
                $reset->execute();

                session_regenerate_id(true);

                // Save user session for RBAC
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email']     = $user['email'];
                $_SESSION['role']      = $user['role_type'];

                saveAuditLog($conn, $user['email'], "Logged in", "Login", "SUCCESS");

                // Redirect based on Role (RBAC)
                if ($user['role_type'] == 'Admin') {
                    header("Location: audit_log.php");
                } else {
                    header("Location: index.php");
                }
                exit();
            } else {
                // Wrong password -> increment failed_attempts
                $attempts = $user['failed_attempts'] + 1;

                if ($attempts >= 3) {
                    // Lock account for 15 minutes after 3 failed attempts
                    $lock_time = date("Y-m-d H:i:s", $now + (15 * 60));
                    $upd = $conn->prepare("UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?");
                    $upd->bind_param("isi", $attempts, $lock_time, $user['id']);
                    $upd->execute();

                    $locked_seconds = 15 * 60;
                    saveAuditLog($conn, $email, "Account locked after 3 failed logins", "Login", "FAILED");
                } else {
                    $upd = $conn->prepare("UPDATE users SET failed_attempts = ? WHERE id = ?");
                    $upd->bind_param("ii", $attempts, $user['id']);
                    $upd->execute();

                    $remaining = 3 - $attempts;
                    saveAuditLog($conn, $email, "Failed Log in for " . $email, "Login", "FAILED");
                    $error = "Invalid email or password. ($remaining attempt(s) left before lockout)";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dinklage - Secure Login</title>
    <link rel="stylesheet" href="<?= css() ?>">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand">Dinklage</a>
    <div class="nav-links">
        <a href="index.php">Book a court</a>
        <a href="login.php" class="btn-lime">Sign In</a>
    </div>
</nav>

<div class="container">
    <h1 class="page-title">Secure Login</h1>

    <div style="display: flex; gap: 24px; justify-content: center; flex-wrap: wrap;">
        <!-- Login Form Card -->
        <div class="card" style="width: 440px;">
            <h2 style="margin-bottom: 20px;">Sign in to Dinklage</h2>

            <?php if ($error != ""): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>

                <div class="form-group">
                    <div style="display: flex; justify-content: space-between;">
                        <label>Password</label>
                        <span onclick="togglePassword()" id="toggle-text" style="font-size: 13px; font-weight: 600; cursor: pointer;">Show</span>
                    </div>
                    <input type="password" id="login-pw" name="password" required>
                </div>

                <button type="submit" class="btn-dark" style="margin-top: 8px;">Sign in</button>
            </form>

            <p style="text-align: center; margin-top: 18px; font-size: 14px;">
                Need a test account? <a href="register.php" style="color: #113622; font-weight: 600;">Create account</a>
            </p>
        </div>

        <!-- Account Locked Card (Appears when locked_seconds > 0) -->
        <?php if ($locked_seconds > 0): ?>
        <div class="lockout-card" style="width: 440px;">
            <div class="lockout-title">Account Locked</div>
            <p style="font-size: 14px; color: #374151; margin-bottom: 16px;">
                Too many failed sign-in attempts. For your security, this account is locked.
            </p>

            <!-- 3 Red Dots matching Figma -->
            <div style="display: flex; gap: 8px; margin-bottom: 16px;">
                <span style="width: 14px; height: 14px; background: #b91c1c; border-radius: 50%; display: inline-block;"></span>
                <span style="width: 14px; height: 14px; background: #b91c1c; border-radius: 50%; display: inline-block;"></span>
                <span style="width: 14px; height: 14px; background: #b91c1c; border-radius: 50%; display: inline-block;"></span>
            </div>

            <div class="lockout-timer-box">
                <span>Try again</span>
                <span id="countdown">15:00</span>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function togglePassword() {
    let input = document.getElementById("login-pw");
    let label = document.getElementById("toggle-text");
    if (input.type === "password") {
        input.type = "text";
        label.innerText = "Hide";
    } else {
        input.type = "password";
        label.innerText = "Show";
    }
}

// Live countdown timer if account is locked
let secondsLeft = <?= intval($locked_seconds) ?>;
if (secondsLeft > 0) {
    let timerEl = document.getElementById("countdown");
    setInterval(function() {
        if (secondsLeft <= 0) {
            timerEl.innerText = "00:00 (Unlocked)";
            return;
        }
        secondsLeft--;
        let mins = Math.floor(secondsLeft / 60);
        let secs = secondsLeft % 60;
        timerEl.innerText = String(mins).padStart(2, '0') + ":" + String(secs).padStart(2, '0');
    }, 1000);
}
</script>

</body>
</html>