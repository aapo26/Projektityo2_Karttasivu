<?php
require "istunto.php";

if (kayttaja()) {
    header("Location: index.php");
    exit();
}

$viesti = ($_GET["viesti"] ?? "") === "rekisterointi_ok" ? "Rekisteröityminen onnistui! Voit nyt kirjautua." : "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    tarkista_csrf();
    $salasana = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";

    $stmt = $pdo->prepare("SELECT User_ID, User_salasanahash, User_tiering FROM User WHERE User_email = ?");
    $stmt->execute([syote("sahkoposti")]);
    $k = $stmt->fetch();

    if (!$k || !password_verify($salasana, $k["User_salasanahash"])) {
        $viesti = "Väärä sähköposti tai salasana.";
    } elseif ((int)$k["User_tiering"] === ROOLI_EPAAKTIIVINEN) {
        $viesti = "Tämä tili on poistettu käytöstä.";
    } else {
        session_regenerate_id(true);
        $_SESSION["user_id"] = $k["User_ID"];
        header("Location: index.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fi">
<head><meta charset="UTF-8"><title>Kirjaudu</title></head>
<body>
<?php valikko(); ?>
<h1>Kirjaudu sisään</h1>
<p><?= h($viesti) ?></p>
<form method="post">
    <?= csrf_kentta() ?>
    <p>Sähköposti: <input type="email" name="sahkoposti" required></p>
    <p>Salasana: <input type="password" name="password" required></p>
    <button>Kirjaudu</button>
</form>
</body>
</html>
