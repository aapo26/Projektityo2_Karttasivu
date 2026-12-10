<?php
require_once "Yhteys.php";
require_once "Oikeudet.php";

// Jos käyttäjä on jo kirjautunut sisään = Heitetään suoraan etusivulle
if (nykyinen_kayttaja()) {
    header("Location: Etusivu.php");
    exit();
}

// Muuttujat virhe- ja onnistumisviesteille
$virheviesti = "";
$onnistumisviesti = "";

// Tarkistaa tuliko käyttäjä rekisteröitymissivulta tai kirjautuiko hän ulos
if (isset($_GET["viesti"])) {
    if ($_GET["viesti"] === "rekisterointi_ok") {
        $onnistumisviesti = "Rekisteröityminen onnistui! Voit nyt kirjautua sisään.";
    } elseif ($_GET["viesti"] === "ulos_ok") {
        $onnistumisviesti = "Olet kirjautunut onnistuneesti ulos.";
    }
}

// Lomakkeen käsittely kirjautumista varten
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sahkoposti = trim($_POST["sahkoposti"] ?? "");
    $salasana = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";

    if (!empty($sahkoposti) && !empty($salasana)) {
        $stmt = $pdo->prepare("SELECT User_ID, User_etunimi, User_salasanahash, User_tiering FROM User WHERE User_email = ?");
        $stmt->execute([$sahkoposti]);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user_data) {
            if (password_verify($salasana, $user_data["User_salasanahash"])) {
                if ((int)$user_data["User_tiering"] === tier_id("Inactive", 4)) {
                    $virheviesti = "Virhe: Tämä tili on poistettu käytöstä.";
                } else {
                    session_regenerate_id(true);
                    $_SESSION["kirjautunut"] = true;
                    $_SESSION["user_id"] = $user_data["User_ID"];
                    $_SESSION["user_etunimi"] = $user_data["User_etunimi"];

                    header("Location: Etusivu.php");
                    exit();
                }
            } else {
                $virheviesti = "Virhe: Väärä salasana!";
            }
        } else {
            $virheviesti = "Virhe: Sähköpostiosoitetta ei löydy!";
        }
    } else {
        $virheviesti = "Täytä kaikki kentät!";
    }
}
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kirjautuminen</title>
    <link rel="stylesheet" href="Sivut.css">
</head>
<body>

    <?php include 'Header.php'; ?>

    <main class="sivu-sisalto">
        <div class="lomake-laatikko">
            <form action="kirjautuminen.php" method="post" class="palvelu-kortti">
                <h2>Kirjaudu sisään</h2>
                
                <?php if (!empty($virheviesti)): ?>
                    <div class="ilmoitus virhe">
                        <?php echo htmlspecialchars($virheviesti); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($onnistumisviesti)): ?>
                    <div class="ilmoitus onnistui">
                        <?php echo htmlspecialchars($onnistumisviesti); ?>
                    </div>
                <?php endif; ?>
                
                <div class="kentta-ryhma">
                    <label for="sahkoposti">Sähköpostiosoite:</label>
                    <input type="email" id="sahkoposti" name="sahkoposti" placeholder="esimerkki@sähköposti.fi" required>
                </div>
                
                <div class="kentta-ryhma">
                    <label for="password">Salasana:</label>
                    <input type="password" id="password" name="password" placeholder="Syötä salasana" required>
                </div>
                
                <button type="submit" class="btn lisaa-btn w-100">Kirjaudu</button>
            </form>
            
            <p class="teksti-keskella">Ei vielä tiliä? <a href="rekisterointi.php">Rekisteröidy tästä!</a></p>
        </div>
    </main>

</body>
</html>
