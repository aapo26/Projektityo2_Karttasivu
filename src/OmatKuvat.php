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
        $pdo->prepare(
            "UPDATE Karttakuvat
             SET Kuva_tila = 'Peruutettu'
             WHERE Kuva_ID = ?
               AND Kuva_lisaaja = ?
               AND Kuva_tila IN ('Vastaanotettu','Hyväksytty')"
        )->execute([$kuva_id, $kayttaja["User_ID"]]);
    }

    header("Location: OmatKuvat.php");
    exit;
}

$stmt = $pdo->prepare(
    "SELECT Kuva_ID, Kuva_otsikko, Kuva_desc, Kuva_tila, Kuva_aika,
            Kuva_n, Kuva_s, Kuva_w, Kuva_e
     FROM Karttakuvat
     WHERE Kuva_lisaaja = ?
     ORDER BY Kuva_aika DESC, Kuva_ID DESC"
);
$stmt->execute([$kayttaja["User_ID"]]);

$julkaisija = ($kayttaja["User_nimimerkki"] ?? "") !== ""
    ? $kayttaja["User_nimimerkki"]
    : ($kayttaja["User_etunimi"] ?? "");

$kuvat = [];

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $aika = "";

    if (!empty($r["Kuva_aika"])) {
        try {
            $dt = new DateTime($r["Kuva_aika"], new DateTimeZone("UTC"));
            $dt->setTimezone(new DateTimeZone("Europe/Helsinki"));
            $aika = $dt->format("d.m.Y H:i");
        } catch (Exception $e) {
            // Jätetään aika tyhjäksi, jos päivämäärän muotoilu epäonnistuu.
        }
    }

    $onSijainti = $r["Kuva_n"] !== null
        && $r["Kuva_s"] !== null
        && $r["Kuva_w"] !== null
        && $r["Kuva_e"] !== null;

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
        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #f4f6f8;
            color: #222;
            margin: 0;
            padding: 0px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            text-align: center;
            font-weight: bold;
        }

        .alert-success {
            background: #d1e7dd;
            color: #0f5132;
        }

        .alert-danger {
            background: #f8d7da;
            color: #842029;
        }

        .alert-warning {
            background: #fff3cd;
            color: #664d03;
        }

        .alert-secondary {
            background: #e2e3e5;
            color: #41464b;
        }

        .btn {
            padding: 9px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: default;
        }

        .btn-success {
            background: #198754;
            color: white;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-primary {
            background: #1976d2;
            color: white;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .kartta-kehys {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            margin-top: 20px;
        }

        #kartta {
            width: 100%;
            height: 55vh;
            min-height: 320px;
        }

        .haku {
            margin-bottom: 16px;
        }

        .haku input {
            width: 100%;
            max-width: 420px;
            box-sizing: border-box;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        }

        .kartta-tyokalut {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }

        .kytkin {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            user-select: none;
            font-size: 14px;
        }

        .kytkin input {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }

        .kytkin-raide {
            position: relative;
            width: 46px;
            height: 26px;
            background: #efefef;
            border-radius: 13px;
            transition: background 0.2s;
            flex-shrink: 0;
        }

        .kytkin-pallo {
            position: absolute;
            top: 0;
            left: 0;
            width: 26px;
            height: 26px;
            background: #fff;
            border: 2px solid #efefef;
            border-radius: 50%;
            box-sizing: border-box;
            transition: left 0.2s, background 0.2s, border-color 0.2s;
        }

        .kytkin input:checked + .kytkin-raide .kytkin-pallo {
            left: 20px;
            background: #2bdda4;
            border-color: #2bdda4;
        }

        .kytkin input:focus-visible + .kytkin-raide {
            outline: 2px solid #1976d2;
            outline-offset: 2px;
        }

        .ruudukko {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 14px;
        }

        .ruutu {
            position: relative;
            padding: 0;
            border: none;
            border-radius: 10px;
            overflow: hidden;
            cursor: pointer;
            aspect-ratio: 4 / 3;
            background: white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .ruutu.valittu {
            outline: 3px solid #1976d2;
        }

        .ruutu img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .tila {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            padding: 3px 6px;
            font-size: 12px;
            font-weight: bold;
        }

        .tila-Hyväksytty {
            background: #d1e7dd;
            color: #0f5132;
        }

        .tila-Hylätty {
            background: #f8d7da;
            color: #842029;
        }

        .tila-Peruutettu {
            background: #e2e3e5;
            color: #41464b;
        }

        .tila-Vastaanotettu {
            background: #fff3cd;
            color: #664d03;
        }

        .tila-Ilmiannettu {
            background: #f8d7da;
            color: #842029;
        }

        .sivutus {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 14px;
            margin: 18px 0;
        }

        .modal-tausta {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.55);
            z-index: 5000;
            align-items: center;
            justify-content: center;
        }

        .modal-tausta.auki {
            display: flex;
        }

        .modal-laatikko {
            background: white;
            padding: 24px;
            border-radius: 12px;
            width: 90%;
            max-width: 440px;
            max-height: 90vh;
            overflow: auto;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .popup-img {
            width: 100%;
            max-height: 360px;
            object-fit: contain;
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .tiedot {
            list-style: none;
            margin: 0 0 14px;
            padding: 0;
            font-size: 14px;
            color: #333;
        }

        .tiedot li {
            margin-bottom: 4px;
        }

        .napit {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 16px;
            flex-wrap: wrap;
        }

        .napit form {
            margin: 0;
        }

        .karttakuva {
            cursor: pointer;
        }

        /* Kuvan päälle tuleva karttamerkki */
        .kuvamerkki {
            width: 16px;
            height: 16px;
            border: 3px solid #fff;
            border-radius: 50%;
            background: #1976d2;
            box-shadow: 0 1px 6px rgba(0, 0, 0, 0.65);
        }

        @media (max-width: 900px) {
            .ruudukko {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 520px) {
            body {
                padding: 12px;
            }

            .ruudukko {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>

<?php include "Header.php"; ?>

<div class="container">
    <div class="header">
        <h1>Omat kuvat</h1>
    </div>

    <?php if (empty($kuvat)): ?>
        <div class="alert alert-warning">
            Et ole vielä lisännyt kuvia.
            <a href="Etusivu.php">Lisää kuva kartalle</a>
        </div>
    <?php else: ?>
        <div class="haku">
            <input
                type="search"
                id="haku"
                placeholder="Hae omista kuvista (otsikko, kuvaus tai tila)..."
            >
        </div>

        <div class="kartta-tyokalut">
            <label class="kytkin">
                <input type="checkbox" id="nastat-kytkin" checked>
                <span class="kytkin-raide"><span class="kytkin-pallo"></span></span>
                <span>Näytä nastat</span>
            </label>
        </div>

        <div class="ruudukko" id="ruudukko"></div>

        <div class="sivutus">
            <button type="button" class="btn btn-primary" id="edellinen">&lt;</button>
            <span id="sivunro">1</span>
            <button type="button" class="btn btn-primary" id="seuraava">&gt;</button>
        </div>

        <div class="kartta-kehys">
            <div id="kartta"></div>
        </div>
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
            <button
                type="button"
                class="btn btn-primary"
                id="m-kartalla"
                style="display:none"
            >Näytä kartalla</button>

            <form
                method="POST"
                id="m-peruuta"
                onsubmit="return confirm('Haluatko varmasti perua tämän kuvan?');"
            >
                <input
                    type="hidden"
                    name="csrf"
                    value="<?= htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8") ?>"
                >
                <input
                    type="hidden"
                    name="peruuta_kuva_id"
                    id="m-peruuta-id"
                    value=""
                >
                <button type="submit" class="btn btn-danger">Peruuta kuva</button>
            </form>

            <button type="button" class="btn btn-secondary" onclick="suljeModal()">
                Sulje
            </button>
        </div>
    </div>
</div>

<?php if (!empty($kuvat)): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        var KUVAT = <?= json_encode(
            $kuvat,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ) ?>;

        var JULKAISIJA = <?= json_encode(
            $julkaisija,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ) ?>;

        var SIVUN_KOKO = 18;
        var ZOOM_KUVAT = 14;

        var sivu = 1;
        var suodatettu = KUVAT.slice();
        var valittuId = null;
        var laatikot = {};
        var overlayt = {};
        var merkit = {};
        var naytaNastat = true;

        try {
            naytaNastat = localStorage.getItem("naytaNastat") !== "0";
        } catch (e) {}

        var nastatKytkin = document.getElementById("nastat-kytkin");
        if (nastatKytkin) {
            nastatKytkin.checked = naytaNastat;
            nastatKytkin.addEventListener("change", function () {
                naytaNastat = this.checked;
                try {
                    localStorage.setItem("naytaNastat", naytaNastat ? "1" : "0");
                } catch (e) {}
                paivitaKuvatKartalla();
            });
        }

        var kartta = L.map("kartta", {
            center: [62, 25],
            zoom: 3,
            minZoom: 2,
            maxZoom: 19,
            maxBounds: [[-85, -180], [85, 180]],
            maxBoundsViscosity: 1.0
        });

        var peruskartta = L.tileLayer(
            "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
            {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                noWrap: true,
                maxZoom: 19
            }
        ).addTo(kartta);

        var satelliitti = L.tileLayer(
            "https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}",
            {
                attribution: "Tiles &copy; Esri",
                noWrap: true,
                maxNativeZoom: 18,
                maxZoom: 19
            }
        );

        L.control.layers({
            "Peruskartta (kadut ja rajat)": peruskartta,
            "Satelliittikuva": satelliitti
        }).addTo(kartta);

        L.control.scale({ imperial: false }).addTo(kartta);

        var merkkiKuvake = L.divIcon({
            className: "",
            html: '<div class="kuvamerkki"></div>',
            iconSize: [22, 22],
            iconAnchor: [11, 11]
        });

        // Kuvien alueet piirretään kartalle suorakulmioina.
        // Kuva-overlay ja merkki näytetään zoomitasolla 14 tai lähempänä.
        KUVAT.forEach(function (k) {
            if (k.n === null || k.s === null || k.w === null || k.e === null) {
                return;
            }

            var bounds = L.latLngBounds(
                [Number(k.s), Number(k.w)],
                [Number(k.n), Number(k.e)]
            );

            k.bounds = bounds;
            k.keskipiste = bounds.getCenter();

            laatikot[k.id] = L.rectangle(bounds, {
                color: k.id === valittuId ? "#1976d2" : "#2563eb",
                weight: 2,
                fillOpacity: 0.08
            }).addTo(kartta);

            laatikot[k.id].on("click", function () {
                avaa(k);
            });

            // Merkki sijoitetaan kuvan alueen keskipisteeseen.
            merkit[k.id] = L.marker(k.keskipiste, {
                icon: merkkiKuvake,
                zIndexOffset: 1000
            });

            merkit[k.id].on("click", function () {
                avaa(k);
            });
        });

        // Zoomaa kartta käyttäjän lähettämien kuvien alueelle, jos sijainteja on.
        var kaikkiRajaukset = Object.keys(laatikot).map(function (id) {
            return laatikot[id].getBounds();
        });

        if (kaikkiRajaukset.length > 0) {
            var kaikkiBounds = kaikkiRajaukset[0];

            kaikkiRajaukset.forEach(function (bounds) {
                kaikkiBounds.extend(bounds);
            });

            kartta.fitBounds(kaikkiBounds.pad(0.3), { maxZoom: 15 });
        }

        function paivitaKuvatKartalla() {
            var zoom = kartta.getZoom();
            var nakyma = kartta.getBounds();

            KUVAT.forEach(function (k) {
                if (!k.bounds) {
                    return;
                }

                var nakyvissa = nakyma.intersects(k.bounds);
                var naytaOverlay = zoom >= ZOOM_KUVAT && nakyvissa;

                if (naytaOverlay) {
                    if (!overlayt[k.id]) {
                        overlayt[k.id] = L.imageOverlay(
                            "kuva.php?id=" + encodeURIComponent(k.id),
                            k.bounds,
                            {
                                interactive: true,
                                className: "karttakuva",
                                pane: "overlayPane"
                            }
                        );

                        overlayt[k.id].on("click", function () {
                            avaa(k);
                        });
                    }

                    if (!kartta.hasLayer(overlayt[k.id])) {
                        overlayt[k.id].addTo(kartta);
                    }

                    // Piilotetaan rajaus, kun varsinainen kuva näkyy.
                    if (laatikot[k.id] && kartta.hasLayer(laatikot[k.id])) {
                        kartta.removeLayer(laatikot[k.id]);
                    }
                } else {
                    if (overlayt[k.id] && kartta.hasLayer(overlayt[k.id])) {
                        kartta.removeLayer(overlayt[k.id]);
                    }

                    // Näytetään rajaus suorakulmiona kauempaa katsottaessa.
                    if (laatikot[k.id] && nakyvissa && !kartta.hasLayer(laatikot[k.id])) {
                        laatikot[k.id].addTo(kartta);
                    } else if (
                        laatikot[k.id]
                        && !nakyvissa
                        && kartta.hasLayer(laatikot[k.id])
                    ) {
                        kartta.removeLayer(laatikot[k.id]);
                    }
                }

                // Nastat näkyvät kauempaa, mutta poistuvat zoomattaessa tasolle 14 tai lähemmäs.
                var nasta = naytaNastat && zoom < ZOOM_KUVAT && nakyvissa;
                if (nasta) {
                    if (merkit[k.id] && !kartta.hasLayer(merkit[k.id])) {
                        merkit[k.id].addTo(kartta);
                    }
                } else if (merkit[k.id] && kartta.hasLayer(merkit[k.id])) {
                    kartta.removeLayer(merkit[k.id]);
                }
            });
        }

        kartta.on("zoomend moveend", paivitaKuvatKartalla);

        function normalisoi(teksti) {
            return String(teksti || "").toLocaleLowerCase("fi");
        }

        function haku() {
            var hakusanat = normalisoi(document.getElementById("haku").value)
                .split(/\s+/)
                .filter(Boolean);

            suodatettu = KUVAT.filter(function (k) {
                var teksti = normalisoi(
                    k.otsikko + " " + k.kuvaus + " " + k.tila
                );

                return hakusanat.every(function (sana) {
                    return teksti.indexOf(sana) !== -1;
                });
            });

            sivu = 1;
            piirra();
        }

        function piirra() {
            var sivuja = Math.max(1, Math.ceil(suodatettu.length / SIVUN_KOKO));

            if (sivu > sivuja) {
                sivu = sivuja;
            }

            var ruudukko = document.getElementById("ruudukko");
            ruudukko.innerHTML = "";

            suodatettu
                .slice((sivu - 1) * SIVUN_KOKO, sivu * SIVUN_KOKO)
                .forEach(function (k) {
                    var painike = document.createElement("button");
                    painike.type = "button";
                    painike.className = "ruutu" + (k.id === valittuId ? " valittu" : "");
                    painike.title = k.otsikko;

                    var img = document.createElement("img");
                    img.src = "kuva.php?id=" + encodeURIComponent(k.id);
                    img.alt = k.otsikko;
                    img.loading = "lazy";

                    var tila = document.createElement("span");
                    tila.className = "tila tila-" + k.tila;
                    tila.textContent = k.tila;

                    painike.appendChild(img);
                    painike.appendChild(tila);
                    painike.addEventListener("click", function () {
                        avaa(k);
                    });

                    ruudukko.appendChild(painike);
                });

            document.getElementById("sivunro").textContent = sivu + " / " + sivuja;
            document.getElementById("edellinen").disabled = sivu <= 1;
            document.getElementById("seuraava").disabled = sivu >= sivuja;
        }

        function naytaKartalla(k) {
            if (!k.bounds) {
                return;
            }

            valittuId = k.id;

            Object.keys(laatikot).forEach(function (id) {
                laatikot[id].setStyle({
                    color: Number(id) === k.id ? "#1976d2" : "#2563eb",
                    weight: Number(id) === k.id ? 3 : 2
                });
            });

            kartta.fitBounds(k.bounds, { maxZoom: 18 });

            setTimeout(paivitaKuvatKartalla, 250);

            piirra();

            document.getElementById("kartta").scrollIntoView({
                behavior: "smooth",
                block: "center"
            });
        }

        function avaa(k) {
            document.getElementById("m-kuva").src =
                "kuva.php?id=" + encodeURIComponent(k.id);

            document.getElementById("m-otsikko").textContent = k.otsikko;
            document.getElementById("m-kuvaus").textContent = k.kuvaus;
            document.getElementById("m-tila").textContent = k.tila;

            document.getElementById("m-sijainti").textContent =
                k.n === null
                    ? "-"
                    : ((k.n + k.s) / 2).toFixed(5) + ", " +
                      ((k.w + k.e) / 2).toFixed(5);

            document.getElementById("m-julkaisija").textContent = JULKAISIJA;
            document.getElementById("m-aika").textContent = k.aika || "-";

            var karttaNappi = document.getElementById("m-kartalla");
            karttaNappi.style.display = k.bounds ? "" : "none";
            karttaNappi.onclick = function () {
                suljeModal();
                naytaKartalla(k);
            };

            document.getElementById("m-peruuta-id").value = k.id;
            document.getElementById("m-peruuta").style.display =
                (k.tila === "Vastaanotettu" || k.tila === "Hyväksytty")
                    ? ""
                    : "none";

            document.getElementById("katsoModal").classList.add("auki");
        }

        function suljeModal() {
            document.getElementById("katsoModal").classList.remove("auki");
        }

        document.getElementById("katsoModal").addEventListener("click", suljeModal);

        document.addEventListener("keydown", function (e) {
            if (e.key === "Escape") {
                suljeModal();
            }
        });

        document.getElementById("haku").addEventListener("input", haku);

        document.getElementById("edellinen").addEventListener("click", function () {
            if (sivu > 1) {
                sivu--;
                piirra();
            }
        });

        document.getElementById("seuraava").addEventListener("click", function () {
            var sivuja = Math.max(1, Math.ceil(suodatettu.length / SIVUN_KOKO));

            if (sivu < sivuja) {
                sivu++;
                piirra();
            }
        });

        piirra();
        paivitaKuvatKartalla();

        setTimeout(function () {
            kartta.invalidateSize();
            paivitaKuvatKartalla();
        }, 100);
    </script>
<?php endif; ?>

</body>
</html>
