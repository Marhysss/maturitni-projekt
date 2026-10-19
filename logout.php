<?php
// session_start() je nutné pro přístup k proměnným relace.
// MUSÍ být vždy na prvním řádku před jakýmkoli HTML nebo jiným výstupem.
session_start();

// session_unset() odstraní VŠECHNY proměnné registrované v aktuální relaci.
// Neznamená to, že by se zničil soubor sezení (ten maže až session_destroy()).
session_unset();

// session_destroy() zničí data relace (nejčastěji smaže soubor .sess_...). 
// Tím dojde ke skutečnému odhlášení uživatele.
session_destroy();

// Přesměrujeme uživatele zpět na přihlašovací stránku login.php
header('Location: login.php');

// exit() zajistí, že skript se dál nebude vykonávat a tím zabrání možným bezpečnostním problémům.
exit;