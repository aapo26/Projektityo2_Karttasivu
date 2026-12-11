<?php
require_once "Yhteys.php";
require_once "Oikeudet.php";
vaadi_kirjautuminen();
$kayttaja = nykyinen_kayttaja();

$virhe = "";
$ok = "";
$nimi = $kayttaja["User_nimimerkki"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nimi = is_string($_POST["nimimerkki"] ?? null) ? trim($_POST["nimimerkki"]) : "";
    if (!preg_match('/^[\p{L}\p{N}_.-]{3,30}$/u', $nimi)) {
        $virhe = "Käyttäjänimessä pitää olla 3–30 merkkiä (kirjaimia, numeroita, _ . -).";
    } else {
        $t = $pdo->prepare("SELECT 1 FROM User WHERE User_nimimerkki = ? AND User_ID <> ?");
        $t->execute([$nimi, $kayttaja["User_ID"]]);
        if ($t->fetch()) {
            $virhe = "Käyttäjänimi on jo käytössä.";
        } else {
            $pdo->prepare("UPDATE User SET User_nimimerkki = ? WHERE User_ID = ?")->execute([$nimi, $kayttaja["User_ID"]]);
            $ok = "Käyttäjänimi tallennettu.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vaihda käyttäjänimi</title>
    <link rel="stylesheet" href="Sivut.css">
</head>
<body>
<?php include 'Header.php'; ?>
<main class="sivu-sisalto">
    <div class="lomake-laatikko">
        <form action="vaihda_kayttajanimi.php" method="post" class="lomake-laatikko container m-5 p-5 px-md-5 col-md-6 col-lg-4 mx-auto rounded-3">
            <div class="mb-2 text-center"> 
                <h2>Käyttäjänimi</h2>
            </div>
            <?php if ($virhe): ?>
                <div class="ilmoitus virhe"><?= htmlspecialchars($virhe) ?></div>
            <?php endif; ?>
            <?php if ($ok): ?>
                <div class="ilmoitus onnistui"><?= htmlspecialchars($ok) ?></div>
            <?php endif; ?>
            <div class="kentta-ryhma">
                <label for="nimimerkki">Käyttäjänimi (näkyy kuvien julkaisijana):</label>
                <input type="text" id="nimimerkki" name="nimimerkki" value="<?= htmlspecialchars($nimi) ?>" placeholder="Käyttäjänimi (3-30 merkkiä)" minlength="3" maxlength="30" required class="form-control">
            </div>
            <button type="submit" class="change btn">Tallenna</button>
            <p class="text-center"><a href="Profiili.php">← Takaisin profiiliin</a></p>
        </form>
        
    </div>
</main>
    <div class="fixed-bottom">
        <?php include "footer.php"; ?>
    </div>
</body>
</html>
