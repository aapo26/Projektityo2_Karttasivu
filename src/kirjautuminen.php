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
    $tunnus = is_string($_POST["tunnus"] ?? null) ? trim($_POST["tunnus"]) : "";
    $salasana = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";

    if ($tunnus !== "" && $salasana !== "") {
        $stmt = $pdo->prepare(
            "SELECT User_ID, User_etunimi, User_salasanahash, User_tiering
             FROM User
             WHERE User_email = ? OR User_nimimerkki = ?
             ORDER BY CASE WHEN User_email = ? THEN 0 ELSE 1 END
             LIMIT 1"
        );
        $stmt->execute([$tunnus, $tunnus, $tunnus]);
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
            $virheviesti = "Virhe: Käyttäjänimeä tai sähköpostiosoitetta ei löydy!";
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
    <link rel="stylesheet" href="sivut.css">
</head>
<body>

    <?php include 'Header.php'; ?>

    <main class="sivu-sisalto align-items-center">
        <div class="lomake-laatikko">
            <form action="kirjautuminen.php" method="post" class="lomake-laatikko container m-5 p-5 px-md-5 col-md-6 col-lg-4 mx-auto rounded-3">
                <div class="mb-4 text-center">
                    <h2>Kirjaudu sisään</h2>
                </div>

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
                
                <div class="kentta-ryhma mb-3">
                    <label for="tunnus">Sähköpostiosoite tai käyttäjänimi:</label>
                    <input type="text" id="tunnus" name="tunnus" placeholder="Sähköpostiosoite tai käyttäjänimi" autocomplete="username" required class="form-control">
                </div>
                
                <div class="kentta-ryhma mb-3">
                    <label for="password">Salasana:</label>
                    <input type="password" id="password" name="password" placeholder="Syötä salasana" required class="form-control">
                </div>
                
                <button type="submit" class="login btn">Kirjaudu</button>
                <p class="text-center">Ei vielä tiliä? <a href="rekisterointi.php">Rekisteröidy tästä!</a></p>
            </form>
            
            
        </div>
    </main>
    <?php include "footer.php"; ?>
</body>
</html>

