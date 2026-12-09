<?php
// Make sure only Admin (role_id == 1) can access this page
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !=  'Admin') {
    die("Access denied.");
}

// Database settings (default Laragon settings)
$host = "localhost";
$user = "root";
$pass = "";
$db   = "dinklage_db";

// Path to Laragon's MySQL bin folder (adjust version folder if needed)
$mysqlBin = "C:\\laragon\\bin\\mysql\\mysql-8.4.3-winx64\\bin\\";
$backupDir = __DIR__ . DIRECTORY_SEPARATOR;
$message = "";


// 1. CREATE BACKUP
if (isset($_POST['create_backup'])) {
    $filename = "dinklage_backup_" . date("Y-m-d_H-i-s") . ".sql";
    $filepath = $backupDir . $filename;

    // Run mysqldump to export the database
    $command = "\"{$mysqlBin}mysqldump.exe\" -h {$host} -u {$user} {$db} > \"{$filepath}\"";
    system($command, $result);

    if ($result === 0 && file_exists($filepath)) {
        $message = "Backup created successfully: " . $filename;
        // Optional: Insert into your audit_logs table ('Backup created', 'Security', 'SUCCESS')
    } else {
        $message = "Backup failed. Check your Laragon MySQL path.";
    }
}

// 2. RESTORE BACKUP
if (isset($_POST['restore_backup']) && !empty($_POST['backup_file'])) {
    $filename = basename($_POST['backup_file']); // Prevents path traversal
    $filepath = $backupDir . $filename;

    if (file_exists($filepath)) {
        // Run mysql to import the .sql file back into dinklage_db
        $command = "\"{$mysqlBin}mysql.exe\" -h {$host} -u {$user} {$db} < \"{$filepath}\"";
        system($command, $result);

        if ($result === 0) {
            $message = "Database successfully restored from: " . $filename;
        } else {
            $message = "Restore failed.";
        }
    }
}

// Get list of saved backup files
$files = array_diff(scandir($backupDir), array('.', '..'));
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Dinklage - Backup & Restore</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>
    <?php
    $navPrefix = '../';
    $activeNav = 'backups';
    include __DIR__ . '/../admin_nav.php';
    ?>

    <div class="container">
        <h2>Database Backup & Recovery (Module 5)</h2>


        <!-- Backup Button -->
        <form method="POST">
            <button class="btn-dark" style="margin-top: 20px;" type="submit" name="create_backup">Create New Database Backup (.sql)</button>
        </form>

        <br>
        <hr>
        <hr>
        <hr>
        <?php if ($message) echo "<p><strong>$message</strong></p>"; ?>
        <br>`

        <!-- Restore Form -->
        <h3>Available Backups</h3>
        <form class="inline-form" method="POST">
            <select name="backup_file" required class="custom-select" style="width: 700px;">
                <?php foreach ($files as $file): ?>
                    <option value="<?= htmlspecialchars($file) ?>"><?= htmlspecialchars($file) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" name="restore_backup" class="custom-btn" onclick="return confirm('Restore database to this backup?');">
                Restore Selected Backup
            </button>
        </form>
    </div>
</body>

</html>