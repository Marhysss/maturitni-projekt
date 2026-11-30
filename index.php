<?php
// session_start() musí být VŽDY na prvním řádku souboru před jakýmkoliv HTML výstupem.
session_start();

// Načteme soubor s databázovým připojením ($pdo) ze složky config
require_once 'config/db.php';
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Hlavní stránka | Hotel Korilob</title>
</head> 
<body>
    <h1>Vítejte v Hotelu Korilob 🏨</h1>

    <!-- PODMÍNKA PRO ZOBRAZENÍ STAVU PŘIHLÁŠENÍ -->
    <?php if (isset($_SESSION['user_id'])): ?>
        
        <!-- Uživatel JE přihlášen -->
        <p>Ahoj, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>! Jsi úspěšně přihlášen/a. 🎉</p>
        
        <?php 
        // Zobrazíme roli a odkaz pouze v případě, že je uživatel administrátor (is_admin === 1)
        if (isset($_SESSION['is_admin']) &&$_SESSION['is_admin'] === 1) {
            echo <<<HTML
<p>Tvoje role: <em>administrátor</em> 🛡️</p>
<p><a href="admin/index.php" style="font-weight: bold; color: red;">👉 Vstoupit do Administrace</a></p>
HTML;
        } 
        ?>

        <p><a href="profile.php">Můj účet</a> | <a href="logout.php">Odhlásit se</a></p>
        
    <?php else: ?>
        
        <!-- Uživatel NENÍ přihlášen -->
        <p>Nejste přihlášeni.</p>
        <p><a href="login.php">Přihlásit se</a> | <a href="register.php">Registrovat se</a></p>

    <?php endif; ?>

    <hr>

    <h3>Naše nabídka pokojů</h3>

    <?php
    // Načteme z databáze pouze aktivní kategorie pokojů (is_active = 1)
    $roomsStmt =$pdo->query("SELECT * FROM room_categories WHERE is_active = 1");
    $activeRooms =$roomsStmt->fetchAll();
    ?>

    <?php if (!empty($activeRooms)): ?>
        <ul>
            <?php foreach ($activeRooms as$room): ?>
                <li style="margin-bottom: 20px;">
                    <strong><?= htmlspecialchars($room['name']) ?></strong> – 
                    <?= number_format($room['price_per_night'], 2, ',', ' ') ?> Kč / noc 
                    (Kapacita: <?= (int)$room['capacity'] ?> os.)
                    <br>
                    <small><?= htmlspecialchars($room['description']) ?></small>
                    <br><br>
                    <!-- 🆕 TLAČÍTKO PRO PŘESMĚROVÁNÍ NA REZERVACI -->
                    <a href="reservation.php?category_id=<?= $room['id'] ?>">
                        <button style="padding: 6px 12px; cursor: pointer;">Vytvořit rezervaci 📅</button>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>V nabídce zatím nejsou žádné dostupné pokoje.</p>
    <?php endif; ?>

</body>
</html>