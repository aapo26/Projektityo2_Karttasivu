<?php
require_once "Yhteys.php";
require_once "Oikeudet.php";

// Jos käyttäjä on jo kirjautunut sisään -> ohjataan suoraan etusivulle
if (nykyinen_kayttaja()) {
    header("Location: Etusivu.php");
    exit();
}

// Luo muuttujan mahdollisille virheviesteille, jotka halutaan näyttää lomakkeella
$virheviesti = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $etunimi = trim($_POST["firstname"] ?? "");
    $sukunimi = trim($_POST["lastname"] ?? "");
    $nimimerkki = trim($_POST["nimimerkki"] ?? "");
    $sahkoposti = trim($_POST["sahkoposti"] ?? "");
    $salasana = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";

    if ($etunimi === "" || $sukunimi === "" || preg_match_all('/./su', $etunimi) > 100 || preg_match_all('/./su', $sukunimi) > 100) {
        $virheviesti = "Virhe: Täytä etu- ja sukunimi (enintään 100 merkkiä).";
    } elseif (!preg_match('/^[\p{L}\p{N}_.-]{3,30}$/u', $nimimerkki)) {
        $virheviesti = "Virhe: Käyttäjänimessä pitää olla 3–30 merkkiä (kirjaimia, numeroita, _ . -).";
    } elseif (!filter_var($sahkoposti, FILTER_VALIDATE_EMAIL) || strlen($sahkoposti) > 100) {
        $virheviesti = "Virhe: Virheellinen sähköpostiosoite.";
    } elseif (strlen($salasana) < 8) {
        $virheviesti = "Virhe: Salasanassa pitää olla vähintään 8 merkkiä.";
    } else {
        // Kryptaa salasanan
        $salasana_hash = password_hash($salasana, PASSWORD_DEFAULT);

        // Tarkistaa, onko sähköposti jo olemassa tietokannassa
        $check_email = $pdo->prepare("SELECT User_email FROM User WHERE User_email = ?");
        $check_email->execute([$sahkoposti]);

        $check_nimi = $pdo->prepare("SELECT 1 FROM User WHERE User_nimimerkki = ?");
        $check_nimi->execute([$nimimerkki]);

        if ($check_nimi->fetch()) {
            $virheviesti = "Virhe: Käyttäjänimi on jo käytössä!";
        } elseif ($check_email->fetch()) {
            $virheviesti = "Virhe: Sähköpostiosoite on jo rekisteröity!";
        } else {
            // Uusi käyttäjä saa aina perusroolin (User)
            $rektiedot = $pdo->prepare("INSERT INTO User (User_etunimi, User_sukunimi, User_nimimerkki, User_email, User_salasanahash, User_luotu, User_tiering) VALUES (?, ?, ?, ?, ?, NOW(), ?)");

            if ($rektiedot->execute([$etunimi, $sukunimi, $nimimerkki, $sahkoposti, $salasana_hash, tier_id("User", 1)])) {
                header("Location: kirjautuminen.php?viesti=rekisterointi_ok");
                exit();
            } else {
                $virheviesti = "Virhe: Jotain meni pieleen!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekisteröityminen</title>
    <link rel="stylesheet" href="Sivut.css">
</head>
<body>

    <?php include 'Header.php'; ?>

    <main class="sivu-sisalto align-items-center">
        <div class="lomake-laatikko">
            <form action="rekisterointi.php" method="post" class=" lomake-laatikko container m-5 p-5 px-md-5 col-md-6 col-lg-4 mx-auto rounded-3">
                <div class="mb-4 text-center">
                    <h2>Rekisteröidy</h2>
                </div>
                <?php if (!empty($virheviesti)): ?>
                    <div class="ilmoitus virhe">
                        <?php echo htmlspecialchars($virheviesti); ?>
                    </div>
                <?php endif; ?>
                
                <div class="kentta-ryhma mb-3">
                    <label for="firstname">Etunimi:</label>
                    <input type="text" id="firstname" name="firstname" required class="form-control"
                    placeholder="ex. Maija" maxlength="100">
                </div>
                
                <div class="kentta-ryhma mb-3">
                    <label for="lastname">Sukunimi:</label>
                    <input type="text" id="lastname" name="lastname" required class="form-control"
                    placeholder="ex. Virtanen" maxlength="100"> 
                </div>
                
<<<<<<< HEAD
                <div class="kentta-ryhma">
                    <label for="nimimerkki">Käyttäjänimi (näkyy kuvien julkaisijana):</label>
                    <input type="text" id="nimimerkki" name="nimimerkki" minlength="3" maxlength="30" required>
                </div>

                <div class="kentta-ryhma">
=======
                <div class="kentta-ryhma mb-3">
>>>>>>> 34151d9ffd0e5aa530b50d92ef23dd1599b5a37c
                    <label for="sahkoposti">Sähköposti:</label>
                    <input type="email" id="sahkoposti" name="sahkoposti" required class="form-control"
                    placeholder="ex. maija.virtanen@gmail.com" maxlength="100">
                </div>
                
                <div class="kentta-ryhma mb-3">
                    <label for="password">Salasana:</label>
                    <input type="password" id="password" name="password" minlength="8" required class="form-control"
                    placeholder="salasana (vähintään 8 merkkiä)">
                </div>
                
                <button type="submit" id="registerBtn" class="register btn">Rekisteröidy</button>
                <p class="text-center mt-3">Onko sinulla jo tili? <a href="kirjautuminen.php">Kirjaudu tästä!</a></p>
            </form>
            
            
        </div>
    </main>

</body>
</html>
