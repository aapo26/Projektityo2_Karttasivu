<?php
// Palauttaa hyväksyttyjen kuvien tiedot (ei kuvadataa) kartalle
require_once "Yhteys.php";

// Tietokannan aikaleimat ovat UTC-aikaa (MySQL-kontin oletus). Näytetään Suomen aikaa.
const TIETOKANNAN_AIKAVYOHYKE = "UTC";
const NAYTETTAVA_AIKAVYOHYKE = "Europe/Helsinki";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

$rivit = $pdo->query(
    "SELECT k.Kuva_ID AS id, k.Kuva_otsikko AS otsikko, k.Kuva_desc AS kuvaus,
            k.Kuva_n AS n, k.Kuva_s AS s, k.Kuva_w AS w, k.Kuva_e AS e,
            k.Kuva_aika AS aika, u.User_nimimerkki AS nimimerkki, u.User_etunimi AS etunimi, u.User_sukunimi AS sukunimi
     FROM Karttakuvat k
     LEFT JOIN User u ON u.User_ID = k.Kuva_lisaaja
     WHERE k.Kuva_tila = 'Hyväksytty' AND k.Kuva_n IS NOT NULL AND k.Kuva_data IS NOT NULL
     ORDER BY k.Kuva_ID DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$tulos = [];
foreach ($rivit as $r) {
    // Julkaisija: etunimi ja sukunimen alkukirjain (yksityisyyden vuoksi)
    $julkaisija = "Tuntematon";
    if (($r["nimimerkki"] ?? "") !== "") {
        $julkaisija = $r["nimimerkki"];
    } elseif ($r["etunimi"] !== null) {
        $alkukirjain = preg_match('/^./su', (string)$r["sukunimi"], $m) ? " " . $m[0] . "." : "";
        $julkaisija = $r["etunimi"] . $alkukirjain;
    }

    // Julkaisuaika Suomen ajassa
    $aika = "";
    if (!empty($r["aika"])) {
        try {
            $dt = new DateTime($r["aika"], new DateTimeZone(TIETOKANNAN_AIKAVYOHYKE));
            $dt->setTimezone(new DateTimeZone(NAYTETTAVA_AIKAVYOHYKE));
            $aika = $dt->format("d.m.Y H:i");
        } catch (Exception $e) {
            $aika = (string)$r["aika"];
        }
    }

    $tulos[] = [
        "id" => (int)$r["id"],
        "otsikko" => $r["otsikko"],
        "kuvaus" => $r["kuvaus"],
        "n" => $r["n"], "s" => $r["s"], "w" => $r["w"], "e" => $r["e"],
        "julkaisija" => $julkaisija,
        "aika" => $aika,
    ];
}

echo json_encode($tulos, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
