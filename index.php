<?php
// session_start() musí být VŽDY na prvním řádku souboru před jakýmkoliv HTML výstupem.
// Načte nebo založí relaci (Session), abychom věděli, kdo k nám na web přišel.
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

    <!-- PODMÍNKA PRO ZOBRAZENÍ STAVU PŘIHLÁŠENÍ:
         Funkce isset() zkontroluje, zda v proměnné $_SESSION existuje klíč 'user_id'. -->
    <?php if (isset($_SESSION['user_id'])): ?>
        
        <!-- Uživatel JE přihlášen:
             Pomocí zkráceného zápisu (což je to stejné jako echo) se nám vypíše jméno, přezdívka a role přihlášeného uživatele. htmlspecialchars() je bezpečnostní funkce, která chrání web před XSS útokem. -->
        <p>Ahoj, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>! Jsi úspěšně přihlášen/a. 🎉</p>
        <p>Tvoje role: <em><?= htmlspecialchars($_SESSION['user_role']) ?></em></p>
        
        <!-- Odkaz na skript, který zničí relaci a odhlásí uživatele -->
        <a href="logout.php">Odhlásit se</a>
        <br><br><br>
        <a href="profile.php">Můj účet</a>
        
    <?php else: ?>
        
        <!-- Uživatel NENÍ přihlášen:
             Zobrazíme mu výchozí zprávu a odkazy na přihlašovací a registrační formulář. -->
        <p>Nejste přihlášeni.</p>
        <a href="login.php">Přihlásit se</a> | <a href="register.php">Registrovat se</a>

    <?php endif; ?>

    <hr>

    <h3>Naše nabídka pokojů</h3>
    <p>Tady brzy vytáhneme data z tabulky room_categories! presne tak to je 🚀</p>
</body>
</html>