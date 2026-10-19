<?php
// session_start() spustí nebo obnoví probíhající relaci.
// Musí být VŽDY na prvním řádku souboru před jakýmkoliv HTML výstupem, aby PHP mohlo pracovat se polem $_SESSION.
session_start();

// Načteme konfiguraci a objekt připojení $pdo ze složky config
require_once 'config/db.php';

// Pomocná proměnná pro ukládání chybových nebo informačních zpráv pro uživatele
$message = '';

// Zkontrolujeme, zda byl požadavek na stránku odeslán formulářem metodou POST (kliknutím na tlačítko)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Načteme vstupy z formuláře. 
    // Funkce trim() odstraní nechtěné mezery zčerstva napsané na začátku a na konci textu.
    $username = trim($_POST['username']);
    $name     = trim($_POST['name']);
    $surname  = trim($_POST['surname']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $password = $_POST['password']; // Heslo netrimujeme, mezera může být jeho platnou součástí

    // Validace na straně serveru: Ujistíme se, že povinná políčka nejsou prázdná
    if (!empty($username) && !empty($name) && !empty($surname) && !empty($email) && !empty($password)) {
        
        // 1. ZKONTROLUJEME, ZDA UŽ V DATABÁZI NEEXISTUJE STEJNÝ E-MAIL NEBO USERNAME
        // Pomocí zástupců :email a :username připravíme bezpečný dotaz.
        $checkStmt = $pdo->prepare("SELECT id, email, username FROM users WHERE email = :email OR username = :username");
        
        // Spustíme dotaz s předanými hodnotami z formuláře
        $checkStmt->execute([
            ':email'    => $email,
            ':username' => $username
        ]);
        
        // fetch() zkusí vytáhnout shodu. Pokud najde řádek, vrátil ho jako pole. Pokud ne, vrátí false.
        $existingUser = $checkStmt->fetch();

        if ($existingUser) {
            // Pokud uživatel existuje, zjistíme, co přesně je už zabrané, a napíšeme příslušnou hlášku.
            // Díky této předběžné kontrole nevypálíme číslo v AUTO_INCREMENT počítadle u ID!
            if ($existingUser['username'] === $username) {
                $message = "Toto uživatelské jméno je již zabrané!";
            } else {
                $message = "Tento e-mail je již zaregistrován!";
            }
        } else {

            // 2. USERNAME I E-MAIL JSOU VOLNÉ -> ZAHEŠUJEME HESLO A VLOŽÍME
            // password_hash() vytvoří bezpečný jednosměrný haš (heslo nikdy neukládáme v čistém textu!)
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            try {
                // Připravíme SQL dotaz INSERT pro vložení nového uživatele do tabulky users
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, name, surname, email, phone, password, role) 
                    VALUES (:username, :name, :surname, :email, :phone, :password, 'user')
                ");

                // Vykonáme zápis do databáze
                $stmt->execute([
                    ':username' => $username,
                    ':name'     => $name,
                    ':surname'  => $surname,
                    ':email'    => $email,
                    ':phone'    => $phone,
                    ':password' => $hashedPassword
                ]);

                // AUTOMATICKÉ PŘIHLÁŠENÍ PO REGISTRACI:
                // $pdo->lastInsertId() získá AUTO_INCREMENT ID nově vytvořeného uživatele z MySQL
                $_SESSION['user_id']   = $pdo->lastInsertId();
                $_SESSION['user_name'] = $name;
                $_SESSION['username']  = $username;
                $_SESSION['user_role'] = 'user'; // Nový uživatel dostává výchozí roli 'user'

                // Přesměrujeme uživatele na hlavní stránku index.php
                header('Location: index.php');
                exit; // Po přesměrování VŽDY ukončíme skript pomocí exit

            } catch (PDOException $e) {
                // Pokud by nastala jiná chyba při zápisu do databáze
                $message = "Chyba při registraci: " . $e->getMessage();
            }
        }
    } else {
        $message = "Vyplň všechna povinná pole!";
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Registrace | Hotel Korilob</title>
</head>
<body>
    <h2>Registrace účtu</h2>

    <!-- Výpis chybové nebo informační hlášky pro uživatele.
         htmlspecialchars() je bezpečnostní funkce převádějící speciální znaky na HTML entity (ochrana proti XSS útokům). -->
    <?php if (!empty($message)): ?>
        <p><strong><?php echo htmlspecialchars($message); ?></strong></p>
    <?php endif; ?>
    
    <!-- Formulář posílá data metodou POST na stejný soubor (register.php) -->
    <form action="register.php" method="POST">
        <div>
            <label>Uživatelské jméno pro přihlášení:</label><br>
            <input type="text" name="username" required> 
        </div><br>

        <div>
            <label>Jméno:</label><br>
            <input type="text" name="name" required> 
        </div><br>

        <div>
            <label>Příjmení:</label><br>
            <input type="text" name="surname" required> 
        </div><br>

        <div>
            <label>E-mail:</label><br>
            <input type="email" name="email" required> 
        </div><br>

        <div>
            <label>Telefon:</label><br>
            <input type="tel" name="phone" required>            
        </div><br>

        <div>
            <label>Heslo:</label><br>
            <input type="password" name="password" required> 
        </div><br>

        <div>
            <button type="submit">Registrovat</button>  
        </div><br>
    </form>

    <p>Už máš účet? <a href="login.php">Přihlaš se zde</a>.</p>
</body>
</html>