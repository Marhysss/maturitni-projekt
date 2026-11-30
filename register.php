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
    $address  = trim($_POST['address'] ?? ''); // 🆕 Bydliště hosta (pro ubytovací knihu)
    $password = $_POST['password']; // Heslo netrimujeme, mezera může být jeho platnou součástí

    // Validace na straně serveru: Ujistíme se, že povinná políčka nejsou prázdná
    if (!empty($username) && !empty($name) && !empty($surname) && !empty($email) && !empty($password)) {
        
        // 1. ZKONTROLUJEME, ZDA UŽ V DATABÁZI NEEXISTUJE STEJNÝ E-MAIL NEBO USERNAME
        $checkStmt = $pdo->prepare("SELECT id, email, username FROM users WHERE email = :email OR username = :username");
        
        $checkStmt->execute([
            ':email'    => $email,
            ':username' => $username
        ]);
        
        $existingUser = $checkStmt->fetch();

        if ($existingUser) {
            if ($existingUser['username'] === $username) {
                $message = "Toto uživatelské jméno je již zabrané!";
            } else {
                $message = "Tento e-mail je již zaregistrován!";
            }
        } else {

            // 2. USERNAME I E-MAIL JSOU VOLNÉ -> ZAHEŠUJEME HESLO A VLOŽÍME
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            try {
                // 🆕 Změna v INSERT dotazu: Zápis address, is_admin (0) a is_active (1)
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, name, surname, email, phone, address, password, is_admin, is_active) 
                    VALUES (:username, :name, :surname, :email, :phone, :address, :password, 0, 1)
                ");

                // Vykonáme zápis do databáze
                $stmt->execute([
                    ':username' => $username,
                    ':name'     => $name,
                    ':surname'  => $surname,
                    ':email'    => $email,
                    ':phone'    => $phone,
                    ':address'  => $address,
                    ':password' => $hashedPassword
                ]);

                // AUTOMATICKÉ PŘIHLÁŠENÍ PO REGISTRACI:
                $_SESSION['user_id']   = $pdo->lastInsertId();
                $_SESSION['user_name'] = $name;
                $_SESSION['username']  = $username;
                $_SESSION['is_admin']  = 0; // 🆕 Nový uživatel má defaultně is_admin = 0 (není admin)

                // Přesměrujeme uživatele na hlavní stránku index.php
                header('Location: index.php');
                exit; // Po přesměrování VŽDY ukončíme skript pomocí exit

            } catch (PDOException $e) {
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

    <?php if (!empty($message)): ?>
        <p><strong><?php echo htmlspecialchars($message); ?></strong></p>
    <?php endif; ?>
    
    <form action="register.php" method="POST">
        <div>
            <label>Uživatelské jméno pro přihlášení *:</label><br>
            <input type="text" name="username" required> 
        </div><br>

        <div>
            <label>Jméno *:</label><br>
            <input type="text" name="name" required> 
        </div><br>

        <div>
            <label>Příjmení *:</label><br>
            <input type="text" name="surname" required> 
        </div><br>

        <div>
            <label>E-mail *:</label><br>
            <input type="email" name="email" required> 
        </div><br>

        <div>
            <label>Telefon:</label><br>
            <input type="tel" name="phone">             
        </div><br>

        <div>
            <!-- 🆕 Nové pole pro bydliště -->
            <label>Adresa (Bydliště):</label><br>
            <input type="text" name="address" placeholder="Ulice č.p., Město">
        </div><br>

        <div>
            <label>Heslo *:</label><br>
            <input type="password" name="password" required> 
        </div><br>

        <div>
            <button type="submit">Registrovat</button>  
        </div><br>
    </form>

    <p>Už máš účet? <a href="login.php">Přihlaš se zde</a>.</p>
</body>
</html>