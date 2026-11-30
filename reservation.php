<?php
// 1. Spustíme nebo obnovíme relaci (Session)
session_start();

// OCHRANA: Nepřihlášeného uživatele přesměrujeme na login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Načteme konfiguraci a objekt připojení $pdo ze složky config
require_once 'config/db.php';

$message = '';
$success = false;

// 2. Načteme ID pokoje z URL parametru (?category_id=1)
$categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

// 3. Dotaz do databáze na vybraný pokoj
$stmt = $pdo->prepare("SELECT * FROM room_categories WHERE id = :id");
$stmt->execute([':id' => $categoryId]);
$category = $stmt->fetch();

// Pokud pokoj v DB neexistuje, vrátíme uživatele zpět na hlavní stránku
if (!$category) {
    header('Location: index.php');
    exit;
}

// 4. Zpracování odeslaného formuláře (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $checkIn        = $_POST['check_in'];
    $checkOut       = $_POST['check_out'];
    $specialRequest = trim($_POST['special_request'] ?? ''); // 🆕 Načtení zvláštního přání

    $dateIn  = new DateTime($checkIn);
    $dateOut = new DateTime($checkOut);
    $today   = new DateTime('today');

    // Serverová validace dat
    if ($dateIn < $today) {
        $message = "Datum příjezdu nemůže být v minulosti!";
    } elseif ($dateOut <= $dateIn) {
        $message = "Datum odjezdu musí být až po datu příjezdu!";
    } else {
        // Výpočet počtu nocí a celkové ceny na backendu
        $interval   = $dateIn->diff($dateOut);
        $nights     = $interval->days;
        $totalPrice = $nights * $category['price_per_night'];

        try {
            // 🆕 Uložení rezervace vč. special_request
            $stmt = $pdo->prepare("
                INSERT INTO room_reservations (user_id, room_id, date_from, date_to, total_price, special_request, status)
                VALUES (:user_id, :room_id, :date_from, :date_to, :total_price, :special_request, 'pending')
            ");

            $stmt->execute([
                ':user_id'         => $_SESSION['user_id'],
                ':room_id'         => $categoryId,
                ':date_from'       => $checkIn,
                ':date_to'         => $checkOut,
                ':total_price'     => $totalPrice,
                ':special_request' => !empty($specialRequest) ? $specialRequest : null
            ]);

            $success = true;
            $message = "Rezervace byla úspěšně vytvořena! Počet nocí: $nights | Celková cena: " . number_format($totalPrice, 2, ',', ' ') . " Kč.";

        } catch (PDOException $e) {
            $message = "Chyba při ukládání rezervace: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Rezervace pokoje | Hotel Korilob</title>
</head>
<body>
    <p><a href="index.php">← Zpět na hlavní stránku</a></p>

    <h2>Rezervace pokoje: <?= htmlspecialchars($category['name']) ?></h2>
    <p><?= htmlspecialchars($category['description']) ?></p>
    <p><strong>Cena za noc:</strong> <?= number_format($category['price_per_night'], 2, ',', ' ') ?> Kč</p>
    <p><strong>Kapacita:</strong> <?= htmlspecialchars($category['capacity']) ?> osoby</p>

    <hr>

    <?php if (!empty($message)): ?>
        <p style="color: <?= $success ? 'green' : 'red' ?>;">
            <strong><?= htmlspecialchars($message) ?></strong>
        </p>
    <?php endif; ?>

    <?php if (!$success): ?>
        <form id="reservation-form" data-price="<?= (float)$category['price_per_night'] ?>" action="reservation.php?category_id=<?= $categoryId ?>" method="POST">
            <div>
                <label>Datum příjezdu (Check-in):</label><br>
                <input type="date" id="check_in" name="check_in" min="<?= date('Y-m-d') ?>" required>
            </div><br>

            <div>
                <label>Datum odjezdu (Check-out):</label><br>
                <input type="date" id="check_out" name="check_out" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
            </div><br>

            <!-- 🆕 Pole pro zvláštní přání hosta -->
            <div>
                <label>Zvláštní přání / Poznámka (volitelné):</label><br>
                <textarea name="special_request" rows="3" cols="40" placeholder="Např. dětská postýlka, pozdní příjezd..."></textarea>
            </div><br>

            <!-- Box pro živý výpočet přes JavaScript -->
            <div id="price-summary" style="display: none; background: #f0f0f0; padding: 12px; margin-bottom: 15px; border-radius: 6px;">
                <p>Počet nocí: <strong id="nights-count">0</strong></p>
                <p>Celková cena: <strong id="total-price-display">0</strong> Kč</p>
            </div>

            <button type="submit">Potvrdit a vytvořit rezervaci</button>
        </form>
    <?php else: ?>
        <p><a href="index.php"><button>Zpět na přehled pokojů</button></a></p>
    <?php endif; ?>

    <!-- Načtení externího JS skriptu ze složky assets/js -->
    <script src="assets/js/reservation.js"></script>
</body>
</html>