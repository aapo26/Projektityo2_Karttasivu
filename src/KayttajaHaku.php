<?php
require_once "Yhteys.php";
require_once "Oikeudet.php";

$haku = trim((string)($_GET["q"] ?? ""));
$tulokset = [];

if ($haku !== "") {
    $inactiveId = tier_id("Inactive", 4);
    $stmt = $pdo->prepare(
        "SELECT User_ID, User_nimimerkki, User_etunimi, User_sukunimi
         FROM `User`
         WHERE User_nimimerkki LIKE ?
           AND User_tiering != ?
         ORDER BY
            CASE WHEN User_nimimerkki LIKE ? THEN 0 ELSE 1 END,
            User_nimimerkki ASC,
            User_etunimi ASC,
            User_sukunimi ASC
         LIMIT 50"
    );
    $hakutermi = "" . $haku . "%";
    $stmt->execute([$hakutermi, $inactiveId, $hakutermi]);
    $tulokset = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Käyttäjähaku</title>
    <link rel="stylesheet" href="sivut.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { margin: 0; background: #f4f6f8; font-family: system-ui, -apple-system, sans-serif; color: #222; }
        .haku-sisalto { max-width: 800px; margin: 30px auto; padding: 0 16px; }
        .haku-kortti { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 2px 10px rgba(0,0,0,.08); }
        .tuloslista { list-style: none; padding: 0; margin: 20px 0 0; }
        .tuloslista li { border-bottom: 1px solid #e8e8e8; }
        .tuloslista li:last-child { border-bottom: none; }
        .tuloslista a { display: block; padding: 14px 10px; color: #1976d2; text-decoration: none; font-weight: bold; }
        .tuloslista a:hover { background: #f7f9fb; }
        .tuloslista small { display: block; color: #666; font-weight: normal; margin-top: 3px; }
    </style>
</head>
<body>
<?php include "Header.php"; ?>

<main class="haku-sisalto">
    <div class="haku-kortti">
        <h1 class="h3 mb-3">Käyttäjähaku</h1>

        <form action="KayttajaHaku.php" method="GET" class="d-flex" role="search">
            <input class="form-control" type="search" name="q" value="<?= htmlspecialchars($haku) ?>" placeholder="Hae nimimerkillä" maxlength="100" required>
            <button class="btn btn-primary ms-2" type="submit">Hae</button>
        </form>

        <?php if ($haku === ""): ?>
            <p class="text-muted mt-3 mb-0">Kirjoita hakusana löytääksesi käyttäjiä.</p>
        <?php elseif (empty($tulokset)): ?>
            <p class="text-muted mt-3 mb-0">Käyttäjiä ei löytynyt hakusanalla "<strong><?= htmlspecialchars($haku) ?></strong>".</p>
        <?php else: ?>
            <ul class="tuloslista">
                <?php foreach ($tulokset as $kayttaja): ?>
                    <?php
                    $nimimerkki = trim((string)($kayttaja["User_nimimerkki"] ?? ""));
                    $nimi = trim(($kayttaja["User_etunimi"] ?? "") . " " . ($kayttaja["User_sukunimi"] ?? ""));
                    $naytettava = $nimimerkki !== "" ? $nimimerkki : ($nimi !== "" ? $nimi : "Käyttäjä #" . (int)$kayttaja["User_ID"]);
                    ?>
                    <li>
                        <a href="KayttajaProfiili.php?id=<?= (int)$kayttaja["User_ID"] ?>">
                            <?= htmlspecialchars($naytettava) ?>
                            <?php if ($nimimerkki !== "" && $nimi !== ""): ?>
                                <small><?= htmlspecialchars($nimi) ?></small>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<?php include "footer.php"; ?>
</body>
</html>
