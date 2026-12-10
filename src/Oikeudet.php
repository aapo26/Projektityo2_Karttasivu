<?php
// Yhteiset käyttäjä- ja oikeusfunktiot. Roolit tunnistetaan nimen (User_Tier.Tier_nimi) perusteella,
// joten ne toimivat riippumatta siitä, mitkä Tier_ID-numerot tietokannassa on käytössä.
require_once __DIR__ . "/Yhteys.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hakee roolin Tier_ID:n nimen perusteella (esim. "Admin", "Inactive", "User")
function tier_id($nimi, $oletus = null) {
    global $pdo;
    static $valimuisti = [];
    if (!array_key_exists($nimi, $valimuisti)) {
        $stmt = $pdo->prepare("SELECT Tier_ID FROM User_Tier WHERE Tier_nimi = ?");
        $stmt->execute([$nimi]);
        $id = $stmt->fetchColumn();
        $valimuisti[$nimi] = ($id === false) ? null : (int)$id;
    }
    return $valimuisti[$nimi] ?? $oletus;
}

// Kirjautunut käyttäjä tai null. Tiedot haetaan joka pyynnöllä tietokannasta.
// Käytöstä poistettu (Inactive) käyttäjä kirjataan ulos.
function nykyinen_kayttaja() {
    global $pdo;
    static $haettu = false, $tulos = null;
    if ($haettu) {
        return $tulos;
    }
    $haettu = true;

    if (empty($_SESSION["user_id"])) {
        return null;
    }
    $stmt = $pdo->prepare(
        "SELECT u.User_ID, u.User_nimimerkki, u.User_etunimi, u.User_sukunimi, u.User_tiering, t.Tier_nimi
         FROM User u JOIN User_Tier t ON t.Tier_ID = u.User_tiering
         WHERE u.User_ID = ?"
    );
    $stmt->execute([$_SESSION["user_id"]]);
    $k = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$k || $k["Tier_nimi"] === "Inactive") {
        unset($_SESSION["user_id"], $_SESSION["kirjautunut"], $_SESSION["user_etunimi"]);
        return null;
    }
    $tulos = $k;
    return $tulos;
}

function on_admin() {
    $k = nykyinen_kayttaja();
    return $k !== null && $k["Tier_nimi"] === "Admin";
}

function vaadi_kirjautuminen() {
    $k = nykyinen_kayttaja();
    if (!$k) {
        header("Location: kirjautuminen.php");
        exit();
    }
    return $k;
}

function vaadi_admin() {
    $k = vaadi_kirjautuminen();
    if (!on_admin()) {
        http_response_code(403);
        exit("Ei käyttöoikeutta.");
    }
    return $k;
}
