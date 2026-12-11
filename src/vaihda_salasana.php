<?php
require_once "Yhteys.php";
require_once "Oikeudet.php";

// Vain kirjautunut ja aktiivinen käyttäjä voi vaihtaa salasanan
vaadi_kirjautuminen();

$virhe = "";
$onnistui = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $vanha = is_string($_POST['vanha_salasana'] ?? null) ? $_POST['vanha_salasana'] : "";
    $uusi = is_string($_POST['uusi_salasana'] ?? null) ? $_POST['uusi_salasana'] : "";
    $vahvista = is_string($_POST['vahvista_salasana'] ?? null) ? $_POST['vahvista_salasana'] : "";

    // Korjattu taulu (User) ja sarakkeet (User_salasanahash, User_ID)
    $stmt = $pdo->prepare(
        "SELECT User_salasanahash FROM User WHERE User_ID = ?"
    );
    $stmt->execute([$_SESSION['user_id']]);

    $kayttaja = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$kayttaja || !password_verify($vanha, $kayttaja['User_salasanahash'])) {

        $virhe = "Vanha salasana on väärä.";

    } elseif ($uusi !== $vahvista) {

        $virhe = "Uudet salasanat eivät täsmää.";

    } elseif (strlen($uusi) < 8) {

        $virhe = "Salasanan täytyy olla vähintään 8 merkkiä pitkä.";

    } elseif ($uusi === $vanha) {

        $virhe = "Uusi salasana ei saa olla sama kuin vanha.";

    } else {

        $hash = password_hash($uusi, PASSWORD_DEFAULT);

        // Korjattu taulu (User) ja sarakkeet päivitykseen
        $stmt = $pdo->prepare(
            "UPDATE User SET User_salasanahash = ? WHERE User_ID = ?"
        );

        $stmt->execute([$hash, $_SESSION['user_id']]);
        session_regenerate_id(true);

        $onnistui = "Salasana vaihdettu onnistuneesti!";
    }
}
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vaihda salasana</title>
    <link rel="stylesheet" href="Sivut.css">
</head>
<body>

    <?php include 'Header.php'; ?>

    <main class="sivu-sisalto">
        <div class="lomake-laatikko">
            <form method="POST" class="lomake-laatikko container m-5 p-5 px-md-5 col-md-6 col-lg-4 mx-auto rounded-3">
                <h2>Vaihda salasana</h2>

                <?php if ($virhe): ?>
                    <div class="ilmoitus virhe">
                        <?= htmlspecialchars($virhe) ?>
                    </div>
                <?php endif; ?>

                <?php if ($onnistui): ?>
                    <div class="ilmoitus onnistui">
                        <?= htmlspecialchars($onnistui) ?>
                    </div>
                <?php endif; ?>

                <div class="kentta-ryhma">
                    <label for="vanha_salasana">Vanha salasana:</label>
                    <input type="password" id="vanha_salasana" name="vanha_salasana" required class="form-control">
                </div>

                <div class="kentta-ryhma">
                    <label for="uusi_salasana">Uusi salasana:</label>
                    <input type="password" id="uusi_salasana" name="uusi_salasana" minlength="8" required class="form-control">
                </div>

                <div class="kentta-ryhma">
                    <label for="vahvista_salasana">Vahvista uusi salasana:</label>
                    <input type="password" id="vahvista_salasana" name="vahvista_salasana" minlength="8" required class="form-control">
                </div>

                <button type="submit" class="change btn">Vaihda salasana</button>
                <p class="teksti-keskella"><a href="Profiili.php">← Takaisin profiiliin</a></p>
            </form>
        </div>
    </main>
    <div class="fixed-bottom">
        <?php include "footer.php"; ?>
    </div>
    
</body>
</html>
