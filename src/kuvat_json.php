<?php
// Hyväksytyt kuvat kartalle
require_once "Yhteys.php";

$kuvat = $pdo->query(
    "SELECT k.Kuva_ID AS id, k.Kuva_otsikko AS otsikko, k.Kuva_desc AS kuvaus,
            k.Kuva_lisaaja AS julkaisija_id,
            COALESCE(NULLIF(u.User_nimimerkki, ''), u.User_etunimi) AS julkaisija,
            k.Kuva_aika AS aika,
            k.Kuva_n AS n, k.Kuva_s AS s, k.Kuva_w AS w, k.Kuva_e AS e
     FROM Karttakuvat k
     LEFT JOIN `User` u ON u.User_ID = k.Kuva_lisaaja
     WHERE k.Kuva_tila = 'Hyväksytty'"
)->fetchAll(PDO::FETCH_ASSOC);

foreach ($kuvat as &$kuva) {
    $kuva["aika"] = date("j.n.Y H:i", strtotime($kuva["aika"]));
}
unset($kuva);

header("Content-Type: application/json; charset=utf-8");
echo json_encode($kuvat);
