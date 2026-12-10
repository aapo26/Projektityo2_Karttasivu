<?php
// Palauttaa hyväksyttyjen kuvien tiedot (ei kuvadataa) kartalle
require_once "Yhteys.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

$rivit = $pdo->query(
    "SELECT Kuva_ID AS id, Kuva_otsikko AS otsikko, Kuva_desc AS kuvaus,
            Kuva_n AS n, Kuva_s AS s, Kuva_w AS w, Kuva_e AS e
     FROM Karttakuvat
     WHERE Kuva_tila = 'Hyväksytty' AND Kuva_n IS NOT NULL AND Kuva_data IS NOT NULL"
)->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($rivit, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
