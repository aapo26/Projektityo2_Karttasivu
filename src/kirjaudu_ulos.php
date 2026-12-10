<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $_SESSION = [];

    session_destroy();

    header("Location: kirjautuminen.php?viesti=ulos_ok");
    exit();
}

header("Location: Profiili.php");
exit();
?>
