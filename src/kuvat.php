<?php
require "istunto.php";
$kuvat = $pdo->query("SELECT Kuva_ID, Kuva_otsikko, Kuva_desc, Kuva_lat, Kuva_lng FROM Kuva WHERE Kuva_tila = 'approved'")->fetchAll();
header("Content-Type: application/json; charset=utf-8");
echo json_encode($kuvat, JSON_THROW_ON_ERROR);
