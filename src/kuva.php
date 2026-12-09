<?php
require "istunto.php";

$stmt = $pdo->prepare("SELECT Kuva_lisaaja, Kuva_tiedosto, Kuva_tila FROM Kuva WHERE Kuva_ID = ?");
$stmt->execute([(int)($_GET["id"] ?? 0)]);
$kuva = $stmt->fetch();
$k = kayttaja();

// Hyväksymätön kuva näkyy vain lisääjälle ja ylläpidolle
$saa = $kuva && ($kuva["Kuva_tila"] === "approved"
    || on_admin($k)
    || ($k && (int)$k["User_ID"] === (int)$kuva["Kuva_lisaaja"]));

$polku = $saa ? UPLOAD_KANSIO . "/" . basename($kuva["Kuva_tiedosto"]) : "";
if (!$saa || !is_file($polku)) {
    http_response_code(404);
    exit("Kuvaa ei löydy.");
}

header("Content-Type: " . (new finfo(FILEINFO_MIME_TYPE))->file($polku));
header("Content-Length: " . filesize($polku));
header("X-Content-Type-Options: nosniff");
header("Cache-Control: private, no-store");
readfile($polku);
