<link rel="stylesheet" href="header.css">
<?php
require_once __DIR__ . "/Oikeudet.php";

$headerKayttaja = nykyinen_kayttaja();
$onKirjautunut = ($headerKayttaja !== null);
$onAdmin = on_admin();
?>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Karttasivu</title>
  <link rel="stylesheet" href="header.css">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>

  <nav class="navbar navbar-expand-sm navbar-dark bg-dark text-white position-relative">
    <div class="container-fluid">
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mynavbar">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mynavbar">
        <!-- Vasemman puolen linkit -->
        <ul class="navbar-nav me-auto">
          <li class="nav-item">
            <a href="Etusivu.php" class="nav-link">Etusivu</a>
          </li>
          <?php if ($onAdmin): ?>
            <li class="nav-item">
              <a href="KuvatAdmin.php" class="nav-link">Admin Kuva Tarkastus</a>
            </li>
            <li class="nav-item">
              <a href="KayttajatAdmin.php" class="nav-link">Admin Käyttäjät</a>
            </li>
          <?php endif; ?>
        </ul>

        <a class="navbar-brand position-absolute top-50 start-50 translate-middle" href="">Logo</a>
          
        <!-- Oikean puolen linkit -->
        <ul class="navbar-nav ms-auto">
          <?php if ($onKirjautunut): ?>
            <li class="nav-item">
              <a href="Profiili.php" class="nav-link">Profiili (<?= htmlspecialchars($headerKayttaja["User_etunimi"]) ?>)</a>
            </li>
            <li class="nav-item">
              <a href="vaihda_salasana.php" class="nav-link">Vaihda salasana</a>
            </li>
          <?php else: ?>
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
</body>