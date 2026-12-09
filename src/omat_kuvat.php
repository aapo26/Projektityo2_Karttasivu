<?php
require "istunto.php";
$k = vaadi_kirjautuminen();
$stmt = $pdo->prepare("SELECT * FROM Kuva WHERE Kuva_lisaaja = ? ORDER BY Kuva_ID DESC");
$stmt->execute([$k["User_ID"]]);
$kuvat = $stmt->fetchAll();
$tilat = ["pending" => "Odottaa hyväksyntää", "approved" => "Hyväksytty", "rejected" => "Hylätty"];
?>
<!DOCTYPE html>
<html lang="fi">
<head><meta charset="UTF-8"><title>Omat kuvat</title></head>
<body>
<?php valikko(); ?>
<h1>Omat kuvat</h1>
<?php if (!$kuvat): ?><p>Ei vielä kuvia.</p><?php endif; ?>
<?php foreach ($kuvat as $kuva): ?>
    <p>
        <img src="kuva.php?id=<?= (int)$kuva["Kuva_ID"] ?>" width="200" alt=""><br>
        <b><?= h($kuva["Kuva_otsikko"]) ?></b> – <?= h($tilat[$kuva["Kuva_tila"]] ?? $kuva["Kuva_tila"]) ?>
    </p>
<?php endforeach; ?>
</body>
</html>
