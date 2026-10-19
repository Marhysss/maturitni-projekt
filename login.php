<?php
// session_start() spustí nebo obnoví probíhající relaci.
// Musí být ÚPLNĚ NAHOŘE před jakýmkoliv HTML výstupem, aby PHP mohlo pracovat se $_SESSION.
session_start();

// OCHRANA: Pokud už je uživatel přihlášený (existuje klíč 'user_id' v session),
// nemá smysl ho pouštět na přihlašovací formulář -> rovnou ho přesměrujeme na hlavní stránku index.php
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit; // Vždy použijeme exit po přesměrování, aby PHP ihned ukončilo vykonávání skriptu
}

// Načteme konfiguraci a objekt připojení $pdo ze složky config
require_once 'config/db.php';

// Proměnná pro chybové zprávy, které se zobrazí uživateli pod nadpisem
$message = '';

// Zkontrolujeme, zda byl požadavek na stránku poslán formulářem metodou POST (kliknutím na tlačítko)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Načteme vstupy z formuláře. 
    // trim() odstraní z přihlašovacího jména/e-mailu nechtěné mezery na začátku a na konci.
    $loginInput = trim($_POST['login_input']);
    $password   = $_POST['password']; // Heslo netrimujeme, mezera může být jeho platnou součástí

    // Validace: Ujistíme se, že uživatel nenechal žádné políčko prázdné
    if (!empty($loginInput) && !empty($password)) {
        
        // PREPARED STATEMENT (Připravený dotaz):
        // Hledáme v DB uživatele, jehož username NEBO email se shoduje se zadanou hodnotou.
        // Dvě různé nálepky (:login_user a :login_email) používáme kvůli reálným prepared statements v MySQL.
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :login_user OR email = :login_email");
        
        // Spustíme dotaz s bezpečně předanými proměnnými (ochrana proti SQL Injection)
        $stmt->execute([
            ':login_user'  => $loginInput,
            ':login_email' => $loginInput
        ]);
        
        // fetch() vytáhne z databáze nalezený řádek jako asociativní pole $user (nebo vrátí false, pokud nic nenašel)
        $user = $stmt->fetch();

        // BEZPEČNOSTNÍ KONTROLA:
        // 1. $user -> Zkontrolujeme, zda uživatel s tímto jménem/e-mailem vůbec v DB existuje.
        // 2. password_verify($password, $user['password']) -> Porovná zadané heslo v čistém textu s hašem uloženým v DB.
        if ($user && password_verify($password, $user['password'])) {
            
            // Heslo je správné! Uložíme důležité údaje uživatele do $_SESSION skříňky na serveru.
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['user_role'] = $user['role'];

            // Přesměrujeme přihlášeného uživatele na hlavní stránku webu
            header('Location: index.php');
            exit;

        } else {
            // BEZPEČNOSTNÍ BEST-PRACTICE: 
            // Vypíšeme univerzální hlášku a neříkáme přesně, zda byl špatně e-mail, nebo heslo.
            // Zamezíme tím útočníkům v hádání, jaké účty u nás na webu existují.
            $message = "Neplatné jméno/e-mail nebo heslo!";
        }

    } else {
        $message = "Vyplň přihlašovací údaje!";
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Přihlášení | Hotel Korilob</title>
</head>
<body>
    <h2>Přihlášení do účtu</h2>

    <!-- Výpis chybové zprávy. Funkce htmlspecialchars() převádí speciální znaky na HTML entity (ochrana proti XSS). -->
    <?php if (!empty($message)): ?>
        <p><strong><?php echo htmlspecialchars($message); ?></strong></p>
    <?php endif; ?>

    <!-- Formulář posílá data metodou POST na tento stejný skript login.php -->
    <form action="login.php" method="POST">
        <div>
            <label>Uživatelské jméno nebo E-mail:</label><br>
            <!-- Atribut name="login_input" určí, pod jakým klíčem data najdeme v PHP v pole $_POST['login_input'] -->
            <input type="text" name="login_input" required>
        </div><br>

        <div>
            <label>Heslo:</label><br>
            <input type="password" name="password" required>
        </div><br>

        <div>
            <button type="submit">Přihlásit se</button>
        </div><br>
    </form>

    <p>Nemáš ještě účet? <a href="register.php">Zaregistruj se zde</a>.</p>
</body>
</html>