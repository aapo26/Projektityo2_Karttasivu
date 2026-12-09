<?php
session_start(["cookie_httponly" => true, "cookie_samesite" => "Lax"]);
require __DIR__ . "/Yhteys.php";

const UPLOAD_KANSIO = "/var/www/uploads";
const ROOLI_ADMIN = 3;
const ROOLI_EPAAKTIIVINEN = 4;

function h($teksti) {
    return htmlspecialchars((string)$teksti, ENT_QUOTES, "UTF-8");
}

function syote($nimi) {
    $arvo = $_POST[$nimi] ?? "";
    return is_string($arvo) ? trim($arvo) : "";
}

// Käyttäjä ja rooli haetaan joka kerta tietokannasta
function kayttaja() {
    global $pdo;
    if (empty($_SESSION["user_id"])) {
        return null;
    }
    $stmt = $pdo->prepare("SELECT User_ID, User_etunimi, User_tiering FROM User WHERE User_ID = ?");
    $stmt->execute([$_SESSION["user_id"]]);
    $k = $stmt->fetch();
    if (!$k || (int)$k["User_tiering"] === ROOLI_EPAAKTIIVINEN) {
        $_SESSION = [];
        return null;
    }
    return $k;
}

function on_admin($k) {
    return $k && (int)$k["User_tiering"] === ROOLI_ADMIN;
}

function vaadi_kirjautuminen() {
    $k = kayttaja();
    if (!$k) {
        header("Location: kirjautuminen.php");
        exit();
    }
    return $k;
}

function vaadi_admin() {
    $k = vaadi_kirjautuminen();
    if (!on_admin($k)) {
        http_response_code(403);
        exit("Ei käyttöoikeutta.");
    }
    return $k;
}

function csrf_kentta() {
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . h($_SESSION["csrf"]) . '">';
}

function tarkista_csrf() {
    if (empty($_SESSION["csrf"]) || !hash_equals($_SESSION["csrf"], syote("csrf"))) {
        http_response_code(400);
        exit("Lomake vanheni tai tiedosto oli liian suuri. Palaa takaisin ja yritä uudelleen.");
    }
}

function valikko() {
    $k = kayttaja();
    echo '<p><a href="index.php">Kartta</a> | ';
    if ($k) {
        echo '<a href="lisaa_kuva.php">Lisää kuva</a> | <a href="omat_kuvat.php">Omat kuvat</a> | ';
        if (on_admin($k)) {
            echo '<a href="yllapito.php">Ylläpito</a> | ';
        }
        echo h($k["User_etunimi"]) . ' <form action="ulos.php" method="post" style="display:inline">'
            . csrf_kentta() . '<button>Kirjaudu ulos</button></form>';
    } else {
        echo '<a href="kirjautuminen.php">Kirjaudu</a> | <a href="rekisterointi.php">Rekisteröidy</a>';
    }
    echo '</p>';
}
