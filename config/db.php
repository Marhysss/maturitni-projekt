<?php
// --- REGION: Přihlašovací údaje k MySQL databázi v Laragonu ---
$host = "localhost";      // Adresa serveru (databáze běží lokálně na tvém PC)
$database = "hotel_db";   // Přesný název databáze z phpMyAdminu
$user = "root";           // Výchozí uživatelské jméno MySQL v Laragonu
$password = "";           // Výchozí heslo v Laragonu je prázdné
$charset = "utf8mb4";     // Kódování pro správné zobrazování češtiny a diakritiky

// DSN (Data Source Name) – textový návod pro PHP, který spojí typ DB (mysql), hostitele, název DB a kódování
$dsn = "mysql:host=$host;dbname=$database;charset=$charset";

// --- REGION: Konfigurace chování PDO ---
$options = [
    // Při jakékoliv SQL chybě vyhodí PDO výjimku (červenou chybu), což usnadní hledání chyby v kódu
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    
    // Data z DB se budou vracet jako asociativní pole (přistupujeme k nim přes názvy sloupců, např. $user['email'])
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    
    // Vypne emulaci připravených dotazů – vynutí reálné Prepared Statements přímo na databázi (ochrana proti SQL Injection)
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// --- REGION: Samotné připojení k databázi ---
try {
    // Vytvoření objektu PDO – tímto řádkem se otevře živé spojení s MySQL a uloží do proměnné $pdo
    $pdo = new PDO($dsn, $user, $password, $options);
} catch (PDOException $e) {
    // Pokud připojení selže (např. neběží MySQL v Laragonu), spadne kód sem a vypíše přesnou chybu
    echo "Connection failed: " . $e->getMessage();
}

?>