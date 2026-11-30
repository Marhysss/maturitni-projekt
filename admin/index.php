<?php
// Nastavíme relativní cestu ke kořenu admin/ a načteme bezpečnostní bránu + DB
$adminRoot = './';
require_once __DIR__ . '/includes/auth.php';

$message     = '';
$messageType = 'success';

// 1. ZPRACOVÁNÍ SCHVÁLENÍ / ZAMÍTNUTÍ REZERVACE (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['reservation_id'])) {
    
    // Ověření CSRF tokenu proti podvržení požadavku
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('Neplatný bezpečnostní token (CSRF)! Obnovte stránku a zkuste to znovu.');
    }

    $reservationId = (int)$_POST['reservation_id'];
    $action        = $_POST['action'];

    $newStatus = null;
    if ($action === 'confirm') {
        $newStatus = 'confirmed';
    } elseif ($action === 'cancel') {
        $newStatus = 'cancelled';
    }

    if ($newStatus && $reservationId > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE room_reservations SET status = :status WHERE id = :id");
            $stmt->execute([
                ':status' => $newStatus,
                ':id'     => $reservationId
            ]);

            $statusText  = ($newStatus === 'confirmed') ? 'schválena' : 'zamítnuta';
            $message     = "Rezervace #$reservationId byla úspěšně $statusText.";
            $messageType = 'success';
        } catch (PDOException $e) {
            $message     = "Chyba při změně stavu: " . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// 2. STATISTIKY PRO DASHBOARD
$stats = [
    'total'      => (int)$pdo->query("SELECT COUNT(*) FROM room_reservations")->fetchColumn(),
    'pending'    => (int)$pdo->query("SELECT COUNT(*) FROM room_reservations WHERE status = 'pending'")->fetchColumn(),
    'confirmed'  => (int)$pdo->query("SELECT COUNT(*) FROM room_reservations WHERE status = 'confirmed'")->fetchColumn(),
    'cancelled'  => (int)$pdo->query("SELECT COUNT(*) FROM room_reservations WHERE status = 'cancelled'")->fetchColumn(),
    'revenue'    => (float)($pdo->query("SELECT SUM(total_price) FROM room_reservations WHERE status = 'confirmed'")->fetchColumn() ?: 0),
    'categories' => (int)$pdo->query("SELECT COUNT(*) FROM room_categories")->fetchColumn(),
    'rooms'      => (int)$pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn(),
    'services'   => (int)$pdo->query("SELECT COUNT(*) FROM additional_service")->fetchColumn(),
    'users'      => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
];

// 3. NAČTENÍ POUZE ČEKAJÍCÍCH REZERVACÍ (FRONTY KE SCHVÁLENÍ)
// Řadíme ASC (od nejstarší), aby recepce odbavovala požadavky v pořadí, jak přišly
$stmt = $pdo->prepare("
    SELECT r.*, 
           u.username, u.name AS user_name, u.surname AS user_surname, u.email, u.phone,
           c.name AS category_name
    FROM room_reservations r
    LEFT JOIN users u ON r.user_id = u.id
    JOIN room_categories c ON r.room_id = c.id
    WHERE r.status = 'pending'
    ORDER BY r.created_at ASC
");
$stmt->execute();
$pendingReservations = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | Hotel Korilob</title>
</head>
<body>

    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <h1>Dashboard – Hotel Korilob 🏨</h1>

    <?php if (!empty($message)): ?>
        <p style="color: <?= $messageType === 'success' ? 'green' : 'red' ?>;">
            <strong><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></strong>
        </p>
    <?php endif; ?>

    <!-- PŘEHLED STATISTIK -->
    <h3>Přehled hotelu</h3>
    <div style="display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 25px;">
        <div style="border: 1px solid #ccc; padding: 12px 18px; border-radius: 6px;">
            <small>Čeká na schválení</small>
            <p style="font-size: 22px; font-weight: bold; color: orange; margin: 5px 0 0;"><?= $stats['pending'] ?></p>
        </div>
        <div style="border: 1px solid #ccc; padding: 12px 18px; border-radius: 6px;">
            <small>Potvrzené pobyty</small>
            <p style="font-size: 22px; font-weight: bold; color: green; margin: 5px 0 0;"><?= $stats['confirmed'] ?></p>
        </div>
        <div style="border: 1px solid #ccc; padding: 12px 18px; border-radius: 6px;">
            <small>Celkem rezervací</small>
            <p style="font-size: 22px; font-weight: bold; margin: 5px 0 0;"><?= $stats['total'] ?></p>
        </div>
        <div style="border: 1px solid #ccc; padding: 12px 18px; border-radius: 6px;">
            <small>Potvrzené tržby</small>
            <p style="font-size: 22px; font-weight: bold; color: green; margin: 5px 0 0;"><?= number_format($stats['revenue'], 2, ',', ' ') ?> Kč</p>
        </div>
    </div>

    <!-- ROZCESTNÍK MODULŮ -->
    <h3>Správa systému (Rozcestník)</h3>
    <div style="display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 25px;">
        <a href="reservations/index.php" style="text-decoration: none; color: inherit; border: 1px solid #888; padding: 15px; border-radius: 6px; min-width: 180px;">
            <strong>📅 Všechny rezervace</strong><br>
            <small>Archiv a kompletní přehled (<?= $stats['total'] ?>)</small>
        </a>

        <a href="categories/index.php" style="text-decoration: none; color: inherit; border: 1px solid #888; padding: 15px; border-radius: 6px; min-width: 180px;">
            <strong>🏷️ Kategorie pokojů</strong><br>
            <small>Typy pokojů a ceny (<?= $stats['categories'] ?>)</small>
        </a>

        <a href="rooms/index.php" style="text-decoration: none; color: inherit; border: 1px solid #888; padding: 15px; border-radius: 6px; min-width: 180px;">
            <strong>🛏️ Fyzické pokoje</strong><br>
            <small>Čísla pokojů a údržba (<?= $stats['rooms'] ?>)</small>
        </a>

        <a href="services/index.php" style="text-decoration: none; color: inherit; border: 1px solid #888; padding: 15px; border-radius: 6px; min-width: 180px;">
            <strong>🛎️ Doplňkové služby</strong><br>
            <small>Snídaně, wellness, parkování (<?= $stats['services'] ?>)</small>
        </a>

        <a href="users/index.php" style="text-decoration: none; color: inherit; border: 1px solid #888; padding: 15px; border-radius: 6px; min-width: 180px;">
            <strong>👥 Uživatelé</strong><br>
            <small>Účty hostů a admin práva (<?= $stats['users'] ?>)</small>
        </a>
    </div>

    <hr>

    <!-- FRONTA ČEKAJÍCÍCH REZERVACÍ -->
    <h3>⏳ Rezervace čekající na vyřízení (<?= count($pendingReservations) ?>)</h3>

    <?php if (!empty($pendingReservations)): ?>
        <table border="1" cellpadding="8" cellspacing="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Host</th>
                    <th>Kontakt</th>
                    <th>Kategorie pokoje</th>
                    <th>Termín</th>
                    <th>Cena</th>
                    <th>Zvláštní přání</th>
                    <th>Vytvořeno</th>
                    <th>Rozhodnutí</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pendingReservations as $res): ?>
                    <tr>
                        <td>#<?= (int)$res['id'] ?></td>
                        <td>
                            <?php if (!empty($res['user_name'])): ?>
                                <strong><?= htmlspecialchars($res['user_name'] . ' ' . $res['user_surname'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                                <small>@<?= htmlspecialchars($res['username'], ENT_QUOTES, 'UTF-8') ?></small>
                            <?php else: ?>
                                <em>(Smazaný uživatel)</em>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($res['email'])): ?>
                                <?= htmlspecialchars($res['email'], ENT_QUOTES, 'UTF-8') ?><br>
                                <?= htmlspecialchars($res['phone'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><strong><?= htmlspecialchars($res['category_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($res['date_from'], ENT_QUOTES, 'UTF-8') ?> → <?= htmlspecialchars($res['date_to'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format($res['total_price'], 2, ',', ' ') ?> Kč</td>
                        <td><?= htmlspecialchars($res['special_request'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($res['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form action="index.php" method="POST" style="display: inline-block;">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="reservation_id" value="<?= (int)$res['id'] ?>">
                                <input type="hidden" name="action" value="confirm">
                                <button type="submit" onclick="return confirm('Opravdu schválit rezervaci #<?= (int)$res['id'] ?>?');">🟢 Schválit</button>
                            </form>

                            <form action="index.php" method="POST" style="display: inline-block;">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="reservation_id" value="<?= (int)$res['id'] ?>">
                                <input type="hidden" name="action" value="cancel">
                                <button type="submit" onclick="return confirm('Opravdu zamítnout rezervaci #<?= (int)$res['id'] ?>?');">🔴 Zamítnout</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p style="color: green;">✅ Všechno je vyřízené! Momentálně tu nejsou žádné čekající rezervace.</p>
    <?php endif; ?>

</body>
</html>