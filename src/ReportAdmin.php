<?php
session_start();
require_once "Yhteys.php";
require_once "Oikeudet.php";

$kayttaja = vaadi_admin();
$csrfToken = $_SESSION["csrf"] ??= bin2hex(random_bytes(32));

// Käsittele adminin toiminnot
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = is_string($_POST["csrf"] ?? null) ? $_POST["csrf"] : "";
    if (!hash_equals($csrfToken, $token)) {
        http_response_code(403);
        exit("Pyyntöä ei voitu vahvistaa.");
    }

    if (isset($_POST["hyvaksy_id"])) {
        $kuva_id = filter_input(INPUT_POST, "hyvaksy_id", FILTER_VALIDATE_INT);
        if ($kuva_id) {
            $stmt = $pdo->prepare(
                "UPDATE Karttakuvat
                 SET Kuva_tila = 'Hyväksytty'
                 WHERE Kuva_ID = ? AND Kuva_tila = 'Ilmiannettu'"
            );
            $stmt->execute([$kuva_id]);
            $paivitys = $stmt->rowCount() === 1 ? "palautettu" : "virhe";
            header("Location: " . $_SERVER["PHP_SELF"] . "?paivitys=" . $paivitys);
            exit;
        }
    }

    if (isset($_POST["poista_id"])) {
        $kuva_id = filter_input(INPUT_POST, "poista_id", FILTER_VALIDATE_INT);
        if ($kuva_id) {
            $polkuStmt = $pdo->prepare(
                "SELECT Kuva_polku FROM Karttakuvat
                 WHERE Kuva_ID = ? AND Kuva_tila = 'Ilmiannettu'"
            );
            $polkuStmt->execute([$kuva_id]);
            $rivi = $polkuStmt->fetch(PDO::FETCH_ASSOC);

            if (!$rivi) {
                header("Location: " . $_SERVER["PHP_SELF"] . "?paivitys=virhe");
                exit;
            }

            $tiedosto = __DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . basename($rivi["Kuva_polku"]);
            if (is_file($tiedosto) && !unlink($tiedosto)) {
                http_response_code(500);
                exit("Kuvatiedoston poistaminen epäonnistui.");
            }

            $delStmt = $pdo->prepare(
                "DELETE FROM Karttakuvat
                 WHERE Kuva_ID = ? AND Kuva_tila = 'Ilmiannettu'"
            );
            $delStmt->execute([$kuva_id]);
            $paivitys = $delStmt->rowCount() === 1 ? "poistettu" : "virhe";
            header("Location: " . $_SERVER["PHP_SELF"] . "?paivitys=" . $paivitys);
            exit;
        }
    }

    header("Location: " . $_SERVER["PHP_SELF"]);
    exit;
}

// Näytä ainoastaan kuvat, jotka odottavat ilmoituksen tarkistusta.
$sql = "SELECT * FROM Karttakuvat
        WHERE Kuva_tila = 'Ilmiannettu'
        ORDER BY Kuva_aika DESC";
$kuvat = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin – Kuva-Reportointien Tarkastus</title>
    <link rel="stylesheet" href="sivut.css">

    <?php include "Header.php";?>
        
    <style>
        .admin-kuva {
            height: 200px;
            object-fit: cover;
            transition: transform 200ms ease;
        }
        .admin-kuva:hover {
            transform: scale(0.96);
        }
        .kortti-passiivinen {
            opacity: 0.75;
        }
    </style>
</head>
<body class="bg-light">

    <div class="container mt-4 mb-5">
        

        <div class="container text-center my-5 py-5">
            <h1>Admin – Kuva Reportointien Tarkastus</h1>
            <p>
                <a href="Etusivu.php">← Etusivulle</a> | 
                <a href="KuvatAdmin.php">Siirry kuvien hallintaan</a> |
                <a href="KayttajatAdmin.php">Siirry käyttäjien tarkastukseen →</a>
            </p>
        </div>

        <?php if (($_GET["paivitys"] ?? "") === "palautettu"): ?>
            <div class="ilmoitus onnistui fw-bold" style="max-width: 100%; width: auto;">Kuva palautettiin kartalle.</div>
        <?php elseif (($_GET["paivitys"] ?? "") === "poistettu"): ?>
            <div class="ilmoitus deleted fw-bold" style="max-width: 100%; width: auto;">Kuva poistettiin pysyvästi.</div>
        <?php elseif (($_GET["paivitys"] ?? "") === "virhe"): ?>
            <div class="ilmoitus virhe fw-bold" style="max-width: 100%; width: auto;">Ilmoitusta ei voitu käsitellä. Päivitä sivu ja yritä uudelleen.</div>
        <?php endif; ?>
        <div class="d-flex justify-content-between align-items-center mb-4">
        </div>



        <?php if (empty($kuvat)): ?>
            <div class="alert alert-info text-center">Ei tarkistettavia kuva-ilmoituksia.</div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-3 g-4">
                <?php foreach ($kuvat as $kuva): ?>
                    <?php 
                        $id = (int)$kuva["Kuva_ID"];
                        $aika = date("d.m.Y H:i", strtotime($kuva["Kuva_aika"]));
                        $onSijainti = isset($kuva["Kuva_n"], $kuva["Kuva_s"], $kuva["Kuva_w"], $kuva["Kuva_e"]);
                        $sijainti = $onSijainti
                            ? number_format(((float)$kuva["Kuva_n"] + (float)$kuva["Kuva_s"]) / 2, 5, ".", "") . ", "
                                . number_format(((float)$kuva["Kuva_w"] + (float)$kuva["Kuva_e"]) / 2, 5, ".", "")
                            : "Ei sijaintia";
                    ?>
                    <div class="col">
                        <div class="card h-100 shadow-sm kortti-passiivinen">
                            <img src="<?= htmlspecialchars($kuva["Kuva_polku"]) ?>" class="card-img-top admin-kuva" alt="Esikatselu">
                            
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title mb-0"><?= htmlspecialchars($kuva["Kuva_otsikko"]) ?></h5>
                                    <span class="badge bg-secondary">#<?= $id ?></span>
                                </div>
                                <p class="card-text small text-muted mb-2"><?= htmlspecialchars($kuva["Kuva_desc"]) ?></p>
                                <p class="small mb-1"><strong>Lähetetty:</strong> <?= $aika ?></p>
                                <p class="small mb-0"><strong>Sijainti:</strong> <?= htmlspecialchars($sijainti) ?></p>
                            </div>

                            <div class="card-footer bg-white border-top-0 pb-3">
                                <!-- TILA -->
                                <div class="reported py-1 px-2 mb-2 text-center">⚑ Ilmiannettu – tarkista</div>
                                <p class="small"><strong>Ilmoituksen syy:</strong><br><?= nl2br(htmlspecialchars($kuva["Kuva_ilmianto_syy"] ?? "", ENT_QUOTES, "UTF-8")) ?></p>

                                <div class="d-grid gap-2">
                                    <form method="POST">
                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">
                                        <input type="hidden" name="hyvaksy_id" value="<?= $id ?>">
                                        <button type="submit" class="btn btn-success btn-sm w-100">Palauta kartalle</button>
                                    </form>

                                    <form method="POST" onsubmit="return confirm('Poistetaanko kuva pysyvästi palvelimelta?');">
                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">
                                        <input type="hidden" name="poista_id" value="<?= $id ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">Poista pysyvästi</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>
