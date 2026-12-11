<?php
include 'db.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $email     = trim($_POST['email']);
    $password  = $_POST['password'];
    $role_id   = 3; // public sign-ups are always Player

    // 1. Check empty fields
    if ($full_name == "" || $email == "" || $password == "") {
        $error = "Please fill in all fields.";
    }
    // 2. Server-side Password Rules (12+ chars, upper, lower, number, symbol)
    elseif (strlen($password) < 12) {
        $error = "Password must be at least 12 characters long.";
    }
    elseif (!preg_match('/[A-Z]/', $password)) {
        $error = "Password must include at least one uppercase letter.";
    }
    elseif (!preg_match('/[a-z]/', $password)) {
        $error = "Password must include at least one lowercase letter.";
    }
    elseif (!preg_match('/[0-9]/', $password)) {
        $error = "Password must include at least one number.";
    }
    elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $error = "Password must include at least one symbol (!@#...).";
    }
    else {
        // 3. Check if email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $res = $check->get_result();

        if ($res->num_rows > 0) {
            $error = "That email is already registered.";
        } else {
            // 4. Salted Password Hash
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password_hash, role_id) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $full_name, $email, $hashed, $role_id);

            if ($stmt->execute()) {
                saveAuditLog($conn, $email, "Created new account", "Login", "SUCCESS");
                $success = "Account created! You can now sign in.";
            } else {
                $error = "Something went wrong while creating the account.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dinklage - Create Account</title>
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
    <h1 class="page-title">Password rules and registration</h1>

    <div class="card form-card">
        <h2 style="margin-bottom: 18px;">Create an account</h2>

        <?php if ($error != ""): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success != ""): ?>
            <div class="alert-success"><?= htmlspecialchars($success) ?> <a href="login.php"><strong>Sign In</strong></a></div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" placeholder="e.g., John Doe" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="e.g., john.doe@club.example" required>
            </div>

            <div class="form-group">
                <label>New password</label>
                <input type="password" id="password" name="password" onkeyup="checkRules()" required>
            </div>

            <!-- Live Password Strength Checklist matching Figma -->
            <div style="margin-bottom: 20px; font-size: 13px; line-height: 1.8;">
                <strong id="strength-label">Password requirements:</strong>
                <div id="rule-len" style="color: #6b7280;">○ At least 12 characters</div>
                <div id="rule-upper" style="color: #6b7280;">○ One uppercase letter</div>
                <div id="rule-lower" style="color: #6b7280;">○ One lowercase letter</div>
                <div id="rule-num" style="color: #6b7280;">○ One number</div>
                <div id="rule-sym" style="color: #6b7280;">○ One symbol (! @ # ...)</div>
            </div>

            <button type="submit" class="btn-dark">Create Account</button>
        </form>

        <p style="text-align: center; margin-top: 16px; font-size: 14px;">
            Already have an account? <a href="login.php" style="color: #113622; font-weight: 600;">Sign in</a>
        </p>
    </div>
</div>

<script>
function checkRules() {
    let pw = document.getElementById("password").value;

    updateRule("rule-len", pw.length >= 12, "At least 12 characters");
    updateRule("rule-upper", /[A-Z]/.test(pw), "One uppercase letter");
    updateRule("rule-lower", /[a-z]/.test(pw), "One lowercase letter");
    updateRule("rule-num", /[0-9]/.test(pw), "One number");
    updateRule("rule-sym", /[^A-Za-z0-9]/.test(pw), "One symbol (! @ # ...)");
}

function updateRule(id, passed, text) {
    let el = document.getElementById(id);
    if (passed) {
        el.style.color = "#113622";
        el.style.fontWeight = "600";
        el.innerHTML = "✔ " + text;
    } else {
        el.style.color = "#6b7280";
        el.style.fontWeight = "normal";
        el.innerHTML = "○ " + text;
    }
}
</script>

</body>
</html>