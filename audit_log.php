<?php
include 'db.php';

// RBAC Check: Only Admin can access this page!
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Admin') {
    header("Location: index.php");
    exit();
}

// Filter logs by category tab (All, Login, Booking, Edit, Delete)
$filter = $_GET['filter'] ?? 'All';

if ($filter == 'All') {
    $stmt = $conn->prepare("SELECT * FROM audit_logs ORDER BY created_at DESC");
} else {
    $stmt = $conn->prepare("SELECT * FROM audit_logs WHERE category = ? ORDER BY created_at DESC");
    $stmt->bind_param("s", $filter);
}

$stmt->execute();
$logs = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dinklage - Audit Log</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand">Dinklage</a>
    <div class="nav-links">
        <a href="index.php">Book a court</a>
        <a href="audit_log.php" class="active">Audit log</a>
        <a href="#" onclick="alert('Backups module Soon!')">Backups</a>
        <a href="logout.php" class="btn-lime">Admin <?= htmlspecialchars($_SESSION['full_name']) ?> (Logout)</a>
    </div>
</nav>

<div class="container">
    <h1 class="page-title">Audit Log</h1>

    <?php $active_alerts = $conn->query("SELECT COUNT(*) AS n FROM intrusion_alerts WHERE status = 'Active'")->fetch_assoc()['n']; ?>
    <a href="intrusion_alerts.php" class="alert-link <?= $active_alerts ? 'alert-error' : '' ?>">
        Intrusion alerts: <?= intval($active_alerts) ?> active. View &rarr;
    </a>

    <!-- Filter Pills matching Figma -->
    <div class="filter-pills">
        <a href="audit_log.php?filter=All" class="pill <?= $filter == 'All' ? 'active' : '' ?>">All</a>
        <a href="audit_log.php?filter=Login" class="pill <?= $filter == 'Login' ? 'active' : '' ?>">Logins</a>
        <a href="audit_log.php?filter=Booking" class="pill <?= $filter == 'Booking' ? 'active' : '' ?>">Bookings</a>
        <a href="audit_log.php?filter=Edit" class="pill <?= $filter == 'Edit' ? 'active' : '' ?>">Edits</a>
        <a href="audit_log.php?filter=Delete" class="pill <?= $filter == 'Delete' ? 'active' : '' ?>">Deletes</a>
        <a href="audit_log.php?filter=Security" class="pill <?= $filter == 'Security' ? 'active' : '' ?>">Security</a>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>TIME</th>
                    <th>USER</th>
                    <th>ACTION</th>
                    <th>RESULT</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($logs->num_rows == 0): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #6b7280; padding: 30px 0;">
                            No audit logs found for this filter.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while ($row = $logs->fetch_assoc()): ?>
                        <tr>
                            <td><?= date("M j, H:i", strtotime($row['created_at'])) ?></td>
                            <td><?= htmlspecialchars($row['user_email']) ?></td>
                            <td><?= htmlspecialchars($row['action']) ?></td>
                            <td>
                                <?php if ($row['result'] == 'SUCCESS'): ?>
                                    <span class="badge-success">SUCCESS</span>
                                <?php else: ?>
                                    <span class="badge-failed">FAILED</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>