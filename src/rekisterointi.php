<?php
require "istunto.php";

if (kayttaja()) {
    header("Location: index.php");
    exit();
}

$virhe = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    tarkista_csrf();
    $etunimi = syote("firstname");
    $sukunimi = syote("lastname");
    $sahkoposti = syote("sahkoposti");
    $salasana = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";

    if ($etunimi === "" || $sukunimi === "" || mb_strlen_turva($etunimi) > 100 || mb_strlen_turva($sukunimi) > 100) {
        $virhe = "Täytä etu- ja sukunimi (enintään 100 merkkiä).";
    } elseif (!filter_var($sahkoposti, FILTER_VALIDATE_EMAIL) || strlen($sahkoposti) > 100) {
        $virhe = "Virheellinen sähköpostiosoite.";
    } elseif (strlen($salasana) < 8) {
        $virhe = "Salasanassa pitää olla vähintään 8 merkkiä.";
    } else {
        $stmt = $pdo->prepare("SELECT User_ID FROM User WHERE User_email = ?");
        $stmt->execute([$sahkoposti]);
        if ($stmt->fetch()) {
            $virhe = "Sähköpostiosoite on jo rekisteröity.";
        } else {
            // Uusi käyttäjä saa aina roolin 1 (User)
            $stmt = $pdo->prepare("INSERT INTO User (User_etunimi, User_sukunimi, User_email, User_salasanahash, User_luotu, User_tiering) VALUES (?, ?, ?, ?, NOW(), 1)");
            $stmt->execute([$etunimi, $sukunimi, $sahkoposti, password_hash($salasana, PASSWORD_DEFAULT)]);
            header("Location: kirjautuminen.php?viesti=rekisterointi_ok");
            exit();
        }
    }
}

// Merkkien määrä ilman mbstring-laajennusta
function mb_strlen_turva($t) {
    return preg_match_all('/./su', $t);
}
?>
<!DOCTYPE html>
<html lang="fi">
<head><meta charset="UTF-8"><title>Rekisteröidy</title></head>
<body>
<?php valikko(); ?>
<h1>Rekisteröidy</h1>
<p><?= h($virhe) ?></p>
<form method="post">
    <?= csrf_kentta() ?>
    <p>Etunimi: <input name="firstname" maxlength="100" required></p>
    <p>Sukunimi: <input name="lastname" maxlength="100" required></p>
    <p>Sähköposti: <input type="email" name="sahkoposti" maxlength="100" required></p>
    <p>Salasana: <input type="password" name="password" minlength="8" required></p>
    <button>Rekisteröidy</button>
</form>
</body>
</html>
