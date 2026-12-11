<?php
session_start();
require_once "Yhteys.php";
require_once "Oikeudet.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: kirjautuminen.php");
    exit();
}

$virhe = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $salasana = is_string($_POST['salasana'] ?? null) ? $_POST['salasana'] : "";

    // Hakee salasanan oikeasta User-taulusta ja oikealla sarakkeennimellä
    $stmt = $pdo->prepare(
        "SELECT User_salasanahash FROM User WHERE User_ID = ?"
    );
    $stmt->execute([$_SESSION['user_id']]);
    $kayttaja = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($kayttaja && password_verify($salasana, $kayttaja['User_salasanahash'])) {

        // Päivittää tilin Inactive-tilaan poistamisen sijaan
        $stmt = $pdo->prepare(
            "UPDATE User SET User_tiering = ? WHERE User_ID = ?"
        );
        $stmt->execute([tier_id("Inactive", 4), $_SESSION['user_id']]);

        // Kirjaa käyttäjän ulos
        $_SESSION = [];
        session_destroy();

        header("Location: kirjautuminen.php");
        exit();

    } else {
        $virhe = "Salasana on väärä. Tiliä ei poistettu.";
    }
}
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poista tili</title>
    <link rel="stylesheet" href="Sivut.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>

    <?php include 'Header.php'; ?>

    <main class="sivu-sisalto">

    
        <div class="lomake-laatikko">
            <form method="POST" class="lomake-laatikko container m-5 p-5 px-md-5 col-md-6 col-lg-4 mx-auto rounded-3">
                <h2>Poista tili</h2>

                <div class="text-center">
                    <p class="warning-text">
                        <strong >HUOM!</strong>
                    </p>
                    <p>
                        <strong>Tilin poistaminen poistaa tilisi käytöstä. 
                        <br>
                        Et voi enää kirjautua sisään tämän jälkeen.</strong>
                    </p>
                </div>

                <?php if ($virhe): ?>
                    <div class="ilmoitus virhe">
                        <?= htmlspecialchars($virhe) ?>
                    </div>
                <?php endif; ?>

                <div class="kentta-ryhma text-center">
                    <label for="salasana">Vahvista tilin poistaminen salasanallasi:</label>
                    <input type="password" id="salasana" name="salasana" required class="form-control">
                </div>

                <button type="submit" class="poista btn"
                onclick="return confirm('Oletko aivan varma, että haluat poistaa tilisi käytöstä?');">
                    Poista tili
                </button>

                <p class="justify-content-center"><a href="Profiili.php">← Takaisin profiiliin</a></p>
            </form>

            
        </div>
    </main>
    <div class="fixed-bottom">
        <?php include "footer.php"; ?>
    </div>
</body>
</html>
