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
              <a href="ReportAdmin.php" class="nav-link">Kuva Reportointien Tarkastus</a>
            </li>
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
          <li class="nav-item d-flex align-items-center me-sm-2 mb-2 mb-sm-0">
            <form class="d-flex" action="KayttajaHaku.php" method="GET" role="search">
              <input
                class="form-control form-control-sm"
                type="search"
                name="q"
                placeholder="Hae nimimerkillä"
                aria-label="Hae käyttäjiä"
                value="<?= htmlspecialchars(trim((string)($_GET["q"] ?? ""))) ?>"
                maxlength="100"
              >
              <button class="btn btn-outline-light btn-sm ms-2" type="submit" aria-label="Hae">
                <i class="bi bi-search"></i>
              </button>
            </form>
          </li>
          <?php if ($onKirjautunut): ?> <!-- Näytetään vain kirjautuneille -->
            <li class="nav-item">
              <a href="Profiili.php" class="nav-link">Profiili (<?= htmlspecialchars($headerKayttaja["User_etunimi"]) ?>)</a>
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
