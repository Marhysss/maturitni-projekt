<?php
$adminRoot = $adminRoot ?? './';
$safeRoot  = htmlspecialchars($adminRoot, ENT_QUOTES, 'UTF-8');
?>

<header>
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
        <div>
            <a href="<?= $safeRoot ?>../index.php">← Zpět na veřejný web</a>
        </div>
        <div>
            Přihlášen jako admin: <strong><?= htmlspecialchars($_SESSION['username'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?></strong> | 
            <a href="<?= $safeRoot ?>../logout.php" style="color: red;">Odhlásit se</a>
        </div>
    </div>

    <nav style="display: flex; gap: 15px; flex-wrap: wrap; background: #f4f4f4; padding: 10px; border-radius: 6px;">
        <a href="<?= $safeRoot ?>index.php">📊 Dashboard</a>
        <a href="<?= $safeRoot ?>reservations/index.php">📅 Všechny rezervace</a>
        <a href="<?= $safeRoot ?>categories/index.php">🏷️ Kategorie pokojů</a>
        <a href="<?= $safeRoot ?>rooms/index.php">🛏️ Fyzické pokoje</a>
        <a href="<?= $safeRoot ?>services/index.php">🛎️ Doplňkové služby</a>
        <a href="<?= $safeRoot ?>users/index.php">👥 Uživatelé</a>
    </nav>
</header>
<hr>