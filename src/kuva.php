<?php
require_once "Yhteys.php";
require_once "Oikeudet.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$stmt = $pdo->prepare("SELECT Kuva_data, Kuva_mime, Kuva_tila, Kuva_lisaaja FROM Karttakuvat WHERE Kuva_ID = ?");
$stmt->execute([$id]);
$kuva = $stmt->fetch(PDO::FETCH_ASSOC);
$k = nykyinen_kayttaja();

// Hyväksytyt kuvat näkyvät kaikille. Muut näkyvät vain lisääjälle ja ylläpitäjälle.
$saa = $kuva && $kuva["Kuva_data"] && (
    $kuva["Kuva_tila"] === "Hyväksytty"
    || ($k && ((int)$k["User_ID"] === (int)$kuva["Kuva_lisaaja"] || on_admin()))
);

if (!$saa) {
    http_response_code(404);
    exit;
}

header("Content-Type: " . $kuva["Kuva_mime"]);
header("Content-Length: " . strlen($kuva["Kuva_data"]));
header("X-Content-Type-Options: nosniff");
echo $kuva["Kuva_data"];
