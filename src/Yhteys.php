<?php

date_default_timezone_set('Europe/Helsinki');

$host = "db";
$dbname = "Kuvatesti";
$username = "root";
$password = "root";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->exec("SET time_zone = '" . date('P') . "'");

} catch (PDOException $e) {
    die("Tietokantayhteys epäonnistui.");
}
