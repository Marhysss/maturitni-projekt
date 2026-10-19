<?php
// 1. Spustíme nebo obnovíme relaci
session_start();

// OCHRANA: Pokud uživatel není přihlášený, přesměrujeme ho na login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/db.php';

$userId  = $_SESSION['user_id'];
$message = '';
$success = false;

// 2. NAČTENÍ AKTUÁLNÍCH ÚDAJŮ UŽIVATELE Z DATABÁZE
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: logout.php');
    exit;
}

// 3. ZPRACOVÁNÍ FORMULÁŘE PRO ÚPRAVU PROFILU (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $username = trim($_POST['username']);
    $name     = trim($_POST['name']);
    $surname  = trim($_POST['surname']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $password = $_POST['password']; // Volitelné nové heslo

    if (!empty($username) && !empty($name) && !empty($surname) && !empty($email)) {
        
        // KONTROLA DUPLICITY: Ověříme, zda nick nebo e-mail nepoužívá JINÝ uživatel (id != :user_id)
        $checkStmt = $pdo->prepare("
            SELECT id FROM users 
            WHERE (email = :email OR username = :username) AND id != :id
        ");
        $checkStmt->execute([
            ':email'    => $email,
            ':username' => $username,
            ':id'       => $userId
        ]);

        if ($checkStmt->fetch()) {
            $message = "Tento e-mail nebo uživatelské jméno již používá někdo jiný!";
        } else {
            try {
                // Pokud uživatel vyplnil i nové heslo, zahešujeme ho
                if (!empty($password)) {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $updateStmt = $pdo->prepare("
                        UPDATE users 
                        SET username = :username, name = :name, surname = :surname, 
                            email = :email, phone = :phone, password = :password 
                        WHERE id = :id
                    ");
                    $updateStmt->execute([
                        ':username' => $username,
                        ':name'     => $name,
                        ':surname'  => $surname,
                        ':email'    => $email,
                        ':phone'    => $phone,
                        ':password' => $hashedPassword,
                        ':id'       => $userId
                    ]);
                } else {
                    // Pokud heslo nezadával, aktualizujeme jen běžné údaje
                    $updateStmt = $pdo->prepare("
                        UPDATE users 
                        SET username = :username, name = :name, surname = :surname, 
                            email = :email, phone = :phone 
                        WHERE id = :id
                    ");
                    $updateStmt->execute([
                        ':username' => $username,
                        ':name'     => $name,
                        ':surname'  => $surname,
                        ':email'    => $email,
                        ':phone'    => $phone,
                        ':id'       => $userId
                    ]);
                }

                // Aktualizujeme data v SESSION, aby se hned projevila např. na index.php
                $_SESSION['user_name'] = $name;
                $_SESSION['username']  = $username;

                // Obnovíme proměnnou $user s novými daty
                $user['username'] = $username;
                $user['name']     = $name;
                $user['surname']  = $surname;
                $user['email']    = $email;
                $user['phone']    = $phone;

                $success = true;
                $message = "Profil byl úspěšně aktualizován!";

            } catch (PDOException $e) {
                $message = "Chyba při aktualizaci: " . $e->getMessage();
            }
        }
    } else {
        $message = "Vyplň všechna povinná pole!";
    }
}

// 4. NAČTENÍ HISTORIE REZERVACÍ UŽIVATELE (JOIN s room_categories kvůli názvu pokoje)
$stmtRes = $pdo->prepare("
    SELECT r.*, c.name AS room_name 
    FROM room_reservations r 
    JOIN room_categories c ON r.room_id = c.id 
    WHERE r.user_id = :user_id 
    ORDER BY r.created_at DESC
");
$stmtRes->execute([':user_id' => $userId]);
$myReservations = $stmtRes->fetchAll();
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Můj účet | Hotel Korilob</title>
</head>
<body>
    <p><a href="index.php">← Zpět na hlavní stránku</a></p>

    <h1>Osobní profil: @<?= htmlspecialchars($user['username']) ?></h1>

    <?php if (!empty($message)): ?>
        <p style="color: <?= $success ? 'green' : 'red' ?>;">
            <strong><?= htmlspecialchars($message) ?></strong>
        </p>
    <?php endif; ?>

    <!-- FORMULÁŘ PRO ÚPRAVU ÚDAJŮ -->
    <h3>Úprava osobních údajů</h3>
    <form action="profile.php" method="POST">
        <input type="hidden" name="update_profile" value="1">

        <div>
            <label>Uživatelské jméno (nick):</label><br>
            <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
        </div><br>

        <div>
            <label>Jméno:</label><br>
            <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
        </div><br>

        <div>
            <label>Příjmení:</label><br>
            <input type="text" name="surname" value="<?= htmlspecialchars($user['surname']) ?>" required>
        </div><br>

        <div>
            <label>E-mail:</label><br>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
        </div><br>

        <div>
            <label>Telefon:</label><br>
            <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone']) ?>">
        </div><br>

        <div>
            <label>Nové heslo (ponech prázdné, pokud nechceš měnit):</label><br>
            <input type="password" name="password" placeholder="••••••••">
        </div><br>

        <button type="submit">Uložit změny</button>
    </form>

    <hr>

    <!-- TABULKA S REZERVACEMI UŽIVATELE -->
    <h3>Moje rezervace</h3>

    <?php if (!empty($myReservations)): ?>
        <table border="1" cellpadding="8" cellspacing="0">
            <thead>
                <tr>
                    <th>Pokoj</th>
                    <th>Příjezd (Check-in)</th>
                    <th>Odjezd (Check-out)</th>
                    <th>Celková cena</th>
                    <th>Stav</th>
                    <th>Vytvořeno</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($myReservations as $res): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($res['room_name']) ?></strong></td>
                        <td><?= htmlspecialchars($res['date_from']) ?></td>
                        <td><?= htmlspecialchars($res['date_to']) ?></td>
                        <td><?= number_format($res['total_price'], 2, ',', ' ') ?> Kč</td>
                        <td>
                            <?php if ($res['status'] === 'pending'): ?>
                                <span style="color: orange;">⏳ Čeká na vyřízení</span>
                            <?php elseif ($res['status'] === 'confirmed'): ?>
                                <span style="color: green;">✅ Potvrzeno</span>
                            <?php else: ?>
                                <span style="color: red;">❌ Zrušeno</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($res['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>Zatím nemáš vytvořené žádné rezervace. <a href="index.php">Vyber si pokoj!</a></p>
    <?php endif; ?>

</body>
</html>