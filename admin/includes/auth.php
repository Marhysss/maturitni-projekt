<?php
// Spustíme nebo obnovíme relaci
session_start();

// Výchozí relativní cesta ke kořenu složky admin/ (pokud ji soubor nenastavil předem)
$adminRoot = $adminRoot ?? './';

// BEZPEČNOSTNÍ BRÁNA: Přístup jen pro přihlášeného administrátora (is_admin === 1)
if (!isset($_SESSION['user_id']) || (int)($_SESSION['is_admin'] ?? 0) !== 1) {
    header('Location: ' . $adminRoot . '../index.php');
    exit;
}

// Připojení databáze (konstanta __DIR__ zajistí, že cesta funguje z jakékoliv podsložky)
require_once __DIR__ . '/../../config/db.php';

// Generování CSRF tokenu pro ochranu všech POST formulářů v administraci
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

