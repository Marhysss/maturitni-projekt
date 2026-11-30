<?php
// Spustíme nebo obnovíme relaci (Session) – musí být vždy před jakýmkoliv HTML výstupem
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
        <p>Ahoj, <strong><?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?></strong>! Jsi úspěšně přihlášen/a. 🎉</p>
        
        <?php 
        // Zobrazíme roli a odkaz pouze v případě, že je uživatel administrátor (is_admin === 1)
        if (isset($_SESSION['is_admin']) && (int)$_SESSION['is_admin'] === 1): ?>
            <p>Tvoje role: <em>administrátor</em> 🛡️</p>
            <p><a href="admin/index.php" style="font-weight: bold; color: red;">👉 Vstoupit do Administrace</a></p>
        <?php endif; ?>

        <p><a href="profile.php">Můj účet</a> | <a href="logout.php">Odhlásit se</a></p>
        
    <?php else: ?>
        
        <!-- Uživatel NENÍ přihlášen -->
        <p>Nejste přihlášeni.</p>
        <p><a href="login.php">Přihlásit se</a> | <a href="register.php">Registrovat se</a></p>

    <?php endif; ?>

    <hr>

    <h3>Naše nabídka pokojů</h3>
    <p><small>🕒 Standardní časy hotelu: <strong>Příjezd (Check-in) od 15:00</strong> | <strong>Odjezd (Check-out) do 11:00</strong></small></p>

    <?php
    // Načteme z databáze pouze takové kategorie, které:
    // 1. jsou aktivní v nabídce (c.is_active = 1)
    // 2. mají pod sebou v tabulce 'rooms' ALESPOŇ JEDEN fyzický pokoj ve stavu 'available' (nejsou všechny v údržbě)
    $roomsStmt = $pdo->query("
        SELECT c.*, COUNT(r.id) AS available_rooms
        FROM room_categories c
        INNER JOIN rooms r ON r.category_id = c.id AND r.status = 'available'
        WHERE c.is_active = 1
        GROUP BY c.id
        HAVING available_rooms > 0
        ORDER BY c.id ASC
    ");
    $activeRooms = $roomsStmt->fetchAll();
    ?>

    <?php if (!empty($activeRooms)): ?>
        <ul>
            <?php foreach ($activeRooms as $room): ?>
                <li style="margin-bottom: 20px;">
                    <strong><?= htmlspecialchars($room['name'], ENT_QUOTES, 'UTF-8') ?></strong> – 
                    <?= number_format((float)$room['price_per_night'], 2, ',', ' ') ?> Kč / noc 
                    (Kapacita: <?= (int)$room['capacity'] ?> os. | V provozu: <?= (int)$room['available_rooms'] ?> ks)
                    <br>
                    <small><?= htmlspecialchars($room['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                    <br><br>
                    <!-- Tlačítko pro přesměrování na rezervační formulář konkrétní kategorie -->
                    <a href="reservation.php?category_id=<?= (int)$room['id'] ?>">
                        <button type="button" style="padding: 6px 12px; cursor: pointer;">Vytvořit rezervaci 📅</button>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>V nabídce momentálně nejsou žádné dostupné pokoje (všechny jsou obsazené nebo v údržbě).</p>
    <?php endif; ?>

</body>
</html>