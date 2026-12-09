<?php
require "istunto.php";
vaadi_admin();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    tarkista_csrf();
    $tila = syote("tila");
    if (in_array($tila, ["approved", "rejected"], true)) {
        $stmt = $pdo->prepare("UPDATE Kuva SET Kuva_tila = ?, Kuva_kasitelty = NOW() WHERE Kuva_ID = ?");
        $stmt->execute([$tila, (int)syote("id")]);
    }
    header("Location: yllapito.php");
    exit();
}

$kuvat = $pdo->query("SELECT Kuva.*, User.User_etunimi, User.User_sukunimi FROM Kuva JOIN User ON User.User_ID = Kuva.Kuva_lisaaja WHERE Kuva_tila = 'pending' ORDER BY Kuva_ID")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fi">
<head><meta charset="UTF-8"><title>Ylläpito</title></head>
<body>
<?php valikko(); ?>
<h1>Hyväksymistä odottavat kuvat</h1>
<?php if (!$kuvat): ?><p>Ei odottavia kuvia.</p><?php endif; ?>
<?php foreach ($kuvat as $kuva): ?>
    <hr>
    <img src="kuva.php?id=<?= (int)$kuva["Kuva_ID"] ?>" width="300" alt="">
    <p><b><?= h($kuva["Kuva_otsikko"]) ?></b><br>
    <?= h($kuva["Kuva_desc"]) ?><br>
    Lisääjä: <?= h($kuva["User_etunimi"] . " " . $kuva["User_sukunimi"]) ?><br>
    Sijainti: <a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= h($kuva["Kuva_lat"]) ?>&amp;mlon=<?= h($kuva["Kuva_lng"]) ?>#map=12/<?= h($kuva["Kuva_lat"]) ?>/<?= h($kuva["Kuva_lng"]) ?>"><?= h($kuva["Kuva_lat"] . ", " . $kuva["Kuva_lng"]) ?></a></p>
    <form method="post">
        <?= csrf_kentta() ?>
        <input type="hidden" name="id" value="<?= (int)$kuva["Kuva_ID"] ?>">
        <button name="tila" value="approved">Hyväksy</button>
        <button name="tila" value="rejected">Hylkää</button>
    </form>
<?php endforeach; ?>
</body>
</html>
