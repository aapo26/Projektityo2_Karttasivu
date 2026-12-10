<?php
session_start();
require_once "Yhteys.php";
require_once "Oikeudet.php";

// Vain ylläpitäjä pääsee tälle sivulle
vaadi_admin();

// KÄSITTELE ADMININ TOIMINNOT (Hyväksy, Hylkää, Poista)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    // Hyväksy kuva -> ilmestyy kartalle
    if (isset($_POST["hyvaksy_id"])) {
        $kuva_id = filter_input(INPUT_POST, "hyvaksy_id", FILTER_VALIDATE_INT);
        if ($kuva_id) {
            $stmt = $pdo->prepare("UPDATE Karttakuvat SET Kuva_tila = 'Hyväksytty' WHERE Kuva_ID = ?");
            $stmt->execute([$kuva_id]);
        }
    }

    // Hylkää kuva -> käyttäjälle näkyy "Hylätty"
    if (isset($_POST["hylkaa_id"])) {
        $kuva_id = filter_input(INPUT_POST, "hylkaa_id", FILTER_VALIDATE_INT);
        if ($kuva_id) {
            $stmt = $pdo->prepare("UPDATE Karttakuvat SET Kuva_tila = 'Hylätty' WHERE Kuva_ID = ?");
            $stmt->execute([$kuva_id]);
        }
    }

    // Poista kuva kokonaan tietokannasta ja palvelimelta
    if (isset($_POST["poista_id"])) {
        $kuva_id = filter_input(INPUT_POST, "poista_id", FILTER_VALIDATE_INT);
        if ($kuva_id) {
            $polkuStmt = $pdo->prepare("SELECT Kuva_polku FROM Karttakuvat WHERE Kuva_ID = ?");
            $polkuStmt->execute([$kuva_id]);
            $rivi = $polkuStmt->fetch(PDO::FETCH_ASSOC);

            if ($rivi) {
                if ($rivi["Kuva_polku"] !== "db" && file_exists($rivi["Kuva_polku"])) {
                    unlink($rivi["Kuva_polku"]);
                }
                $delStmt = $pdo->prepare("DELETE FROM Karttakuvat WHERE Kuva_ID = ?");
                $delStmt->execute([$kuva_id]);
            }
        }
    }

    header("Location: " . $_SERVER["PHP_SELF"]);
    exit;
}

// HAE KAIKKI KUVAT (Vastaanotetut ensin, uusimmat ylimpänä)
$sql = "SELECT Kuva_ID, Kuva_otsikko, Kuva_desc, Kuva_tila, Kuva_aika, Lat, Lng, Kuva_n, Kuva_s, Kuva_w, Kuva_e FROM Karttakuvat 
        ORDER BY FIELD(Kuva_tila, 'Vastaanotettu', 'Hyväksytty', 'Hylätty', 'Peruutettu'), Kuva_aika DESC";
//$kuvat = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC); //<-- tämä rivi kusi. Ei päässy sisään muuten kui laittamalla kommenttiin.
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin – Karttakuvien hallinta</title>

        <?php include "Header.php";?>
        
    <style>
        .admin-kuva {
            height: 200px;
            object-fit: cover;
        }
        .kortti-passiivinen {
            opacity: 0.75;
        }
    </style>
</head>
<body class="bg-light">

    <div class="container mt-4 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="fw-bold mb-0">Admin – Kuvien hallinta</h1>
            <a href="Etusivu.php" class="btn btn-outline-dark">← Takaisin kartalle</a>
        </div>

        <?php if (empty($kuvat)): ?>
            <div class="info alert text-center"><p>Ei lähetettyjä kuvia järjestelmässä.</p></div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-3 g-4">
                <?php foreach ($kuvat as $kuva): ?>
                    <?php 
                        $id = (int)$kuva["Kuva_ID"];
                        $tila = $kuva["Kuva_tila"];
                        $aika = date("d.m.Y H:i", strtotime($kuva["Kuva_aika"]));
                        $onPassiivinen = ($tila === "Hylätty" || $tila === "Peruutettu");
                        if ($kuva["Kuva_n"] !== null) {
                            $keskiLat = ($kuva["Kuva_n"] + $kuva["Kuva_s"]) / 2;
                            $keskiLng = ($kuva["Kuva_w"] + $kuva["Kuva_e"]) / 2;
                        } else {
                            $keskiLat = $kuva["Lat"];
                            $keskiLng = $kuva["Lng"];
                        }
                        $keskiLat = round((float)$keskiLat, 5);
                        $keskiLng = round((float)$keskiLng, 5);
                    ?>
                    <div class="col">
                        <div class="card h-100 shadow-sm <?= $onPassiivinen ? 'kortti-passiivinen' : '' ?>">
                            <img src="kuva.php?id=<?= $id ?>" class="card-img-top admin-kuva" alt="Esikatselu">
                            
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title mb-0"><?= htmlspecialchars($kuva["Kuva_otsikko"]) ?></h5>
                                    <span class="badge bg-secondary">#<?= $id ?></span>
                                </div>
                                <p class="card-text small text-muted mb-2"><?= htmlspecialchars($kuva["Kuva_desc"]) ?></p>
                                <p class="small mb-1"><strong>Lähetetty:</strong> <?= $aika ?></p>
                                <p class="small mb-0"><strong>Sijainti:</strong> <a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= $keskiLat ?>&amp;mlon=<?= $keskiLng ?>#map=14/<?= $keskiLat ?>/<?= $keskiLng ?>"><?= $keskiLat ?>, <?= $keskiLng ?></a></p>
                            </div>

                            <div class="card-footer bg-white border-top-0 pb-3">
                                <!-- TILA -->
                                <?php if ($tila === "Hyväksytty"): ?>
                                    <div class="alert alert-success py-1 px-2 mb-2 text-center fw-bold">✓ Hyväksytty (Kartalla)</div>
                                <?php elseif ($tila === "Hylätty"): ?>
                                    <div class="alert alert-danger py-1 px-2 mb-2 text-center fw-bold">✕ Hylätty</div>
                                <?php elseif ($tila === "Peruutettu"): ?>
                                    <div class="alert alert-secondary py-1 px-2 mb-2 text-center fw-bold">⊘ Peruutettu</div>
                                <?php else: ?>
                                    <div class="alert alert-warning py-1 px-2 mb-2 text-center fw-bold">● Vastaanotettu</div>
                                <?php endif; ?>

                                <!-- TOIMINTONAPIT -->
                                <div class="d-grid gap-2">
                                    <?php if ($tila !== "Hyväksytty"): ?>
                                        <form method="POST">
                                            <input type="hidden" name="hyvaksy_id" value="<?= $id ?>">
                                            <button type="submit" class="btn btn-success btn-sm w-100">Hyväksy kartalle</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($tila !== "Hylätty"): ?>
                                        <form method="POST">
                                            <input type="hidden" name="hylkaa_id" value="<?= $id ?>">
                                            <button type="submit" class="btn btn-warning btn-sm w-100">Hylkää</button>
                                        </form>
                                    <?php endif; ?>

                                    <form method="POST" onsubmit="return confirm('Poistetaanko kuva pysyvästi palvelimelta?');">
                                        <input type="hidden" name="poista_id" value="<?= $id ?>">
                                        <button type="submit" class="poista btn">Poista pysyvästi</button>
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
