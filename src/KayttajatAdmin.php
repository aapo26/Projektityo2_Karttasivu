<?php
session_start();
require_once "Yhteys.php";

require_once "Oikeudet.php";

// Vain ylläpitäjä (rooli Admin) pääsee tälle sivulle
vaadi_admin();

// Haetaan kaikki roolit pudotusvalikkoa ja tarkistuksia varten
$tierStmt = $pdo->query("SELECT Tier_ID, Tier_nimi FROM User_Tier ORDER BY Tier_ID ASC");
$roolit = $tierStmt->fetchAll(PDO::FETCH_ASSOC);
$sallitutRoolit = array_map('intval', array_column($roolit, 'Tier_ID'));
$inactiveId = tier_id("Inactive", 4);
$adminId = tier_id("Admin", 3);

// Käsitelee POST-pyynnöt (Inactive-tila ja tietojen muokkaus)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    // Tilin asettaminen Inactive-tilaan
    if (isset($_POST["aseta_inactive_id"])) {
        $kohde_id = filter_input(INPUT_POST, "aseta_inactive_id", FILTER_VALIDATE_INT);
        // Estää oman admin-tilin deaktivointi vahingossa
        if ($kohde_id && $kohde_id !== (int)$_SESSION['user_id']) {
            $stmt = $pdo->prepare("UPDATE User SET User_tiering = ? WHERE User_ID = ?");
            $stmt->execute([$inactiveId, $kohde_id]);
        }
    }

    // Käyttäjätietojen muokkaaminen
    if (isset($_POST["tallenna_kayttaja"])) {
        $kohde_id = filter_input(INPUT_POST, "muokkaa_id", FILTER_VALIDATE_INT);
        $etunimi = trim($_POST["etunimi"] ?? "");
        $sukunimi = trim($_POST["sukunimi"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $tier_id = filter_input(INPUT_POST, "tier_id", FILTER_VALIDATE_INT);

        // Ei saa muuttaa omaa rooliaan pois Admin-tasolta, eikä antaa olematonta roolia
        $omaTunnus = (int)$_SESSION['user_id'];
        $omaRooliOk = ($kohde_id !== $omaTunnus) || ($tier_id === $adminId);

        if ($kohde_id && $etunimi !== "" && $sukunimi !== "" && filter_var($email, FILTER_VALIDATE_EMAIL)
            && in_array($tier_id, $sallitutRoolit, true) && $omaRooliOk) {
            // Sähköposti ei saa olla toisella käyttäjällä
            $onJo = $pdo->prepare("SELECT User_ID FROM User WHERE User_email = ? AND User_ID <> ?");
            $onJo->execute([$email, $kohde_id]);
            if (!$onJo->fetch()) {
                $stmt = $pdo->prepare("UPDATE User SET User_etunimi = ?, User_sukunimi = ?, User_email = ?, User_tiering = ? WHERE User_ID = ?");
                $stmt->execute([$etunimi, $sukunimi, $email, $tier_id, $kohde_id]);
            }
        }
    }

    // Säilyttää mahdollisen hakuehdon uudelleenohjauksessa
    $hakuParam = isset($_POST["aktiivinen_haku"]) && $_POST["aktiivinen_haku"] !== "" 
        ? "?haku_id=" . urlencode($_POST["aktiivinen_haku"]) 
        : "";
    header("Location: KayttajatAdmin.php" . $hakuParam);
    exit;
}

// Tarkistaa muokkaustila (?muokkaa=ID) ja ID-haku (?haku_id=ID)
$muokattava_id = filter_input(INPUT_GET, "muokkaa", FILTER_VALIDATE_INT);
$haku_id = filter_input(INPUT_GET, "haku_id", FILTER_VALIDATE_INT);

// Hakee käyttäjät (Joko haetulla ID:llä tai kaikki)
if ($haku_id) {
    $sql = "SELECT u.User_ID, u.User_etunimi, u.User_sukunimi, u.User_email, u.User_luotu, u.User_tiering, t.Tier_nimi
            FROM User u
            JOIN User_Tier t ON u.User_tiering = t.Tier_ID
            WHERE u.User_ID = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$haku_id]);
} else {
    $sql = "SELECT u.User_ID, u.User_etunimi, u.User_sukunimi, u.User_email, u.User_luotu, u.User_tiering, t.Tier_nimi
            FROM User u
            JOIN User_Tier t ON u.User_tiering = t.Tier_ID
            ORDER BY u.User_ID ASC";
    $stmt = $pdo->query($sql);
}
$kayttajat = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Käyttäjät</title>
    <link rel="stylesheet" href="sivut.css">
    <style>
        .haku-palkki {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            margin-bottom: 25px;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            border: 1px solid #ddd;
        }
        .haku-palkki input[type="number"] {
            padding: 9px 12px;
            border: 1px solid #999;
            border-radius: 8px;
            width: 180px;
            margin-top: 0;
        }
        .haku-palkki button, .haku-palkki a.btn {
            margin-top: 0;
        }
    </style>
</head>
<body>

    <?php include 'Header.php'; ?>

    <main class="sivu-sisalto">
        <div class="container text-center my-5 py-5">
            <h1>Admin – Käyttäjien hallinta</h1>
            <p>
                <a href="Etusivu.php">← Etusivulle</a> | 
                <a href="KuvatAdmin.php">Siirry kuvien tarkastukseen →</a>
            </p>
        </div>
        
        <div class="haku container text-center my-5 py-5 ">
            <!-- ID-hakulomake -->
            <form action="KayttajatAdmin.php" method="GET" class="haku-palkki">
                <label for="haku_id"><strong>Hae User_ID:llä:</strong></label>
                <input type="number" id="haku_id" name="haku_id" min="1" placeholder="Esim. 3" value="<?= $haku_id ?: '' ?>">
                <button type="submit" class="btn btn-primary">Hae</button>
                <?php if ($haku_id): ?>
                    <a href="KayttajatAdmin.php" class="btn btn-secondary">Näytä kaikki</a>
                <?php endif; ?>
                
            </form>
        </div>
        <?php if (empty($kayttajat)): ?>
            <p class="text-center my-5 py-5 mx-auto">
                <?= $haku_id ? "Käyttäjää ID:llä #" . $haku_id . " ei löytynyt." : "Ei käyttäjiä järjestelmässä." ?>
            </p>
        <?php else: ?>
            <div class="user-columns">
                <!-- Etistään tiedot kortteihin -->
                <?php foreach ($kayttajat as $user): ?>
                    <?php 
                        $id = (int)$user["User_ID"];
                        $tier = (int)$user["User_tiering"];
                        $onInactive = ($user["Tier_nimi"] === "Inactive");
                        $onAdminRooli = ($user["Tier_nimi"] === "Admin");
                        $onWorker = ($user["Tier_nimi"] === "Worker");
                        $luotu = date("d.m.Y H:i", strtotime($user["User_luotu"]));
                        $kokoNimi = $user["User_etunimi"] . " " . $user["User_sukunimi"];
                    ?>

                    <!-- Käyttäjän tierit, muokkaus, poisto, yms. -->
                    <div class="palvelu-kortti <?= $onInactive ? 'kortti-passiivinen' : '' ?>">
                        <?php if ($muokattava_id === $id): ?>
                            <div class="kentta-ryhma mx-auto">
                                <h2>Muokkaa käyttäjää #<?= $id ?></h2>
                                <form action="KayttajatAdmin.php" method="POST">
                                    <input type="hidden" name="muokkaa_id" value="<?= $id ?>">
                                    <input type="hidden" name="aktiivinen_haku" value="<?= $haku_id ?: '' ?>">

                                    <div class="kentta-ryhma">
                                        <label>Etunimi:</label>
                                        <input type="text" name="etunimi" value="<?= htmlspecialchars($user["User_etunimi"]) ?>" required class="form-control">
                                    </div>

                                    <div class="kentta-ryhma">
                                        <label>Sukunimi:</label>
                                        <input type="text" name="sukunimi" value="<?= htmlspecialchars($user["User_sukunimi"]) ?>" required class="form-control">
                                    </div>

                                    <div class="kentta-ryhma">
                                        <label>Sähköposti:</label>
                                        <input type="email" name="email" value="<?= htmlspecialchars($user["User_email"]) ?>" required class="form-control">
                                    </div>

                                    <div class="kentta-ryhma">
                                        <label>Käyttäjätaso (Tier):</label>
                                        <select name="tier_id" class="form-control">
                                            <?php foreach ($roolit as $rooli): ?>
                                                <option value="<?= (int)$rooli["Tier_ID"] ?>" <?= ((int)$rooli["Tier_ID"] === $tier) ? "selected" : "" ?>>
                                                    <?= (int)$rooli["Tier_ID"] ?> – <?= htmlspecialchars($rooli["Tier_nimi"]) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="toiminnot">
                                        <button type="submit" name="tallenna_kayttaja" class="save btn">Tallenna muutokset</button>
                                        <a href="KayttajatAdmin.php<?= $haku_id ? '?haku_id=' . $haku_id : '' ?>" class="undo btn">Peruuta</a>
                                    </div>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="users rounded-3">
                                    <div> <!-- Näyttää käyttäjän tiedot -->
                                        <h2 class="text-center"><?= htmlspecialchars($kokoNimi) ?> <br> (ID #<?= $id ?>)</h2>
                                        <?php if ($onInactive): ?>
                                            <span class="tila-badge inactive">⊘ Inactive</span>
                                        <?php elseif ($onAdminRooli): ?>
                                            <span class="tila-badge admin">★ Admin</span>
                                        <?php else: ?>
                                            <span class="tila-badge user">● User</span>
                                        <?php endif; ?>
                                        <p class="text-center"><small>Tili luotu: <?= $luotu ?></small></p>
                                        <p><strong>Etunimi:</strong> <?= htmlspecialchars($user["User_etunimi"]) ?></p>
                                        <p><strong>Sukunimi:</strong> <?= htmlspecialchars($user["User_sukunimi"]) ?></p>
                                        <p><strong>Sähköposti:</strong> <?= htmlspecialchars($user["User_email"]) ?></p>
                                        <p><strong>Taso:</strong> <?= htmlspecialchars($user["Tier_nimi"]) ?> (<?= $tier ?>)</p>

                                        
                                    </div>
                                    <div class="toiminnot">
                                        <?php if (!$onInactive && $id !== (int)$_SESSION['user_id']): ?>
                                            <form action="KayttajatAdmin.php" method="POST" onsubmit="return confirm('Haluatko varmasti asettaa käyttäjän #<?= $id ?> (<?= htmlspecialchars($kokoNimi) ?>) Inactive-tilaan?');">
                                                <input type="hidden" name="aseta_inactive_id" value="<?= $id ?>">
                                                <input type="hidden" name="aktiivinen_haku" value="<?= $haku_id ?: '' ?>">
                                                <button type="submit" class="poista btn">Poista tili</button>
                                            </form>
                                        <?php endif; ?>

                                        <a href="KayttajatAdmin.php?muokkaa=<?= $id ?><?= $haku_id ? '&haku_id=' . $haku_id : '' ?>" 
                                        class="muokkaa btn ">
                                            Muokkaa
                                        </a>
                                </div>
                            </div>
                            
                            

                            
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

</body>
</html>
