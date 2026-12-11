<link rel="stylesheet" href="header.css">
<?php
require_once __DIR__ . "/Oikeudet.php";

$headerKayttaja = nykyinen_kayttaja();
$onKirjautunut = ($headerKayttaja !== null);
$onAdmin = on_admin();
?>

<header class="sivun-header">
  <nav class="navigaatio">
    <!-- Vasemman puolen linkit -->
    <ul class="nav-ryhma nav-vasen">
      <li><a href="Etusivu.php" class="nav-link">Etusivu</a></li>
      <?php if ($onAdmin): ?>
        <li><a href="KuvatAdmin.php" class="nav-link">Admin Kuva Tarkastus</a></li>
        <li><a href="KayttajatAdmin.php" class="nav-link">Admin Käyttäjät</a></li>
      <?php endif; ?>
    </ul>

    <!-- Oikean puolen linkit -->
    <ul class="nav-ryhma nav-oikea">
      <?php if ($onKirjautunut): ?>
        <li><a href="Profiili.php" class="nav-link">Profiili (<?= htmlspecialchars($headerKayttaja["User_etunimi"]) ?>)</a></li>
        <li><a href="vaihda_salasana.php" class="nav-link">Vaihda salasana</a></li>
      <?php else: ?>
        <li><a href="kirjautuminen.php" class="nav-link">Kirjaudu</a></li>
        <li><a href="rekisterointi.php" class="nav-link">Rekisteröidy</a></li>
      <?php endif; ?>
    </ul>
  </nav>
</header>
