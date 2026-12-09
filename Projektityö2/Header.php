<link rel="stylesheet" href="header.css">
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$onKirjautunut = (isset($_SESSION["kirjautunut"]) && $_SESSION["kirjautunut"] === true);
$eiPelitSivulla = (basename($_SERVER['PHP_SELF']) !== 'Pelit.php');
$onEtusivu = (basename($_SERVER['PHP_SELF']) === 'Etusivu.php');

// Tarkistaaonko käyttäjä Admin (User_tiering = 3)
$onAdmin = false;
if (isset($_SESSION['user_id'])) {
    require_once "Yhteys.php";
    $stmt = $pdo->prepare("SELECT User_tiering FROM User WHERE User_ID = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userRow = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($userRow && (int)$userRow['User_tiering'] === 3) {
        $onAdmin = true;
    }
}
?>

<header class="sivun-header">
  <nav class="navigaatio">
    <!-- Vasemman puolen linkit -->
    <ul class="nav-ryhma nav-vasen">
      <li><a href="Etusivu.php" class="nav-link">Etusivu</a></li>
      <li><a href="KuvatAdmin.php" class="nav-link">Admin Kuva Tarkastus</a></li>
</header>
