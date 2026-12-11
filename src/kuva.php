<?php
// Näyttää uploads-kansiossa olevan kuvan: kuva.php?id=123
session_start();
require_once "Yhteys.php";
require_once "Oikeudet.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$stmt = $pdo->prepare("SELECT Kuva_lisaaja, Kuva_polku, Kuva_tila FROM Karttakuvat WHERE Kuva_ID = ?");
$stmt->execute([$id ?: 0]);
$kuva = $stmt->fetch(PDO::FETCH_ASSOC);

$saaNahda = $kuva && $kuva["Kuva_tila"] === "Hyväksytty";

// Muut kuin hyväksytyt näkyvät vain lisääjälle ja ylläpitäjälle (User_tiering 2)
if ($kuva && !$saaNahda && ($kayttaja = nykyinen_kayttaja())) {
    $stmt = $pdo->prepare("SELECT User_tiering FROM `User` WHERE User_ID = ?");
    $stmt->execute([$kayttaja["User_ID"]]);
    $saaNahda = (int)$kuva["Kuva_lisaaja"] === (int)$kayttaja["User_ID"] || (int)$stmt->fetchColumn() === 2;
}

$tiedosto = $saaNahda ? __DIR__ . "/uploads/" . basename($kuva["Kuva_polku"]) : "";
if ($tiedosto === "" || !is_file($tiedosto)) {
    http_response_code(404);
    exit;
}

header("Content-Type: " . getimagesize($tiedosto)["mime"]);
header("Content-Length: " . filesize($tiedosto));
header("X-Content-Type-Options: nosniff");
readfile($tiedosto);
