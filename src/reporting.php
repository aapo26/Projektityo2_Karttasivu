<?php
require_once "Yhteys.php";
require_once "Oikeudet.php";

$kayttaja = vaadi_kirjautuminen();
if (!in_array($_SERVER["REQUEST_METHOD"], ["GET", "POST"], true)) {
    http_response_code(405);
    exit("Virheellinen pyyntö.");
}

$kuvaId = filter_input(
    $_SERVER["REQUEST_METHOD"] === "POST" ? INPUT_POST : INPUT_GET,
    "kuva_id",
    FILTER_VALIDATE_INT
);

if (!$kuvaId) {
    header("Location: Etusivu.php?ilmoitus=epaonnistui");
    exit;
}

$kuvaStmt = $pdo->prepare(
    "SELECT Kuva_ID, Kuva_otsikko
     FROM Karttakuvat
     WHERE Kuva_ID = ?
       AND Kuva_tila = 'Hyväksytty'
       AND (Kuva_lisaaja IS NULL OR Kuva_lisaaja <> ?)"
);
$kuvaStmt->execute([$kuvaId, $kayttaja["User_ID"]]);
$kuva = $kuvaStmt->fetch(PDO::FETCH_ASSOC);

if (!$kuva) {
    header("Location: Etusivu.php?ilmoitus=epaonnistui");
    exit;
}

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

$virhe = "";
$syy = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = is_string($_POST["csrf"] ?? null) ? $_POST["csrf"] : "";
    if (!hash_equals($_SESSION["csrf"], $token)) {
        http_response_code(403);
        exit("Pyyntöä ei voitu vahvistaa.");
    }

    $syy = is_string($_POST["syy"] ?? null) ? trim($_POST["syy"]) : "";
    if ($syy === "" || mb_strlen($syy) > 1000) {
        $virhe = "Kirjoita ilmoituksen syy (enintään 1000 merkkiä).";
    } else {
        $stmt = $pdo->prepare(
            "UPDATE Karttakuvat
             SET Kuva_tila = 'Ilmiannettu', Kuva_ilmianto_syy = ?
             WHERE Kuva_ID = ?
               AND Kuva_tila = 'Hyväksytty'
               AND (Kuva_lisaaja IS NULL OR Kuva_lisaaja <> ?)"
        );
        $stmt->execute([$syy, $kuvaId, $kayttaja["User_ID"]]);

        if ($stmt->rowCount() === 1) {
            header("Location: Etusivu.php?ilmoitus=onnistui");
            exit;
        }

        header("Location: Etusivu.php?ilmoitus=epaonnistui");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ilmianna kuva</title>
    <link rel="stylesheet" href="Sivut.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include "Header.php"; ?>
    <main class="container flex-grow-1 mt-5 mb-5" style="max-width: 600px;">
        
        <?php if ($virhe !== ""): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($virhe, ENT_QUOTES, "UTF-8") ?></div>
        <?php endif; ?>
        <form action="reporting.php" method="POST" class="lomake-laatikko container m-5 p-5 px-md-5 col-md-6 col-lg-4 mx-auto rounded-3">
            <h1 class="text-center mb-4">Ilmianna kuva</h1>
            <div class="kentta-ryhma">
                <input type="hidden" name="kuva_id" value="<?= (int)$kuva["Kuva_ID"] ?>">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8") ?>">
            </div>
            <div class="kentta-ryhma">
                <label for="syy" class="form-label"><strong>Ilmoituksen syy:</strong></label>
                <textarea name="syy" id="syy" class="form-control" rows="5" maxlength="1000" required><?= htmlspecialchars($syy, ENT_QUOTES, "UTF-8") ?></textarea>
            </div>
            
            <button type="submit" class="poista btn" style="max-width: 100%; width: 200px;">Lähetä ilmoitus</button>
            <a href="Etusivu.php" class="undo btn" style="max-width: 100%; width: 200px;">Peruuta</a>
            
        </form>
    </main>
    <?php include "footer.php"; ?>
</body>
</html>
