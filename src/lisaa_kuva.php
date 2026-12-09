<?php
require "istunto.php";
$k = vaadi_kirjautuminen();
$viesti = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    tarkista_csrf();
    $otsikko = syote("otsikko");
    $kuvaus = syote("kuvaus");
    $lat = filter_var(str_replace(",", ".", syote("lat")), FILTER_VALIDATE_FLOAT);
    $lng = filter_var(str_replace(",", ".", syote("lng")), FILTER_VALIDATE_FLOAT);
    $tiedosto = $_FILES["kuva"] ?? null;
    $tyypit = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];

    if ($otsikko === "" || preg_match_all('/./su', $otsikko) > 100 || preg_match_all('/./su', $kuvaus) > 1000) {
        $viesti = "Otsikko on pakollinen (max 100 merkkiä, kuvaus max 1000).";
    } elseif ($lat === false || $lng === false || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        $viesti = "Virheelliset koordinaatit.";
    } elseif (!$tiedosto || !is_int($tiedosto["error"]) || $tiedosto["error"] !== UPLOAD_ERR_OK) {
        $viesti = "Kuvan lähetys epäonnistui (enimmäiskoko 5 MB).";
    } elseif ($tiedosto["size"] > 5 * 1024 * 1024) {
        $viesti = "Kuva on yli 5 MB.";
    } else {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tiedosto["tmp_name"]);
        if (!isset($tyypit[$mime]) || !getimagesize($tiedosto["tmp_name"])) {
            $viesti = "Vain JPG-, PNG- ja WEBP-kuvat ovat sallittuja.";
        } else {
            $nimi = bin2hex(random_bytes(16)) . "." . $tyypit[$mime];
            $polku = UPLOAD_KANSIO . "/" . $nimi;
            if (!move_uploaded_file($tiedosto["tmp_name"], $polku)) {
                $viesti = "Tallennus epäonnistui. Tarkista uploads-kansion oikeudet.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO Kuva (Kuva_lisaaja, Kuva_otsikko, Kuva_desc, Kuva_tiedosto, Kuva_lat, Kuva_lng) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$k["User_ID"], $otsikko, $kuvaus, $nimi, $lat, $lng]);
                } catch (PDOException $e) {
                    unlink($polku);
                    throw $e;
                }
                header("Location: omat_kuvat.php");
                exit();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fi">
<head>
<meta charset="UTF-8"><title>Lisää kuva</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>#map { height: 400px; }</style>
</head>
<body>
<?php valikko(); ?>
<h1>Lisää kuva</h1>
<p><?= h($viesti) ?></p>
<p>Klikkaa sijainti kartalta tai kirjoita koordinaatit.</p>
<div id="map"></div>
<form method="post" enctype="multipart/form-data">
    <?= csrf_kentta() ?>
    <p>Leveysaste: <input id="lat" name="lat" value="<?= h(syote("lat")) ?>" required></p>
    <p>Pituusaste: <input id="lng" name="lng" value="<?= h(syote("lng")) ?>" required></p>
    <p>Otsikko: <input name="otsikko" maxlength="100" value="<?= h(syote("otsikko")) ?>" required></p>
    <p>Kuvaus: <textarea name="kuvaus" maxlength="1000"><?= h(syote("kuvaus")) ?></textarea></p>
    <p>Kuva (max 5 MB): <input type="file" name="kuva" accept="image/jpeg,image/png,image/webp" required></p>
    <button>Lähetä hyväksyttäväksi</button>
</form>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
var map = L.map("map").setView([62, 25], 4);
L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
    attribution: "&copy; OpenStreetMap contributors"
}).addTo(map);
var lat = document.getElementById("lat"), lng = document.getElementById("lng"), merkki = null;

function aseta(sijainti) {
    if (merkki) merkki.setLatLng(sijainti);
    else merkki = L.marker(sijainti).addTo(map);
}
map.on("click", function (e) {
    var s = e.latlng.wrap();
    lat.value = s.lat.toFixed(6);
    lng.value = s.lng.toFixed(6);
    aseta(s);
});
function kentista() {
    var a = parseFloat(lat.value.replace(",", ".")), o = parseFloat(lng.value.replace(",", "."));
    if (Math.abs(a) <= 90 && Math.abs(o) <= 180) { aseta([a, o]); map.panTo([a, o]); }
}
lat.addEventListener("change", kentista);
lng.addEventListener("change", kentista);
kentista();
</script>
</body>
</html>
