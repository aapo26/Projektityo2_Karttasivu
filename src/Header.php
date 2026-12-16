<link rel="stylesheet" href="header.css">
<?php
require_once __DIR__ . "/Oikeudet.php";

$headerKayttaja = nykyinen_kayttaja();
$onKirjautunut = ($headerKayttaja !== null);
$onAdmin = on_admin();
?>
<head>
  <link rel="stylesheet" href="sivut.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

  <nav class="navbar navbar-expand-sm navbar-dark bg-dark text-white position-relative site-navbar">
    <div class="container-fluid">
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mynavbar" aria-controls="mynavbar" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <a class="navbar-brand site-navbar-logo" href="Etusivu.php"><img src="internalpics/PicPlacelogo.png" alt="Nettisivun logo"></a>
      <div class="collapse navbar-collapse" id="mynavbar">
        <!-- Vasemman puolen linkit -->
        <ul class="navbar-nav me-auto">
          <li class="nav-item">
            <a href="Etusivu.php" class="nav-link">Etusivu</a>
          </li>
          <?php if ($onAdmin): ?> <!-- Näytetään vain adminille -->
            <li class="nav-item">
              <a href="KuvatAdmin.php" class="nav-link">Admin Kuva Tarkastus</a>
            </li>
            <li class="nav-item">
              <a href="KayttajatAdmin.php" class="nav-link">Admin Käyttäjät</a>
            </li>
          <?php endif; ?>
        </ul>
        <!-- Oikean puolen linkit -->
        <ul class="navbar-nav ms-auto">
          <?php if ($onKirjautunut): ?> <!-- Näytetään vain kirjautuneille -->
            <li class="nav-item">
              <a href="Profiili.php" class="nav-link">Profiili (<?= htmlspecialchars($headerKayttaja["User_etunimi"]) ?>)</a>
            </li>
            <li class="nav-item">
              <a href="vaihda_salasana.php" class="nav-link">Vaihda salasana</a>
            </li>
          <?php else: ?> <!-- Näytetään vain kirjautumattomille -->
            <li class="nav-item">
              <a href="kirjautuminen.php" class="nav-link">Kirjaudu</a>
            </li>
            <li class="nav-item">
              <a href="rekisterointi.php" class="nav-link">Rekisteröidy</a>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
