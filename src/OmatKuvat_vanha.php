<?php
require_once "Yhteys.php";
require_once "Oikeudet.php";
vaadi_kirjautuminen();
$kayttaja = nykyinen_kayttaja();

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

// Oman kuvan peruminen
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["peruuta_kuva_id"])) {
    $kuva_id = filter_input(INPUT_POST, "peruuta_kuva_id", FILTER_VALIDATE_INT);
    $token = is_string($_POST["csrf"] ?? null) ? $_POST["csrf"] : "";
    if ($kuva_id && hash_equals($_SESSION["csrf"], $token)) {
        $pdo->prepare("UPDATE Karttakuvat SET Kuva_tila = 'Peruutettu' WHERE Kuva_ID = ? AND Kuva_lisaaja = ? AND Kuva_tila IN ('Vastaanotettu','Hyväksytty')")
            ->execute([$kuva_id, $kayttaja["User_ID"]]);
    }
    header("Location: OmatKuvat.php");
    exit;
}

$stmt = $pdo->prepare(
    "SELECT Kuva_ID, Kuva_otsikko, Kuva_desc, Kuva_tila, Kuva_aika, Kuva_n, Kuva_s, Kuva_w, Kuva_e
     FROM Karttakuvat WHERE Kuva_lisaaja = ? ORDER BY Kuva_aika DESC, Kuva_ID DESC"
);
$stmt->execute([$kayttaja["User_ID"]]);

$julkaisija = ($kayttaja["User_nimimerkki"] ?? "") !== "" ? $kayttaja["User_nimimerkki"] : $kayttaja["User_etunimi"];
$kuvat = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $aika = "";
    if (!empty($r["Kuva_aika"])) {
        try {
            $dt = new DateTime($r["Kuva_aika"], new DateTimeZone("UTC"));
            $dt->setTimezone(new DateTimeZone("Europe/Helsinki"));
            $aika = $dt->format("d.m.Y H:i");
        } catch (Exception $e) {}
    }
    $onSijainti = $r["Kuva_n"] !== null;
    $kuvat[] = [
        "id" => (int)$r["Kuva_ID"],
        "otsikko" => $r["Kuva_otsikko"],
        "kuvaus" => $r["Kuva_desc"] ?? "",
        "tila" => $r["Kuva_tila"],
        "aika" => $aika,
        "n" => $onSijainti ? (float)$r["Kuva_n"] : null,
        "s" => $onSijainti ? (float)$r["Kuva_s"] : null,
        "w" => $onSijainti ? (float)$r["Kuva_w"] : null,
        "e" => $onSijainti ? (float)$r["Kuva_e"] : null,
    ];
}
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Omat kuvat</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f4f6f8; color: #222; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { text-align: center; margin-bottom: 20px; }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; text-align: center; font-weight: bold; }
        .alert-success { background: #d1e7dd; color: #0f5132; }
        .alert-danger { background: #f8d7da; color: #842029; }
        .alert-warning { background: #fff3cd; color: #664d03; }
        .alert-secondary { background: #e2e3e5; color: #41464b; }

        .btn { padding: 9px 16px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .btn:disabled { opacity: 0.5; cursor: default; }
        .btn-success { background: #198754; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-primary { background: #1976d2; color: white; }
        .btn-danger { background: #dc3545; color: white; }

        .kartta-kehys { position: relative; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.08); margin-top: 20px; }
        #kartta { width: 100%; height: 55vh; min-height: 320px; }

        .haku { margin-bottom: 16px; }
        .haku input { width: 100%; max-width: 420px; box-sizing: border-box; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 15px; box-shadow: 0 2px 6px rgba(0,0,0,0.2); }

        .ruudukko { display: grid; grid-template-columns: repeat(6, 1fr); gap: 14px; }
        .ruutu { position: relative; padding: 0; border: none; border-radius: 10px; overflow: hidden; cursor: pointer; aspect-ratio: 4/3; background: white; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .ruutu.valittu { outline: 3px solid #1976d2; }
        .ruutu img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .tila { position: absolute; left: 0; right: 0; bottom: 0; padding: 3px 6px; font-size: 12px; font-weight: bold; }
        .tila-Hyväksytty { background: #d1e7dd; color: #0f5132; }
        .tila-Hylätty { background: #f8d7da; color: #842029; }
        .tila-Peruutettu { background: #e2e3e5; color: #41464b; }
        .tila-Vastaanotettu { background: #fff3cd; color: #664d03; }
        .sivutus { display: flex; justify-content: center; align-items: center; gap: 14px; margin: 18px 0; }

        .modal-tausta { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.55); z-index: 5000; align-items: center; justify-content: center; }
        .modal-tausta.auki { display: flex; }
        .modal-laatikko { background: white; padding: 24px; border-radius: 12px; width: 90%; max-width: 440px; max-height: 90vh; overflow: auto; box-shadow: 0 10px 30px rgba(0,0,0,0.3); }
        .popup-img { width: 100%; max-height: 360px; object-fit: contain; border-radius: 8px; margin-bottom: 10px; }
        .tiedot { list-style: none; margin: 0 0 14px; padding: 0; font-size: 14px; color: #333; }
        .tiedot li { margin-bottom: 4px; }
        .napit { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; flex-wrap: wrap; }
        .napit form { margin: 0; }

        @media (max-width: 900px) { .ruudukko { grid-template-columns: repeat(3, 1fr); } }
    </style>
</head>
<body>
<?php include 'Header.php'; ?>
<div class="container">
    <div class="header">
        <h1>Omat kuvat</h1>
    </div>

    <?php if (empty($kuvat)): ?>
        <div class="alert alert-warning">Et ole vielä lisännyt kuvia. <a href="Etusivu.php">Lisää kuva kartalle</a></div>
    <?php else: ?>
    <div class="haku"><input type="search" id="haku" placeholder="Hae omista kuvista (otsikko, kuvaus tai tila)..."></div>
    <div class="ruudukko" id="ruudukko"></div>
    <div class="sivutus">
        <button type="button" class="btn btn-primary" id="edellinen">&lt;</button>
        <span id="sivunro">1</span>
        <button type="button" class="btn btn-primary" id="seuraava">&gt;</button>
    </div>
    <div class="kartta-kehys"><div id="kartta"></div></div>
    <?php endif; ?>
</div>

<div class="modal-tausta" id="katsoModal">
    <div class="modal-laatikko" onclick="event.stopPropagation()">
        <img id="m-kuva" class="popup-img" src="" alt="Kuva">
        <h3 id="m-otsikko" style="margin: 0 0 8px;"></h3>
        <p id="m-kuvaus" style="margin: 0 0 12px; color: #444;"></p>
        <ul class="tiedot">
            <li><b>Tila:</b> <span id="m-tila"></span></li>
            <li><b>Sijainti:</b> <span id="m-sijainti"></span></li>
            <li><b>Julkaisija:</b> <span id="m-julkaisija"></span></li>
            <li><b>Julkaistu:</b> <span id="m-aika"></span></li>
        </ul>
        <div class="napit">
            <button type="button" class="btn btn-primary" id="m-kartalla" style="display:none">Näytä kartalla</button>
            <form method="POST" id="m-peruuta" onsubmit="return confirm('Haluatko varmasti perua tämän kuvan?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION["csrf"]) ?>">
                <input type="hidden" name="peruuta_kuva_id" id="m-peruuta-id" value="">
                <button type="submit" class="btn btn-danger">Peruuta kuva</button>
            </form>
            <button type="button" class="btn btn-secondary" onclick="suljeModal()">Sulje</button>
        </div>
    </div>
</div>

<?php if (!empty($kuvat)): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    var KUVAT = <?= json_encode($kuvat, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var JULKAISIJA = <?= json_encode($julkaisija, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var SIVUN_KOKO = 18; // 6 x 3
    var sivu = 1, suodatettu = KUVAT.slice(), valittuId = null;

    var kartta = L.map("kartta").setView([64, 26], 5);
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: '&copy; OpenStreetMap', maxZoom: 19
    }).addTo(kartta);
    var laatikot = {}, valittuKerros = null;
    KUVAT.forEach(function (k) {
        if (k.n === null) return;
        laatikot[k.id] = L.rectangle([[k.s, k.w], [k.n, k.e]], {color: "#2563eb", weight: 2, fillOpacity: 0.1})
            .addTo(kartta).on("click", function () { avaa(k); });
    });
    var kaikki = Object.keys(laatikot).map(function (i) { return laatikot[i].getBounds(); });
    if (kaikki.length) {
        var b = kaikki[0];
        kaikki.forEach(function (x) { b = b.extend(x); });
        kartta.fitBounds(b.pad(0.3), {maxZoom: 15});
    }

    function normalisoi(t) { return String(t || "").toLowerCase(); }
    function haku() {
        var sanat = normalisoi(document.getElementById("haku").value).split(/\s+/).filter(Boolean);
        suodatettu = KUVAT.filter(function (k) {
            var teksti = normalisoi(k.otsikko + " " + k.kuvaus + " " + k.tila);
            return sanat.every(function (s) { return teksti.indexOf(s) !== -1; });
        });
        sivu = 1;
        piirra();
    }

    function piirra() {
        var sivuja = Math.max(1, Math.ceil(suodatettu.length / SIVUN_KOKO));
        if (sivu > sivuja) sivu = sivuja;
        var r = document.getElementById("ruudukko");
        r.innerHTML = "";
        suodatettu.slice((sivu - 1) * SIVUN_KOKO, sivu * SIVUN_KOKO).forEach(function (k) {
            var b = document.createElement("button");
            b.type = "button";
            b.className = "ruutu" + (k.id === valittuId ? " valittu" : "");
            b.title = k.otsikko;
            var img = document.createElement("img");
            img.src = "kuva.php?id=" + k.id; img.alt = k.otsikko; img.loading = "lazy";
            var t = document.createElement("span");
            t.className = "tila tila-" + k.tila; t.textContent = k.tila;
            b.appendChild(img); b.appendChild(t);
            b.onclick = function () { avaa(k); };
            r.appendChild(b);
        });
        document.getElementById("sivunro").textContent = sivu + " / " + sivuja;
        document.getElementById("edellinen").disabled = sivu <= 1;
        document.getElementById("seuraava").disabled = sivu >= sivuja;
    }

    function naytaKartalla(k) {
        if (k.n === null) return;
        valittuId = k.id;
        if (valittuKerros) kartta.removeLayer(valittuKerros);
        valittuKerros = L.imageOverlay("kuva.php?id=" + k.id, [[k.s, k.w], [k.n, k.e]]).addTo(kartta);
        kartta.fitBounds([[k.s, k.w], [k.n, k.e]], {maxZoom: 17});
        piirra();
        document.getElementById("kartta").scrollIntoView({behavior: "smooth", block: "center"});
    }

    function avaa(k) {
        document.getElementById("m-kuva").src = "kuva.php?id=" + k.id;
        document.getElementById("m-otsikko").textContent = k.otsikko;
        document.getElementById("m-kuvaus").textContent = k.kuvaus;
        document.getElementById("m-tila").textContent = k.tila;
        document.getElementById("m-sijainti").textContent = k.n === null ? "-" :
            ((k.n + k.s) / 2).toFixed(5) + ", " + ((k.w + k.e) / 2).toFixed(5);
        document.getElementById("m-julkaisija").textContent = JULKAISIJA;
        document.getElementById("m-aika").textContent = k.aika || "-";
        var nappi = document.getElementById("m-kartalla");
        nappi.style.display = k.n === null ? "none" : "";
        nappi.onclick = function () { suljeModal(); naytaKartalla(k); };
        document.getElementById("m-peruuta-id").value = k.id;
        document.getElementById("m-peruuta").style.display =
            (k.tila === "Vastaanotettu" || k.tila === "Hyväksytty") ? "" : "none";
        document.getElementById("katsoModal").classList.add("auki");
    }
    function suljeModal() { document.getElementById("katsoModal").classList.remove("auki"); }
    document.getElementById("katsoModal").onclick = suljeModal;
    document.addEventListener("keydown", function (e) { if (e.key === "Escape") suljeModal(); });

    document.getElementById("haku").addEventListener("input", haku);
    document.getElementById("edellinen").onclick = function () { sivu--; piirra(); };
    document.getElementById("seuraava").onclick = function () { sivu++; piirra(); };
    piirra();
</script>
<?php endif; ?>
</body>
</html>
