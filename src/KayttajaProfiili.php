<?php
require_once "Yhteys.php";
require_once "Oikeudet.php";

$profiiliId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$profiiliId) {
    header("Location: Etusivu.php");
    exit;
}

// Haetaan käyttäjän perustiedot (ei sähköpostia tai salasanatietoja)
$userStmt = $pdo->prepare(
    "SELECT User_ID, User_etunimi, User_nimimerkki, User_luotu
     FROM User
     WHERE User_ID = ? AND User_tiering != 3"
);
$userStmt->execute([$profiiliId]);
$kohdeKayttaja = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$kohdeKayttaja) {
    http_response_code(404);
    die("Käyttäjää ei löytynyt.");
}

$julkaisija = ($kohdeKayttaja["User_nimimerkki"] ?? "") !== ""
    ? $kohdeKayttaja["User_nimimerkki"]
    : ($kohdeKayttaja["User_etunimi"] ?? "Tuntematon");

// Haetaan vain kyseisen käyttäjän hyväksytyt kuvat
$stmt = $pdo->prepare(
    "SELECT Kuva_ID, Kuva_otsikko, Kuva_desc, Kuva_aika,
            Kuva_n, Kuva_s, Kuva_w, Kuva_e
     FROM Karttakuvat
     WHERE Kuva_lisaaja = ? AND Kuva_tila = 'Hyväksytty'
     ORDER BY Kuva_aika DESC, Kuva_ID DESC"
);
$stmt->execute([$profiiliId]);

$kuvat = [];

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $aika = "";

    if (!empty($r["Kuva_aika"])) {
        try {
            $dt = new DateTime($r["Kuva_aika"], new DateTimeZone("UTC"));
            $dt->setTimezone(new DateTimeZone("Europe/Helsinki"));
            $aika = $dt->format("d.m.Y H:i");
        } catch (Exception $e) {
            // Jätetään tyhjäksi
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
    <title><?= htmlspecialchars($julkaisija) ?> – Profiili</title>

    <link rel="stylesheet" href="sivut.css">

    <style>
        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #f4f6f8;
            color: #222;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px 16px;
        }

        .profiili-otsikko {
            text-align: center;
            background: white;
            padding: 28px 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            margin-bottom: 24px;
        }

        .profiili-ikoni {
            font-size: 4rem;
            line-height: 1;
            margin-bottom: 10px;
            color: #1976d2;
        }

        .profiili-otsikko h1 {
            margin: 0 0 6px;
        }

        .profiili-meta {
            color: #666;
            font-size: 14px;
            margin: 0;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            text-align: center;
            font-weight: bold;
        }

        .alert-warning {
            background: #fff3cd;
            color: #664d03;
        }

        .btn {
            padding: 9px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
        }
        .btn:disabled {
            opacity: 0.5;
            cursor: default;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-primary {
            background: #1976d2;
            color: white;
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
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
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
            transition: transform 0.15s;
        }

        .ruutu:hover {
            transform: translateY(-2px);
        }

        .ruutu img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .ruutu-otsikko {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            padding: 5px 8px;
            font-size: 12px;
            font-weight: bold;
            color: white;
            background: linear-gradient(transparent, rgba(0, 0, 0, 0.75));
            text-align: left;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sivutus {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 14px;
            margin: 22px 0;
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

        @media (max-width: 900px) {
            .ruudukko {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        @media (max-width: 520px) {
            .ruudukko {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>

<?php include "Header.php"; ?>

<div class="container">
    <div class="profiili-otsikko">
        <div class="profiili-ikoni">
            <i class="bi bi-person-circle"></i>
        </div>
        <h1><?= htmlspecialchars($julkaisija) ?></h1>
        <p class="profiili-meta">
            Julkaistuja kuvia: <?= count($kuvat) ?>
        </p>
    </div>

    <?php if (empty($kuvat)): ?>
        <div class="alert alert-warning">
            Tällä käyttäjällä ei ole vielä julkaistuja kuvia.
        </div>
    <?php else: ?>
        <div class="haku">
            <input
                type="search"
                id="haku"
                placeholder="Hae käyttäjän kuvista (otsikko tai kuvaus)..."
            >
        </div>

        <div class="ruudukko" id="ruudukko"></div>

        <div class="sivutus">
            <button type="button" class="btn btn-primary" id="edellinen">&lt;</button>
            <span id="sivunro">1</span>
            <button type="button" class="btn btn-primary" id="seuraava">&gt;</button>
        </div>
    <?php endif; ?>
</div>

<div class="modal-tausta" id="katsoModal">
    <div class="modal-laatikko" onclick="event.stopPropagation()">
        <img id="m-kuva" class="popup-img" src="" alt="Kuva">

        <h3 id="m-otsikko" style="margin: 0 0 8px;"></h3>
        <p id="m-kuvaus" style="margin: 0 0 12px; color: #444;"></p>

        <ul class="tiedot">
            <li><b>Sijainti:</b> <span id="m-sijainti"></span></li>
            <li><b>Julkaisija:</b> <span id="m-julkaisija"></span></li>
            <li><b>Julkaistu:</b> <span id="m-aika"></span></li>
        </ul>

        <div class="napit">
            <a
                href="#"
                class="btn btn-primary"
                id="m-kartalla"
                style="display:none"
            >Näytä kartalla</a>

            <button type="button" class="btn btn-secondary" onclick="suljeModal()">
                Sulje
            </button>
        </div>
    </div>
</div>

<?php if (!empty($kuvat)): ?>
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
        var sivu = 1;
        var suodatettu = KUVAT.slice();

        function normalisoi(teksti) {
            return String(teksti || "").toLocaleLowerCase("fi");
        }

        function haku() {
            var hakusanat = normalisoi(document.getElementById("haku").value)
                .split(/\s+/)
                .filter(Boolean);

            suodatettu = KUVAT.filter(function (k) {
                var teksti = normalisoi(k.otsikko + " " + k.kuvaus);
                return hakusanat.every(function (sana) {
                    return teksti.indexOf(sana) !== -1;
                });
            });

            sivu = 1;
            piirra();
        }

        function piirra() {
            var sivuja = Math.max(1, Math.ceil(suodatettu.length / SIVUN_KOKO));
            if (sivu > sivuja) sivu = sivuja;

            var ruudukko = document.getElementById("ruudukko");
            ruudukko.innerHTML = "";

            suodatettu
                .slice((sivu - 1) * SIVUN_KOKO, sivu * SIVUN_KOKO)
                .forEach(function (k) {
                    var painike = document.createElement("button");
                    painike.type = "button";
                    painike.className = "ruutu";
                    painike.title = k.otsikko;

                    var img = document.createElement("img");
                    img.src = "kuva.php?id=" + encodeURIComponent(k.id);
                    img.alt = k.otsikko;
                    img.loading = "lazy";

                    var otsikko = document.createElement("span");
                    otsikko.className = "ruutu-otsikko";
                    otsikko.textContent = k.otsikko;

                    painike.appendChild(img);
                    painike.appendChild(otsikko);
                    painike.addEventListener("click", function () {
                        avaa(k);
                    });

                    ruudukko.appendChild(painike);
                });

            document.getElementById("sivunro").textContent = sivu + " / " + sivuja;
            document.getElementById("edellinen").disabled = sivu <= 1;
            document.getElementById("seuraava").disabled = sivu >= sivuja;
        }

        function avaa(k) {
            document.getElementById("m-kuva").src =
                "kuva.php?id=" + encodeURIComponent(k.id);

            document.getElementById("m-otsikko").textContent = k.otsikko;
            document.getElementById("m-kuvaus").textContent = k.kuvaus;

            var onSijainti = k.n !== null && k.s !== null && k.w !== null && k.e !== null;

            document.getElementById("m-sijainti").textContent = onSijainti
                ? ((k.n + k.s) / 2).toFixed(5) + ", " + ((k.w + k.e) / 2).toFixed(5)
                : "-";

            document.getElementById("m-julkaisija").textContent = JULKAISIJA;
            document.getElementById("m-aika").textContent = k.aika || "-";

            var karttaLinkki = document.getElementById("m-kartalla");
            if (onSijainti) {
                karttaLinkki.href = "Etusivu.php?kuva=" + encodeURIComponent(k.id);
                karttaLinkki.style.display = "";
            } else {
                karttaLinkki.style.display = "none";
            }

            document.getElementById("katsoModal").classList.add("auki");
        }

        function suljeModal() {
            document.getElementById("katsoModal").classList.remove("auki");
        }

        document.getElementById("katsoModal").addEventListener("click", suljeModal);

        document.addEventListener("keydown", function (e) {
            if (e.key === "Escape") suljeModal();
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
    </script>
<?php endif; ?>

<?php include "footer.php"; ?>
</body>
</html>
