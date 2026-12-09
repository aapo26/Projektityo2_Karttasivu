<?php
session_start();
require_once "Yhteys.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: kirjautuminen.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

// Käsittelee asiakkaan tekemän tilauksen peruutus tai passiivisen tilauksen poiston
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Tilauksen peruminen
    if (isset($_POST["peruuta_id"])) {
        $tilaus_id = filter_input(INPUT_POST, "peruuta_id", FILTER_VALIDATE_INT);
        if ($tilaus_id) {
            $stmt = $pdo->prepare("UPDATE Tilaus SET Tilaus_tila = 'Peruutettu' WHERE Tilaus_ID = ? AND Tilaus_tilaaja = ? AND Tilaus_tila NOT IN ('Hylätty', 'Peruutettu')");
            $stmt->execute([$tilaus_id, $user_id]);
        }
    }

    // Peruutetun tai hylätyn tilauksen poistaminen kokonaan
    if (isset($_POST["poista_id"])) {
        $tilaus_id = filter_input(INPUT_POST, "poista_id", FILTER_VALIDATE_INT);
        if ($tilaus_id) {
            $stmt = $pdo->prepare("DELETE FROM Tilaus WHERE Tilaus_ID = ? AND Tilaus_tilaaja = ? AND Tilaus_tila IN ('Peruutettu', 'Hylätty')");
            $stmt->execute([$tilaus_id, $user_id]);
        }
    }

    header("Location: " . $_SERVER["PHP_SELF"]);
    exit;
}

// Hakee käyttäjän tilaukset, osoite, palvelun nimen sekä tilaajan nimen ja sähköpostin
$sql = "SELECT t.Tilaus_ID, t.Tilaus_tilaaja, t.Tilaus_aika, t.Tilaus_desc, t.Tilaus_osoite, t.Tilaus_tila, 
               p.Palvelu_nimi, 
               u.User_etunimi, u.User_sukunimi, u.User_email
        FROM Tilaus t
        JOIN Palvelu p ON t.Tilaus_palvelu = p.Palvelu_ID
        JOIN User u ON t.Tilaus_tilaaja = u.User_ID
        WHERE t.Tilaus_tilaaja = ?
        ORDER BY t.Tilaus_aika DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$tilaukset = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Omat tilaukset</title>
    <link rel="stylesheet" href="Sivut.css">
</head>
<body>

    <?php include 'Header.php'; ?>

    <main class="sivu-sisalto">
        <h1>Omat tilaukset</h1>
        <p><a href="Palvelut.php">← Takaisin palveluihin</a></p>

        <?php if (empty($tilaukset)): ?>
            <p>Et ole vielä tehnyt tilauksia.</p>
        <?php else: ?>
            <div class="palvelut-grid">
                <?php foreach ($tilaukset as $tilaus): ?>
                    <?php 
                        $id = (int)$tilaus["Tilaus_ID"];
                        $tila = $tilaus["Tilaus_tila"];
                        $aika = date("d.m.Y H:i", strtotime($tilaus["Tilaus_aika"]));
                        $kokoNimi = $tilaus["User_etunimi"] . " " . $tilaus["User_sukunimi"];

                        if ($tila === "Hyväksytty") {
                            $badgeClass = "hyvaksytty";
                            $badgeText = "✓ Tilaus hyväksytty";
                        } elseif ($tila === "Hylätty") {
                            $badgeClass = "hylatty";
                            $badgeText = "✕ Tilaus hylätty";
                        } elseif ($tila === "Peruutettu") {
                            $badgeClass = "peruutettu";
                            $badgeText = "⊘ Tilaus peruutettu";
                        } else {
                            $badgeClass = "vastaanotettu";
                            $badgeText = "Tilaus on vastaanotettu";
                        }

                        $voiPerua = ($tila === "Vastaanotettu" || $tila === "Hyväksytty");
                        $voiPoistaa = ($tila === "Peruutettu" || $tila === "Hylätty");
                    ?>
                    <div class="palvelu-kortti <?= $voiPoistaa ? 'kortti-passiivinen' : '' ?>">
                        <div>
                            <h2><?= htmlspecialchars($tilaus["Palvelu_nimi"]) ?> (Tilaus #<?= $id ?>)</h2>
                            <p><small>Tilattu: <?= $aika ?></small></p>
                            <p><strong>Tilaajan User_ID:</strong> <?= (int)$tilaus["Tilaus_tilaaja"] ?></p>
                            <p><strong>Tilaaja:</strong> <?= htmlspecialchars($kokoNimi) ?></p>
                            <p><strong>Sähköposti:</strong> <?= htmlspecialchars($tilaus["User_email"]) ?></p>
                            <p><strong>Osoite:</strong> <?= htmlspecialchars($tilaus["Tilaus_osoite"]) ?></p>
                            <p><strong>Lisätiedot:</strong> <?= htmlspecialchars($tilaus["Tilaus_desc"]) ?></p>
                        </div>
                        
                        <div>
                            <div>
                                <span class="tila-badge <?= $badgeClass ?>">
                                    <?= $badgeText ?>
                                </span>
                            </div>

                            <?php if ($voiPerua): ?>
                                <form method="POST" onsubmit="return confirm('Haluatko varmasti perua tämän tilauksen?');">
                                    <input type="hidden" name="peruuta_id" value="<?= $id ?>">
                                    <button type="submit" class="btn-peruuta">Peruuta tilaus</button>
                                </form>
                            <?php elseif ($voiPoistaa): ?>
                                <form method="POST" onsubmit="return confirm('Haluatko varmasti poistaa tilauksen pysyvästi?');">
                                    <input type="hidden" name="poista_id" value="<?= $id ?>">
                                    <button type="submit" class="btn-poista">Poista tilaus</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

</body>
</html>
