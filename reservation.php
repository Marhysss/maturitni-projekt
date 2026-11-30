<?php
// 1. Spustíme nebo obnovíme relaci (Session)
session_start();

// OCHRANA: Nepřihlášeného uživatele přesměrujeme na login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Vygenerujeme CSRF token, pokud ještě v session neexistuje
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Načteme konfiguraci a objekt připojení $pdo ze složky config
require_once 'config/db.php';

$message = '';
$success = false;

// 2. Načteme ID kategorie pokoje z URL parametru (?category_id=1)
$categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

// 3. Dotaz do databáze na vybranou kategorii + počet fyzických pokojů, které nejsou v údržbě
$stmt = $pdo->prepare("
    SELECT c.*, COUNT(r.id) AS operational_rooms
    FROM room_categories c
    LEFT JOIN rooms r ON r.category_id = c.id AND r.status = 'available'
    WHERE c.id = :id AND c.is_active = 1
    GROUP BY c.id
");
$stmt->execute([':id' => $categoryId]);
$category = $stmt->fetch();

// Pokud kategorie neexistuje, je skrytá, nebo má VŠECHNY pokoje v údržbě (operational_rooms === 0),
// vrátíme uživatele bezpečně zpět na hlavní stránku
if (!$category || (int)$category['operational_rooms'] <= 0) {
    header('Location: index.php');
    exit;
}

// 4. Zpracování odeslaného formuláře (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Kontrola CSRF tokenu proti podvržení požadavku
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('Neplatný bezpečnostní token (CSRF)! Obnovte stránku a zkuste to znovu.');
    }

    $checkIn        = trim($_POST['check_in'] ?? '');
    $checkOut       = trim($_POST['check_out'] ?? '');
    $specialRequest = trim($_POST['special_request'] ?? '');

    // Bezpečné načtení a ověření formátu datumu (YYYY-MM-DD)
    $dateIn  = DateTime::createFromFormat('Y-m-d', $checkIn);
    $dateOut = DateTime::createFromFormat('Y-m-d', $checkOut);
    $today   = new DateTime('today');

    if (!$dateIn || $dateIn->format('Y-m-d') !== $checkIn || !$dateOut || $dateOut->format('Y-m-d') !== $checkOut) {
        $message = "Neplatný formát data! Vyberte prosím datum z kalendáře.";
    } elseif ($dateIn < $today) {
        $message = "Datum příjezdu nemůže být v minulosti!";
    } elseif ($dateOut <= $dateIn) {
        // Pojistka proti odjezdu ve stejný den nebo dříve (minimálně 1 noc)
        $message = "Datum odjezdu musí být alespoň o 1 den později než datum příjezdu!";
    } else {
        try {
            // KROK A: Zjistíme aktuální počet provozuschopných pokojů (vyloučíme ty ve stavu 'maintenance')
            $capStmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM rooms 
                WHERE category_id = :category_id AND status = 'available'
            ");
            $capStmt->execute([':category_id' => $categoryId]);
            $operationalRooms = (int)$capStmt->fetchColumn();

            // KROK B: Spočítáme, kolik pokojů této kategorie už je ve zvoleném termínu zabraných
            // - Počítáme všechny rezervace kromě zrušených (status != 'cancelled'), tedy 'pending' i 'confirmed'
            // - Podmínka překryvu (date_from < :check_out AND date_to > :check_in) používá OSTRÁ znaménka (< a >):
            //   Pokud 1. host odjíždí 28.11. (do 11:00) a 2. host přijíždí 28.11. (od 15:00),
            //   podmínka '2026-11-28' > '2026-11-28' je NEPRAVDA -> nehlásí kolizi a dovolí rezervaci v ten samý den!
            $overlapStmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM room_reservations 
                WHERE room_id = :category_id 
                  AND status != 'cancelled'
                  AND date_from < :check_out 
                  AND date_to > :check_in
            ");
            $overlapStmt->execute([
                ':category_id' => $categoryId,
                ':check_out'   => $checkOut,
                ':check_in'    => $checkIn
            ]);
            $bookedRooms = (int)$overlapStmt->fetchColumn();

            // KROK C: Výpočet zbývajících volných pokojů pro tento konkrétní termín
            $freeRooms = $operationalRooms - $bookedRooms;

            if ($freeRooms <= 0) {
                $message = "Je nám líto, ale v termínu od " . $dateIn->format('d. m. Y') . " do " . $dateOut->format('d. m. Y') . " jsou již všechny dostupné pokoje této kategorie obsazené. Zkuste prosím jiný termín.";
            } else {
                // Výpočet počtu nocí a celkové ceny na backendu (nikdy nevěříme ceně z JS)
                $interval   = $dateIn->diff($dateOut);
                $nights     = $interval->days;
                $totalPrice = $nights * (float)$category['price_per_night'];

                // Uložení rezervace do databáze se stavem 'pending' (čeká na schválení recepcí/adminem)
                $insertStmt = $pdo->prepare("
                    INSERT INTO room_reservations (user_id, room_id, date_from, date_to, total_price, special_request, status)
                    VALUES (:user_id, :room_id, :date_from, :date_to, :total_price, :special_request, 'pending')
                ");

                $insertStmt->execute([
                    ':user_id'         => $_SESSION['user_id'],
                    ':room_id'         => $categoryId,
                    ':date_from'       => $checkIn,
                    ':date_to'         => $checkOut,
                    ':total_price'     => $totalPrice,
                    ':special_request' => $specialRequest !== '' ? $specialRequest : null
                ]);

                $success = true;
                $message = "Rezervace byla úspěšně vytvořena! Počet nocí: $nights | Celková cena: " . number_format($totalPrice, 2, ',', ' ') . " Kč.";
            }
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

    <h2>Rezervace pokoje: <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></h2>
    <p><?= htmlspecialchars($category['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
    <p><strong>Cena za noc:</strong> <?= number_format((float)$category['price_per_night'], 2, ',', ' ') ?> Kč</p>
    <p><strong>Kapacita pokoje:</strong> <?= (int)$category['capacity'] ?> osoby | <strong>Provozuschopných pokojů v hotelu:</strong> <?= (int)$category['operational_rooms'] ?> ks</p>

    <!-- Informační box s hotelovými pravidly Check-in / Check-out -->
    <div style="background: #eef6ff; border-left: 4px solid #2b6cb0; padding: 10px 14px; margin: 12px 0; max-width: 520px;">
        <strong>🕒 Provozní časy ubytování:</strong><br>
        • <strong>Příjezd (Check-in):</strong> od <strong>15:00</strong><br>
        • <strong>Odjezd (Check-out):</strong> do <strong>11:00</strong> <em>(okno 11:00–15:00 slouží k úklidu a přípravě pokoje pro další hosty)</em>
    </div>

    <hr>

    <?php if (!empty($message)): ?>
        <p style="color: <?= $success ? 'green' : 'red' ?>;">
            <strong><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></strong>
        </p>
    <?php endif; ?>

    <?php if (!$success): ?>
        <form id="reservation-form" data-price="<?= (float)$category['price_per_night'] ?>" action="reservation.php?category_id=<?= $categoryId ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

            <div>
                <label>Datum příjezdu (Check-in od 15:00):</label><br>
                <input type="date" id="check_in" name="check_in" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($_POST['check_in'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div><br>

            <div>
                <label>Datum odjezdu (Check-out do 11:00):</label><br>
                <input type="date" id="check_out" name="check_out" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= htmlspecialchars($_POST['check_out'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div><br>

            <!-- Pole pro zvláštní přání hosta -->
            <div>
                <label>Zvláštní přání / Poznámka (volitelné):</label><br>
                <textarea name="special_request" rows="3" cols="40" placeholder="Např. dětská postýlka, pozdní příjezd..."><?= htmlspecialchars($_POST['special_request'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div><br>

            <!-- Box pro živý výpočet přes JavaScript (assets/js/reservation.js) -->
            <div id="price-summary" style="display: none; background: #f0f0f0; padding: 12px; margin-bottom: 15px; border-radius: 6px;">
                <p>Počet nocí: <strong id="nights-count">0</strong></p>
                <p>Celková cena: <strong id="total-price-display">0</strong> Kč</p>
            </div>

            <button type="submit">Potvrdit a vytvořit rezervaci</button>
        </form>
    <?php else: ?>
        <p>
            <a href="profile.php"><button type="button">Zobrazit moje rezervace</button></a>
            <a href="index.php"><button type="button">Zpět na přehled pokojů</button></a>
        </p>
    <?php endif; ?>

    <!-- Načtení externího JS skriptu ze složky assets/js -->
    <script src="assets/js/reservation.js"></script>
</body>
</html>