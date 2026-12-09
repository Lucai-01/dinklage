<nav class="navbar">
    <a href="<?= $navPrefix ?>index.php" class="brand">Dinklage</a>
    <div class="nav-links">
        <a href="<?= $navPrefix ?>index.php">Book a court</a>
        <a href="<?= $navPrefix ?>audit_log.php" class="<?= $activeNav === 'audit' ? 'active' : '' ?>">Audit log</a>
        <a href="<?= $navPrefix ?>backups_storage/backups.php" class="<?= $activeNav === 'backups' ? 'active' : '' ?>">Backups</a>
        <a href="<?= $navPrefix ?>logout.php" class="btn-lime">Admin <?= htmlspecialchars($_SESSION['full_name']) ?> (Logout)</a>
    </div>
</nav>
