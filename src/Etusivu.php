<?php
session_start();
require_once "Yhteys.php";
require_once "Oikeudet.php";

$kayttaja = nykyinen_kayttaja(); // null, jos ei kirjautunut

$virhe = "";

// Kuvan alueen enimmäiskoko metreinä (sekä leveys että korkeus)
const MAX_LEVEYS_M = 425;
const MAX_KORKEUS_M = 270;
// Kartan zoomaustasot: kuvat näkyvät tästä lähemmäs, ja piirtää voi vasta tästä lähemmäs
const ZOOM_KUVAT = 14;
const PIIRTO_MIN_ZOOM = 13;

function muotoileMetrit($m) {
    return $m >= 1000 ? ($m / 1000) . " km" : $m . " m";
}

// 1. UUDEN KUVAN LÄHETYS (vain kirjautuneille)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["lisaa_kuva"])) {
    if (!$kayttaja) {
        header("Location: kirjautuminen.php");
        exit;
    }
    $otsikko = trim($_POST["otsikko"] ?? "");
    $kuvaus = trim($_POST["kuvaus"] ?? "");
    $n = filter_input(INPUT_POST, "n", FILTER_VALIDATE_FLOAT);
    $s = filter_input(INPUT_POST, "s", FILTER_VALIDATE_FLOAT);
    $w = filter_input(INPUT_POST, "w", FILTER_VALIDATE_FLOAT);
    $e = filter_input(INPUT_POST, "e", FILTER_VALIDATE_FLOAT);

    $rajatOk = !in_array(null, [$n, $s, $w, $e], true) && !in_array(false, [$n, $s, $w, $e], true)
        && $n <= 85.1 && $s >= -85.1 && $w >= -180 && $e <= 180
        && $n - $s > 0.000001 && $e - $w > 0.000001;

    $liianIso = false;
    if ($rajatOk) {
        $leveysM = ($e - $w) * 111320 * cos(deg2rad(($n + $s) / 2));
        $korkeusM = ($n - $s) * 110574;
        $liianIso = $leveysM > MAX_LEVEYS_M * 1.1 || $korkeusM > MAX_KORKEUS_M * 1.1;
    }

    if (!$rajatOk || $otsikko === "") {
        $virhe = "Piirrä alue kartalle ja anna kuvalle otsikko.";
    } elseif ($liianIso) {
        $virhe = "Alue on liian suuri (enintään " . muotoileMetrit(MAX_LEVEYS_M) . " leveä × " . muotoileMetrit(MAX_KORKEUS_M) . " korkea).";
    } elseif (!isset($_FILES["kuva"]) || $_FILES["kuva"]["error"] !== UPLOAD_ERR_OK) {
        $virhe = "Kuvan lataus epäonnistui. Valitse kuvatiedosto.";
    } else {
        $tarkistus = getimagesize($_FILES["kuva"]["tmp_name"]);
        $sallitut = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];

        if ($tarkistus === false || !isset($sallitut[$tarkistus["mime"]])) {
            $virhe = "Sallitut kuvamuodot ovat vain JPG, PNG ja WEBP.";
        } elseif ($_FILES["kuva"]["size"] > 5 * 1024 * 1024) {
            $virhe = "Kuva on yli 5 MB.";
        } else {
            // Kuva tallennetaan uploads-kansioon, tietokantaan vain polku
            $kansio = __DIR__ . "/uploads";
            if (!is_dir($kansio)) {
                mkdir($kansio, 0755, true);
            }
            $polku = "uploads/kuva_" . bin2hex(random_bytes(12)) . "." . $sallitut[$tarkistus["mime"]];

            if (!move_uploaded_file($_FILES["kuva"]["tmp_name"], __DIR__ . "/" . $polku)) {
                $virhe = "Tiedoston tallentaminen epäonnistui.";
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO Karttakuvat (Kuva_lisaaja, Kuva_polku, Kuva_otsikko, Kuva_desc, Kuva_n, Kuva_s, Kuva_w, Kuva_e, Kuva_tila)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Vastaanotettu')"
                );
                $stmt->execute([$kayttaja["User_ID"], $polku, $otsikko, $kuvaus, $n, $s, $w, $e]);
                header("Location: Etusivu.php?lisatty=1");
                exit;
            }
        }
    }
}

// 2. OMAN KUVAN PERUMINEN
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["peruuta_kuva_id"])) {
    $kuva_id = filter_input(INPUT_POST, "peruuta_kuva_id", FILTER_VALIDATE_INT);
    if ($kayttaja && $kuva_id) {
        $stmt = $pdo->prepare("UPDATE Karttakuvat SET Kuva_tila = 'Peruutettu' WHERE Kuva_ID = ? AND Kuva_lisaaja = ?");
        $stmt->execute([$kuva_id, $kayttaja["User_ID"]]);
        header("Location: Etusivu.php");
        exit;
    }
}

// 3. HAE OMAT KUVAT
$omatKuvat = [];
if ($kayttaja) {
    $omatStmt = $pdo->prepare("SELECT Kuva_ID, Kuva_otsikko, Kuva_desc, Kuva_tila, Kuva_n FROM Karttakuvat WHERE Kuva_lisaaja = ? ORDER BY Kuva_aika DESC");
    $omatStmt->execute([$kayttaja["User_ID"]]);
    $omatKuvat = $omatStmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Etusivu</title>

        <link rel="stylesheet" href="sivut.css">
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

        <style>
            body { font-family: system-ui, -apple-system, sans-serif; background: #f4f6f8; color: #222; margin: 0; padding: 0px; }
            .container { max-width: 1200px; margin: 0 auto; }
            .header { text-align: center; margin-bottom: 20px; }
            .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; text-align: center; font-weight: bold; }
            .alert-success { background: #d1e7dd; color: #0f5132; }
            .alert-danger { background: #f8d7da; color: #842029; }
            .alert-warning { background: #fff3cd; color: #664d03; }
            .alert-secondary { background: #e2e3e5; color: #41464b; }

            .tyokalut { display: flex; align-items: center; gap: 12px; margin-bottom: 10px; flex-wrap: wrap; }
            #piirto-tila { font-size: 14px; color: #555; }

            /* Kytkin: kuvien nastat päälle/pois */
            .kytkin { display: inline-flex; align-items: center; gap: 10px; cursor: pointer; user-select: none; font-size: 14px; }
            .kytkin input { position: absolute; opacity: 0; width: 0; height: 0; }
            .kytkin-raide { position: relative; width: 46px; height: 26px; background: #efefef; border-radius: 13px; transition: background 0.2s; flex-shrink: 0; }
            .kytkin-pallo { position: absolute; top: 0; left: 0; width: 26px; height: 26px; background: #fff; border: 2px solid #efefef; border-radius: 50%; box-sizing: border-box; transition: left 0.2s, background 0.2s, border-color 0.2s; }
            .kytkin input:checked + .kytkin-raide .kytkin-pallo { left: 20px; background: #2bdda4; border-color: #2bdda4; }
            .kytkin input:focus-visible + .kytkin-raide { outline: 2px solid #1976d2; outline-offset: 2px; }

            /* KARTTA */
            .kartta-kehys { position: relative; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.08); padding-bottom: 20px; margin-bottom: 20px;}
            #map { width: 100%; height: 75vh; min-height: 420px; }
            #map.piirtotila { cursor: crosshair; }
            #map.piirtotila .leaflet-interactive { pointer-events: none !important; }
            .kartta-kehys.kartan-laajennus {
                position: fixed;
                inset: 0;
                width: 100vw;
                height: 100vh;
                z-index: 4999;
                margin: 0;
                border-radius: 0;
                padding: 0;
                background: #f4f6f8;
            }
            .kartta-kehys.kartan-laajennus #map {
                width: 100vw;
                height: 100vh;
                min-height: 100vh;
            }
            .fullscreen-piirto { display: none; }
            .kartta-kehys.kartan-laajennus .fullscreen-piirto {
                display: block;
                position: absolute;
                bottom: 90px;
                left: 50%;
                transform: translateX(-50%);
                z-index: 1001;
                text-align: center;
            }
            .fullscreen-nastat { display: none; }
            .kartta-kehys.kartan-laajennus .fullscreen-nastat {
                display: inline-flex;
                position: absolute;
                top: 62px;
                right: 12px;
                z-index: 1001;
                padding: 7px 10px;
                border-radius: 6px;
                background: rgba(255,255,255,.95);
                box-shadow: 0 2px 6px rgba(0,0,0,.2);
            }
            #fullscreen-piirto-ohje { display: block; max-width: 360px; margin-top: 8px; padding: 6px 10px; border-radius: 5px; background: rgba(255,255,255,.94); box-shadow: 0 2px 5px rgba(0,0,0,.25); font-size: 13px; color: #555; }
            .fullscreen-nappi { width: 34px; height: 34px; padding: 0; font-size: 18px; line-height: 34px; text-align: center; border: 0; background: white; color: #222; cursor: pointer; }

            .hakukentta { position: absolute; top: 12px; left: 50%; transform: translateX(-50%); z-index: 1000; display: flex; gap: 5px; width: min(90%, 450px); }
            .hakukentta input { flex: 1; min-width: 0; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 15px; box-shadow: 0 2px 6px rgba(0,0,0,0.2); }
            .hakukentta button { padding: 10px 16px; border: none; border-radius: 6px; background: #1976d2; color: white; font-size: 15px; cursor: pointer; }
            #hakutulos { position: absolute; top: 60px; left: 50%; transform: translateX(-50%); z-index: 1000; background: white; padding: 8px 12px; border-radius: 5px; box-shadow: 0 2px 6px rgba(0,0,0,0.2); font-size: 14px; display: none; max-width: 85%; overflow-wrap: anywhere; }
            .koordinaatit { position: absolute; bottom: 20px; left: 10px; z-index: 1000; padding: 6px 10px; border-radius: 5px; background: rgba(255,255,255,0.9); box-shadow: 0 2px 5px rgba(0,0,0,0.3); font-size: 13px; pointer-events: none; }

            .karttakuva { cursor: pointer; }
            .popup-nappi { margin-top: 6px; padding: 5px 10px; cursor: pointer; }

            /* PONNAHDUSSIVUT (MODAL) */
            .modal-tausta { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.55); z-index: 5000; align-items: center; justify-content: center; }
            .modal-tausta.auki { display: flex; }
            .modal-laatikko { background: white; padding: 24px; border-radius: 12px; width: 90%; max-width: 440px; max-height: 90vh; overflow: auto; box-shadow: 0 10px 30px rgba(0,0,0,0.3); }
            .form-ryhma { margin-bottom: 14px; }
            .form-ryhma label { display: block; font-weight: bold; margin-bottom: 5px; }
            .form-ryhma input, .form-ryhma textarea { width: 100%; padding: 9px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; }
            .napit { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }
            .btn { padding: 9px 16px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
            .btn-success { background: #198754; color: white; }
            .btn-secondary { background: #6c757d; color: white; }
            .btn-primary { background: #1976d2; color: white; }
            .btn-danger { background: #dc3545; color: white; width: 100%; }
            .btn-link { background: #0d6efd; color: white; width: 100%; margin-bottom: 8px; }

            /* OMAT KUVAT -LISTA */
            .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px; margin-top: 16px; }
            .kortti { background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); display: flex; flex-direction: column; }
            .kortti img { width: 100%; height: 160px; object-fit: cover; }
            .kortti-sisalto { padding: 15px; flex-grow: 1; }
            .kortti-ala { padding: 0 15px 15px; }
            .tiedot { list-style: none; margin: 0 0 14px; padding: 0; font-size: 14px; color: #333; }
            .tiedot li { margin-bottom: 4px; }
            .tiedot a { color: #1976d2; text-decoration: none; font-weight: bold; }
            .tiedot a:hover { text-decoration: underline; }

            /* Kuvahaku kartan alareunassa */
            .kuvahaku { position: absolute; bottom: 14px; left: 50%; transform: translateX(-50%); z-index: 1000; width: min(90%, 420px); }
            .kuvahaku input { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 15px; box-shadow: 0 2px 6px rgba(0,0,0,0.2); }
            .kuvahaku-tulokset { list-style: none; margin: 0 0 6px; padding: 0; background: white; border-radius: 6px; box-shadow: 0 2px 6px rgba(0,0,0,0.25); max-height: 260px; overflow-y: auto; position: absolute; bottom: 100%; left: 0; right: 0; display: none; }
            .kuvahaku-tulokset li { padding: 8px 12px; cursor: pointer; font-size: 14px; border-bottom: 1px solid #eee; }
            .kuvahaku-tulokset li:last-child { border-bottom: none; }
            .kuvahaku-tulokset li:hover, .kuvahaku-tulokset li.valittu { background: #e8f1fc; }
            .kuvahaku-tulokset li small { display: block; color: #666; }
            .kuvahaku-tulokset li.ei-tuloksia { cursor: default; color: #666; }
            .kuvahaku-tulokset li.ei-tuloksia:hover { background: white; }
            @media (max-width: 900px) { .kuvahaku { bottom: 60px; } }
            .popup-img { width: 100%; max-height: 360px; object-fit: contain; border-radius: 8px; margin-bottom: 10px; }
            #katso-sijainti { cursor: pointer; color: #1976d2; font-weight: bold; }
            #katso-sijainti:hover { text-decoration: underline; }
        </style>
    </head>
    <body>

        <?php include "Header.php"; ?>

        <div class="container">
            <div class="header">
                <h1>PicPlace</h1>
                <p>
                    Zoomaa kartalla lähelle, paina "Lisää kuva kartalle" ja vedä suorakulmio paikkaan, jonne haluat kuvan. 
                    <br>Alue saa olla enintään <?= muotoileMetrit(MAX_LEVEYS_M) ?> × <?= muotoileMetrit(MAX_KORKEUS_M) ?> (leveys × korkeus), joten kauempaa katsottuna piirtoalue on pienempi. 
                    <br>Kuvat näkyvät kartalla, kun zoomataan tasolle <?= ZOOM_KUVAT ?> tai lähemmäs.
                </p>
            </div>

            <?php if (isset($_GET["lisatty"])): ?>
                <div class="alert alert-success">Kuva lähetetty! Se ilmestyy kartalle, kun ylläpitäjä on hyväksynyt sen.</div>
            <?php endif; ?>
            <?php if (($_GET["ilmoitus"] ?? "") === "onnistui"): ?>
                <div class="alert alert-success">Kuva ilmoitettiin ylläpidon tarkistettavaksi.</div>
            <?php elseif (($_GET["ilmoitus"] ?? "") === "epaonnistui"): ?>
                <div class="alert alert-warning">Kuvaa ei voitu ilmoittaa. Se on ehkä jo ilmoitettu tai poistettu kartalta.</div>
            <?php endif; ?>
            <?php if (!empty($virhe)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($virhe) ?></div>
            <?php endif; ?>
            
            <div class="tyokalut">
                <?php if ($kayttaja): ?>
                    <button type="button" class="btn btn-primary" id="piirto-nappi">Lisää kuva kartalle</button>
                <?php else: ?>
                    <span>Kuvien lisääminen vaatii kirjautumisen:</span>
                    <a class="btn btn-primary" href="kirjautuminen.php" style="text-decoration:none">Kirjaudu sisään</a>
                    <a class="btn btn-secondary" href="rekisterointi.php" style="text-decoration:none">Rekisteröidy</a>
                <?php endif; ?>
                <label class="kytkin">
                    <input type="checkbox" id="nastat-kytkin" checked>
                    <span class="kytkin-raide"><span class="kytkin-pallo"></span></span>
                    <span>Näytä nastat</span>
                </label>
                <span id="piirto-tila"></span>
            </div>
                
            <div class="kartta-kehys" id="kartta-kehys">
                <div id="map"></div>
                
                <div class="hakukentta">
                    <input type="text" id="kaupunkiHaku" placeholder="Hae kaupunkia tai koordinaatteja...">
                    <button type="button" onclick="haeKaupunki()">Hae</button>
                </div>
                <div id="hakutulos"></div>
                <div class="koordinaatit" id="koordinaatit">Liikuta hiirtä kartalla nähdäksesi koordinaatit</div>
                
                <!-- Kuvahaku (erillinen kaupunki- ja koordinaattihausta) -->
                <div class="kuvahaku">
                    <ul class="kuvahaku-tulokset" id="kuvahaku-tulokset"></ul>
                    <input type="search" id="kuvahaku" placeholder="Hae kuvia (otsikko, kuvaus tai julkaisija)..." autocomplete="off">
                </div>
                <label class="kytkin fullscreen-nastat">
                    <input type="checkbox" id="nastat-kytkin-fullscreen" checked>
                    <span class="kytkin-raide"><span class="kytkin-pallo"></span></span>
                    <span>Näytä nastat</span>
                </label>
                <div class="fullscreen-piirto">
                    <?php if ($kayttaja): ?>
                        <button type="button" class="btn btn-primary" id="fullscreen-piirto-nappi">Lisää kuva kartalle</button>
                    <?php else: ?>
                        <a class="btn btn-primary" href="kirjautuminen.php" style="text-decoration:none">Kirjaudu sisään</a>
                    <?php endif; ?>
                    <span id="fullscreen-piirto-ohje"></span>
                </div>
            </div>
                
            <!-- OMAT LÄHETETYT KUVAT -->
            <?php if (!empty($omatKuvat)): ?>
                <h3 style="margin-top: 35px;">Lähettämäsi kuvat</h3>
                <div class="grid">
                    <?php foreach ($omatKuvat as $kuva): ?>
                        <?php $tila = $kuva["Kuva_tila"]; $id = (int)$kuva["Kuva_ID"]; ?>
                        <div class="kortti">
                            <img src="kuva.php?id=<?= $id ?>" alt="Kuva">
                            <div class="kortti-sisalto">
                                <h4 style="margin: 0 0 8px;"><?= htmlspecialchars($kuva["Kuva_otsikko"]) ?></h4>
                                <p style="margin: 0; font-size: 14px; color: #555;"><?= htmlspecialchars($kuva["Kuva_desc"] ?? "") ?></p>
                            </div>
                            <div class="kortti-ala">
                                <?php if ($tila === "Hyväksytty"): ?>
                                    <div class="alert hyvaksytty">✓ Hyväksytty</div>
                                <?php elseif ($tila === "Hylätty"): ?>
                                    <div class="alert hylatty">✕ Hylätty</div>
                                <?php elseif ($tila === "Peruutettu"): ?>
                                    <div class="alert peruutettu">⊘ Peruutettu</div>
                                <?php elseif ($tila === "Ilmiannettu"): ?>
                                    <div class="alert alert-warning">⚑ Ilmiannettu ylläpidon tarkistettavaksi</div>
                                <?php else: ?>
                                    <div class="alert vastaanotettu">● Vastaanotettu</div>
                                <?php endif; ?>
                                
                                <?php if ($tila === "Hyväksytty" && $kuva["Kuva_n"] !== null): ?>
                                    <button type="button" class="btn btn-link" onclick="naytaKartalla(<?= $id ?>)">Näytä kartalla</button>
                                <?php endif; ?>
                                
                                <?php if ($tila === "Vastaanotettu" || $tila === "Hyväksytty"): ?>
                                    <form method="POST" onsubmit="return confirm('Haluatko varmasti perua tämän kuvan?');">
                                        <input type="hidden" name="peruuta_kuva_id" value="<?= $id ?>">
                                        <button type="submit" class="btn btn-danger">Peruuta kuva</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
                                
        <!-- LISÄÄ KUVA -PONNAHDUSSIVU -->
        <div class="modal-tausta" id="lisaaModal" onclick="suljeModalit()">
            <div class="modal-laatikko" onclick="event.stopPropagation()">
                <h3 style="margin-top: 0;">Lisää kuva valittuun alueeseen</h3>
                <p id="koordinaatti-info" style="font-size: 13px; color: #666;"></p>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="n" id="input_n">
                    <input type="hidden" name="s" id="input_s">
                    <input type="hidden" name="w" id="input_w">
                    <input type="hidden" name="e" id="input_e">
                                
                    <div class="form-ryhma">
                        <label>Kuvan otsikko *</label>
                        <input type="text" name="otsikko" required maxlength="100">
                    </div>
                                
                    <div class="form-ryhma">
                        <label>Valitse kuva (JPG, PNG, WEBP, max 5 MB) *</label>
                        <input type="file" name="kuva" accept="image/jpeg, image/png, image/webp" required>
                    </div>
                                
                    <div class="form-ryhma">
                        <label>Kuvaus (valinnainen)</label>
                        <textarea name="kuvaus" rows="3" maxlength="1000"></textarea>
                    </div>
                                
                    <div class="napit">
                        <button type="button" class="btn btn-secondary" onclick="suljeModalit()">Peruuta</button>
                        <button type="submit" name="lisaa_kuva" class="btn btn-success">Lähetä kuva</button>
                    </div>
                </form>
            </div>
        </div>
                                
        <!-- KATSO KUVA -PONNAHDUSSIVU -->
        <div class="modal-tausta" id="katsoModal" onclick="suljeModalit()">
            <div class="modal-laatikko" onclick="event.stopPropagation()">
                <img id="katso-kuva" class="popup-img" src="" alt="Kuva">
                <h3 id="katso-otsikko" style="margin: 0 0 8px;"></h3>
                <p id="katso-kuvaus" style="margin: 0 0 12px; color: #444;"></p>
                <ul class="tiedot">
                    <li><b>Sijainti:</b> <span id="katso-sijainti" role="button" tabindex="0" title="Klikkaa kopioidaksesi koordinaatit"></span></li>
                    <li><b>Julkaisija:</b> <span id="katso-julkaisija"></span></li>
                    <li><b>Julkaistu:</b> <span id="katso-aika"></span></li>
                </ul>
                <div class="napit">
                    <button type="button" class="btn btn-secondary" onclick="suljeModalit()">Sulje</button>
                </div>
                <?php if ($kayttaja): ?>
                    <form id="ilmiannaKuvaForm" action="reporting.php" method="GET" style="display:none; margin-top: 12px;">
                        <input type="hidden" name="kuva_id" id="ilmianna-kuva-id">
                        <button type="submit" class="btn btn-danger">Ilmianna kuva</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-danger" href="kirjautuminen.php" style="display:block; margin-top:12px; text-align:center; text-decoration:none;">Kirjaudu sisään ilmoittaaksesi kuvan</a>
                <?php endif; ?>
            </div>
        </div>
                                
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            // Kuvat ladataan ja näytetään vasta, kun kartta on zoomattu tähän tasoon tai lähemmäs
            var ZOOM_KUVAT = <?= (int)ZOOM_KUVAT ?>;
                                
            // Piirtämisen rajat: alueen enimmäiskoko on kiinteä (metreinä), joten ruudulla
            // sallittu koko (pikseleinä) pienenee, kun kartta zoomataan kauemmas.
            var MAX_LEVEYS_M = <?= (int)MAX_LEVEYS_M ?>;
            var MAX_KORKEUS_M = <?= (int)MAX_KORKEUS_M ?>;
            var PIIRTO_MIN_ZOOM = <?= (int)PIIRTO_MIN_ZOOM ?>;
                                
            function muotoileM(m) {
                return m >= 1000 ? (m / 1000) + " km" : m + " m";
            }
                                
            // ==================================
            // KARTAN ALUSTUS
            // ==================================
                                
            var map = L.map("map", {
                center: L.latLng(62, 25),
                zoom: 3,
                minZoom: 2,
                maxZoom: 19,
                maxBounds: [L.latLng(-85, -180), L.latLng(85, 180)],
                maxBoundsViscosity: 1.0
            });
                                
            var peruskartta = L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                attribution: '&copy; <a href="https://openstreetmap.org">OpenStreetMap</a> contributors',
                noWrap: true,
                maxZoom: 19
            });
                                
            var satelliitti = L.tileLayer("https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}", {
                attribution: "Tiles &copy; Esri",
                noWrap: true,
                maxNativeZoom: 18,
                maxZoom: 19
            });
                                
            peruskartta.addTo(map);
                                
            L.control.layers({
                "Peruskartta (kadut ja rajat)": peruskartta,
                "Satelliittikuva": satelliitti
            }).addTo(map);
                                
            L.control.scale({ imperial: false }).addTo(map);

            var KokoNaytonOhjain = L.Control.extend({
                onAdd: function () {
                    var laatikko = L.DomUtil.create("div", "leaflet-bar");
                    var nappi = L.DomUtil.create("button", "fullscreen-nappi", laatikko);
                    nappi.type = "button";
                    nappi.id = "fullscreen-nappi";
                    nappi.title = "Koko näyttö";
                    nappi.setAttribute("aria-label", "Koko näyttö");
                    nappi.innerHTML = "&#x26F6;";
                    L.DomEvent.disableClickPropagation(laatikko);
                    nappi.addEventListener("click", vaihdaKokoNaytto);
                    return laatikko;
                }
            });
            new KokoNaytonOhjain({ position: "bottomright" }).addTo(map);

            var karttaKehys = document.getElementById("kartta-kehys");

            function paivitaKokoNaytonOhjain() {
                var nappi = document.getElementById("fullscreen-nappi");
                if (!nappi) return;
                var laajennettu = karttaKehys.classList.contains("kartan-laajennus");
                nappi.innerHTML = laajennettu ? "&#x2715;" : "&#x26F6;";
                nappi.title = laajennettu ? "Pienennä kartta" : "Laajenna kartta";
                nappi.setAttribute("aria-label", nappi.title);
                setTimeout(function () { map.invalidateSize(); }, 50);
            }

            function vaihdaKokoNaytto() {
                karttaKehys.classList.toggle("kartan-laajennus");
                paivitaKokoNaytonOhjain();
            }

            document.addEventListener("keydown", function (e) {
                if (e.key === "Escape" && karttaKehys.classList.contains("kartan-laajennus")) {
                    karttaKehys.classList.remove("kartan-laajennus");
                    paivitaKokoNaytonOhjain();
                }
            });
                                
            // ==================================
            // HYVÄKSYTYT KUVAT KARTALLA
            // ==================================
                                
            var kuvat = []; // { id, otsikko, kuvaus, julkaisija_id, julkaisija, aika, bounds, marker, overlay }
                                
            var naytaNastat = true;
            try { naytaNastat = localStorage.getItem("naytaNastat") !== "0"; } catch (e) {}
            var nastatKytkimet = [
                document.getElementById("nastat-kytkin"),
                document.getElementById("nastat-kytkin-fullscreen")
            ];
            nastatKytkimet.forEach(function (kytkin) {
                if (!kytkin) return;
                kytkin.checked = naytaNastat;
                kytkin.addEventListener("change", function () {
                    naytaNastat = this.checked;
                    nastatKytkimet.forEach(function (toinenKytkin) {
                        if (toinenKytkin) toinenKytkin.checked = naytaNastat;
                    });
                    try { localStorage.setItem("naytaNastat", naytaNastat ? "1" : "0"); } catch (e) {}
                    paivitaKuvat();
                });
            });
                                
            function lataaKuvat() {
                fetch("kuvat_json.php")
                    .then(function (v) {
                        if (!v.ok) throw new Error("Kuvien haku epäonnistui.");
                        return v.json();
                    })
                    .then(function (lista) {
                        lista.forEach(function (r) {
                            var k = {
                                id: Number(r.id),
                                otsikko: r.otsikko,
                                kuvaus: r.kuvaus || "",
                                julkaisija_id: r.julkaisija_id ? Number(r.julkaisija_id) : null,
                                julkaisija: r.julkaisija || "Tuntematon",
                                aika: r.aika || "",
                                bounds: L.latLngBounds(
                                    L.latLng(Number(r.s), Number(r.w)),
                                    L.latLng(Number(r.n), Number(r.e))
                                ),
                                overlay: null,
                                marker: null
                            };
                            k.marker = L.marker(k.bounds.getCenter()).bindPopup(luoPopup(k));
                            kuvat.push(k);
                        });
                        paivitaKuvat();
                                
                        var haettu = Number(new URLSearchParams(location.search).get("kuva"));
                        if (haettu) naytaKartalla(haettu);
                    })
                    .catch(function (virhe) { console.error(virhe); });
            }
                                
            function luoPopup(k) {
                var laatikko = document.createElement("div");
                var otsikko = document.createElement("b");
                otsikko.textContent = k.otsikko;
                var ohje = document.createElement("div");
                ohje.textContent = "Zoomaa lähelle nähdäksesi kuvan.";
                var nappi = document.createElement("button");
                nappi.type = "button";
                nappi.className = "popup-nappi";
                nappi.textContent = "Zoomaa kuvaan";
                nappi.onclick = function () { naytaKartalla(k.id); };
                laatikko.appendChild(otsikko);
                laatikko.appendChild(ohje);
                laatikko.appendChild(nappi);
                return laatikko;
            }
            function luoOverlay(k) {
                // Kuvaa aletaan ladata vasta tässä vaiheessa
                k.overlay = L.imageOverlay("kuva.php?id=" + k.id, k.bounds, {
                    interactive: true,
                    className: "karttakuva"
                });
                k.overlay.on("click", function () {
                    if (!piirtotila) avaaKuva(k);
                });
            }
                                
            function paivitaKuvat() {
                var zoom = map.getZoom();
                var nakyma = map.getBounds();
                                
                kuvat.forEach(function (k) {
                    var lahella = zoom >= ZOOM_KUVAT;
                    var nakyvissa = nakyma.intersects(k.bounds);
                                
                    if (lahella && nakyvissa) {
                        if (!k.overlay) luoOverlay(k);
                        if (!map.hasLayer(k.overlay)) k.overlay.addTo(map);
                    } else if (k.overlay && map.hasLayer(k.overlay)) {
                        map.removeLayer(k.overlay);
                    }
                                
                    // Näytetään nastat kauempaa; tarpeeksi lähellä näkyvä kuva korvaa nastan.
                    var nasta = naytaNastat && !lahella;
                                
                    if (nasta && !map.hasLayer(k.marker)) k.marker.addTo(map);
                    if (!nasta && map.hasLayer(k.marker)) map.removeLayer(k.marker);
                });
            }
                                
            map.on("zoomend moveend", paivitaKuvat);
                                
            function naytaKartalla(id) {
                var k = kuvat.find(function (x) { return x.id === id; });
                if (!k) return;
                var zoom = Math.max(ZOOM_KUVAT, Math.min(18, map.getBoundsZoom(k.bounds)));
                map.setView(k.bounds.getCenter(), zoom);
                document.getElementById("kartta-kehys").scrollIntoView({ behavior: "smooth", block: "center" });
            }

            async function kopioiKoordinaatit() {
                var sijaintiEl = document.getElementById("katso-sijainti");
                var teksti = sijaintiEl.dataset.koordinaatit || "";
                if (!teksti) return;

                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(teksti);
                    } else {
                        var apukentta = document.createElement("textarea");
                        apukentta.value = teksti;
                        apukentta.style.position = "fixed";
                        apukentta.style.opacity = "0";
                        document.body.appendChild(apukentta);
                        apukentta.select();
                        document.execCommand("copy");
                        apukentta.remove();
                    }

                    var alkuperainen = teksti;
                    sijaintiEl.textContent = "Kopioitu!";
                    setTimeout(function () {
                        sijaintiEl.textContent = alkuperainen;
                    }, 1200);
                } catch (virhe) {
                    console.error("Koordinaattien kopiointi epäonnistui:", virhe);
                }
            }
                                
            function avaaKuva(k) {
                document.getElementById("katso-kuva").src = "kuva.php?id=" + k.id;
                document.getElementById("katso-otsikko").textContent = k.otsikko;
                document.getElementById("katso-kuvaus").textContent = k.kuvaus;
                var keskipiste = k.bounds.getCenter();
                var koordinaatit = keskipiste.lat.toFixed(5) + ", " + keskipiste.lng.toFixed(5);
                var sijaintiEl = document.getElementById("katso-sijainti");
                sijaintiEl.textContent = koordinaatit;
                sijaintiEl.dataset.koordinaatit = koordinaatit;

                var julkaisijaEl = document.getElementById("katso-julkaisija");
                julkaisijaEl.innerHTML = "";

                if (k.julkaisija_id) {
                    var linkki = document.createElement("a");
                    linkki.href = "KayttajaProfiili.php?id=" + encodeURIComponent(k.julkaisija_id);
                    linkki.textContent = k.julkaisija;
                    julkaisijaEl.appendChild(linkki);
                } else {
                    julkaisijaEl.textContent = k.julkaisija;
                }

                document.getElementById("katso-aika").textContent = k.aika || "-";
                var ilmiantoLomake = document.getElementById("ilmiannaKuvaForm");
                if (ilmiantoLomake) {
                    ilmiantoLomake.style.display = k.julkaisija_id === <?= $kayttaja ? (int)$kayttaja["User_ID"] : "null" ?> ? "none" : "block";
                    document.getElementById("ilmianna-kuva-id").value = k.id;
                }
                document.getElementById("katsoModal").classList.add("auki");
            }

            document.getElementById("katso-sijainti").addEventListener("click", kopioiKoordinaatit);
            document.getElementById("katso-sijainti").addEventListener("keydown", function (e) {
                if (e.key === "Enter" || e.key === " ") {
                    e.preventDefault();
                    kopioiKoordinaatit();
                }
            });
                                
            // ==================================
            // KUVAN LISÄÄMINEN: SUORAKULMION PIIRTO
            // ==================================
                                
            var piirtotila = false;
            var alku = null;
            var loppu = null;
            var suorakulmio = null;
            var kartta = document.getElementById("map");
            var piirtoNappi = document.getElementById("piirto-nappi");
            var piirtoTila = document.getElementById("piirto-tila");
                                
            function rajaa(ll) {
                return L.latLng(
                    Math.max(-85, Math.min(85, ll.lat)),
                    Math.max(-180, Math.min(180, ll.lng))
                );
            }
                                
            function osuuToiseenKuvaan(rajat) {
                return kuvat.some(function (k) { return k.bounds.intersects(rajat); });
            }
                                
            // Sallittu enimmäiskoko pikseleinä nykyisellä zoomilla annetulla leveysasteella
            function maxPikselit(lat) {
                var metriaPikseli = 40075016.686 * Math.cos(lat * Math.PI / 180) / (256 * Math.pow(2, map.getZoom()));
                return { x: MAX_LEVEYS_M / metriaPikseli, y: MAX_KORKEUS_M / metriaPikseli };
            }
                                
            var rajattu = false;
                                
            // Rajoittaa hiiren kohdan niin, ettei alue ylitä enimmäiskokoa
            function rajaaLoppu(alkuLl, hiiriLl) {
                var a = map.latLngToContainerPoint(alkuLl);
                var h = map.latLngToContainerPoint(rajaa(hiiriLl));
                var max = maxPikselit(alkuLl.lat);
                var dx = Math.max(-max.x, Math.min(max.x, h.x - a.x));
                var dy = Math.max(-max.y, Math.min(max.y, h.y - a.y));
                rajattu = dx !== h.x - a.x || dy !== h.y - a.y;
                return rajaa(map.containerPointToLatLng(L.point(a.x + dx, a.y + dy)));
            }
                                
            function paivitaPiirtoOhje() {
                var max = maxPikselit(map.getCenter().lat);
                var ohje = "Vedä suorakulmio kartalle vapaaseen kohtaan. Suurin sallittu koko tällä zoomilla: noin " +
                    Math.floor(max.x) + " × " + Math.floor(max.y) + " px (" + muotoileM(MAX_LEVEYS_M) + " × " + muotoileM(MAX_KORKEUS_M) + ").";
                piirtoTila.textContent = ohje;
                var fullscreenOhje = document.getElementById("fullscreen-piirto-ohje");
                if (fullscreenOhje) fullscreenOhje.textContent = ohje;
            }
                                
            function piirtoPaalle() {
                if (map.getZoom() < PIIRTO_MIN_ZOOM) {
                    var ohje = "Zoomaa ensin lähemmäs (nyt taso " + map.getZoom() + ", vaaditaan vähintään " + PIIRTO_MIN_ZOOM + ").";
                    piirtoTila.textContent = ohje;
                    var fullscreenOhje = document.getElementById("fullscreen-piirto-ohje");
                    if (fullscreenOhje) fullscreenOhje.textContent = ohje;
                    return;
                }
                piirtotila = true;
                kartta.classList.add("piirtotila");
                map.dragging.disable();
                map.scrollWheelZoom.disable();
                map.doubleClickZoom.disable();
                piirtoNappi.textContent = "Peruuta piirto";
                var fullscreenPiirtoNappi = document.getElementById("fullscreen-piirto-nappi");
                if (fullscreenPiirtoNappi) fullscreenPiirtoNappi.textContent = "Peruuta piirto";
                paivitaPiirtoOhje();
            }
                                
            function piirtoPois() {
                piirtotila = false;
                alku = null;
                loppu = null;
                if (suorakulmio) { map.removeLayer(suorakulmio); suorakulmio = null; }
                kartta.classList.remove("piirtotila");
                map.dragging.enable();
                map.scrollWheelZoom.enable();
                map.doubleClickZoom.enable();
                piirtoNappi.textContent = "Lisää kuva kartalle";
                var fullscreenPiirtoNappi = document.getElementById("fullscreen-piirto-nappi");
                if (fullscreenPiirtoNappi) fullscreenPiirtoNappi.textContent = "Lisää kuva kartalle";
            }
            map.on("zoomend", function () {
                if (!piirtotila) return;
                if (map.getZoom() < PIIRTO_MIN_ZOOM) {
                    piirtoPois();
                    piirtoTila.textContent = "Piirto peruttiin, koska zoomasit liian kauas (vähintään taso " + PIIRTO_MIN_ZOOM + ").";
                } else {
                    if (suorakulmio) { map.removeLayer(suorakulmio); suorakulmio = null; }
                    alku = null;
                    paivitaPiirtoOhje();
                }
            });
                                
            // Piirtonappi on vain kirjautuneilla käyttäjillä
            if (piirtoNappi) {
                piirtoNappi.addEventListener("click", function () {
                    if (piirtotila) {
                        piirtoPois();
                        piirtoTila.textContent = "";
                    } else {
                        piirtoTila.textContent = "";
                        piirtoPaalle();
                    }
                });
            }

            var fullscreenPiirtoNappi = document.getElementById("fullscreen-piirto-nappi");
            if (fullscreenPiirtoNappi) {
                fullscreenPiirtoNappi.addEventListener("click", function () {
                    if (piirtotila) {
                        piirtoPois();
                        piirtoTila.textContent = "";
                    } else {
                        piirtoTila.textContent = "";
                        piirtoPaalle();
                    }
                });
            }
                                
            map.on("mousedown", function (e) {
                if (!piirtotila) return;
                alku = rajaa(e.latlng);
                loppu = alku;
                if (suorakulmio) map.removeLayer(suorakulmio);
                suorakulmio = L.rectangle([alku, alku], {
                    color: "#198754", weight: 2, dashArray: "6", interactive: false
                }).addTo(map);
            });
                                
            map.on("mousemove", function (e) {
                // Hiiren koordinaatit
                document.getElementById("koordinaatit").innerHTML =
                    "Leveysaste: <b>" + e.latlng.lat.toFixed(5) +
                    "</b> | Pituusaste: <b>" + e.latlng.lng.toFixed(5) + "</b>";
                                
                if (!piirtotila || !alku) return;
                loppu = rajaaLoppu(alku, e.latlng);
                var rajat = L.latLngBounds(alku, loppu);
                suorakulmio.setBounds(rajat);
                // Punainen vain, jos alue osuu toisen kuvan päälle. Enimmäiskoossa suorakulmio vain pysähtyy.
                suorakulmio.setStyle({ color: osuuToiseenKuvaan(rajat) ? "#dc3545" : "#198754" });
            });
                                
            window.addEventListener("mouseup", function () {
                if (!piirtotila || !alku) return;
                                
                var rajat = L.latLngBounds(alku, loppu);
                var p1 = map.latLngToContainerPoint(rajat.getNorthWest());
                var p2 = map.latLngToContainerPoint(rajat.getSouthEast());
                var leveysPx = Math.abs(p2.x - p1.x);
                var korkeusPx = Math.abs(p2.y - p1.y);
                                
                var leveysM = map.distance(rajat.getNorthWest(), rajat.getNorthEast());
                var korkeusM = map.distance(rajat.getNorthWest(), rajat.getSouthWest());
                if (leveysM > MAX_LEVEYS_M * 1.05 || korkeusM > MAX_KORKEUS_M * 1.05) {
                    if (suorakulmio) { map.removeLayer(suorakulmio); suorakulmio = null; }
                    alku = null;
                    piirtoTila.textContent = "Alue oli liian suuri. Vedä pienempi suorakulmio.";
                    return;
                }
                                
                if (osuuToiseenKuvaan(rajat)) {
                    alert("Alue menee toisen kuvan päälle! Piirrä se vapaaseen kohtaan.");
                    if (suorakulmio) { map.removeLayer(suorakulmio); suorakulmio = null; }
                    alku = null;
                    return;
                }
                                
                document.getElementById("input_n").value = rajat.getNorth().toFixed(7);
                document.getElementById("input_s").value = rajat.getSouth().toFixed(7);
                document.getElementById("input_w").value = rajat.getWest().toFixed(7);
                document.getElementById("input_e").value = rajat.getEast().toFixed(7);
                document.getElementById("koordinaatti-info").textContent =
                    "Alue: " + rajat.getSouth().toFixed(5) + ", " + rajat.getWest().toFixed(5) +
                    " – " + rajat.getNorth().toFixed(5) + ", " + rajat.getEast().toFixed(5) +
                    " (" + Math.round(leveysPx) + " × " + Math.round(korkeusPx) + " px)";
                                
                alku = null; // pidetään suorakulmio näkyvissä, kunnes ikkuna suljetaan
                document.getElementById("lisaaModal").classList.add("auki");
            });
                                
            function suljeModalit() {
                document.getElementById("lisaaModal").classList.remove("auki");
                document.getElementById("katsoModal").classList.remove("auki");
                if (piirtotila) {
                    piirtoPois();
                    piirtoTila.textContent = "";
                }
            }
                                
            // ==================================
            // HAKUTOIMINTO
            // ==================================
                                
            var kaupunkiMerkki = null;
                                
            function escapeHTML(text) {
                return String(text).replace(/[&<>"']/g, function (c) {
                    return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;" }[c];
                });
            }
                                
            async function haeKaupunki() {
                var hakusana = document.getElementById("kaupunkiHaku").value.trim();
                var tulos = document.getElementById("hakutulos");
                tulos.style.display = "block";
                                
                if (!hakusana) {
                    tulos.textContent = "Kirjoita kaupungin nimi tai koordinaatit.";
                    return;
                }
                                
                var koordinaatit = hakusana.match(/^\s*(-?\d+(?:\.\d+)?)\s*[,;]\s*(-?\d+(?:\.\d+)?)\s*$/);
                                
                if (koordinaatit) {
                    var lat = parseFloat(koordinaatit[1]);
                    var lng = parseFloat(koordinaatit[2]);
                                
                    if (lat < -90 || lat > 90 || lng < -180 || lng > 180) {
                        tulos.textContent = "Virheelliset koordinaatit.";
                        return;
                    }
                                
                    if (kaupunkiMerkki) map.removeLayer(kaupunkiMerkki);
                    map.flyTo([lat, lng], 12, { animate: true, duration: 2 });
                    kaupunkiMerkki = L.marker([lat, lng]).addTo(map)
                        .bindPopup("<b>Haetut koordinaatit</b><br>Leveysaste: " + lat + "<br>Pituusaste: " + lng)
                        .openPopup();
                    tulos.textContent = "Koordinaatit löytyivät: " + lat + ", " + lng;
                    return;
                }
                                
                tulos.textContent = "Haetaan kaupunkia...";
                try {
                    var url = "https://nominatim.openstreetmap.org/search?format=json&limit=1&q=" + encodeURIComponent(hakusana);
                    var vastaus = await fetch(url);
                    if (!vastaus.ok) throw new Error("Hakupalvelu ei vastannut.");
                    var data = await vastaus.json();
                                
                    if (data.length === 0) {
                        tulos.textContent = "Kaupunkia ei löytynyt.";
                        return;
                    }
                                
                    var kaupunki = data[0];
                    var la = parseFloat(kaupunki.lat);
                    var lo = parseFloat(kaupunki.lon);
                                
                    if (kaupunkiMerkki) map.removeLayer(kaupunkiMerkki);
                    map.flyTo([la, lo], 12, { animate: true, duration: 2 });
                    kaupunkiMerkki = L.marker([la, lo]).addTo(map)
                        .bindPopup("<b>" + escapeHTML(kaupunki.name) + "</b>")
                        .openPopup();
                    tulos.textContent = "Löytyi: " + kaupunki.display_name;
                } catch (virhe) {
                    tulos.textContent = "Haussa tapahtui virhe. Yritä uudelleen.";
                    console.error(virhe);
                }
            }
                                
            document.getElementById("kaupunkiHaku").addEventListener("keydown", function (e) {
                if (e.key === "Enter") haeKaupunki();
            });
                                
            // ==================================
            // KUVAHAKU (otsikko, kuvaus, julkaisija)
            // ==================================
                                
            var kuvahakuKentta = document.getElementById("kuvahaku");
            var kuvahakuLista = document.getElementById("kuvahaku-tulokset");
            var kuvahakuValittu = -1;
            var kuvahakuTulokset = [];
                                
            function normalisoi(teksti) {
                return String(teksti || "").toLocaleLowerCase("fi");
            }
                                
            function suljeKuvahaku() {
                kuvahakuLista.style.display = "none";
                kuvahakuValittu = -1;
            }
                                
            function paivitaKuvahaku() {
                var sanat = normalisoi(kuvahakuKentta.value).split(/\s+/).filter(Boolean);
                kuvahakuLista.innerHTML = "";
                kuvahakuValittu = -1;
                                
                if (sanat.length === 0) {
                    kuvahakuTulokset = [];
                    suljeKuvahaku();
                    return;
                }
                                
                // Kaikkien hakusanojen pitää löytyä otsikosta, kuvauksesta tai julkaisijasta
                kuvahakuTulokset = kuvat.filter(function (k) {
                    var kohde = normalisoi(k.otsikko + " " + k.kuvaus + " " + k.julkaisija);
                    return sanat.every(function (sana) { return kohde.indexOf(sana) !== -1; });
                }).slice(0, 8);
                                
                if (kuvahakuTulokset.length === 0) {
                    var tyhja = document.createElement("li");
                    tyhja.className = "ei-tuloksia";
                    tyhja.textContent = "Ei hakutuloksia.";
                    kuvahakuLista.appendChild(tyhja);
                } else {
                    kuvahakuTulokset.forEach(function (k) {
                        var rivi = document.createElement("li");
                        var otsikko = document.createElement("span");
                        otsikko.textContent = k.otsikko;
                        var lisatieto = document.createElement("small");
                        lisatieto.textContent = k.julkaisija + (k.aika ? " · " + k.aika : "");
                        rivi.appendChild(otsikko);
                        rivi.appendChild(lisatieto);
                        rivi.addEventListener("mousedown", function (e) {
                            e.preventDefault(); // pitää kentän aktiivisena, kunnes valinta on tehty
                            valitseKuvahaku(k);
                        });
                        kuvahakuLista.appendChild(rivi);
                    });
                }
                kuvahakuLista.style.display = "block";
            }
                                
            function valitseKuvahaku(k) {
                suljeKuvahaku();
                naytaKartalla(k.id);
            }
                                
            function korostaKuvahaku() {
                Array.prototype.forEach.call(kuvahakuLista.children, function (li, i) {
                    li.classList.toggle("valittu", i === kuvahakuValittu);
                });
            }
                                
            kuvahakuKentta.addEventListener("input", paivitaKuvahaku);
            kuvahakuKentta.addEventListener("focus", function () {
                if (kuvahakuKentta.value.trim() !== "") paivitaKuvahaku();
            });
            kuvahakuKentta.addEventListener("blur", suljeKuvahaku);
            kuvahakuKentta.addEventListener("keydown", function (e) {
                if (e.key === "ArrowDown" && kuvahakuTulokset.length) {
                    e.preventDefault();
                    kuvahakuValittu = (kuvahakuValittu + 1) % kuvahakuTulokset.length;
                    korostaKuvahaku();
                } else if (e.key === "ArrowUp" && kuvahakuTulokset.length) {
                    e.preventDefault();
                    kuvahakuValittu = (kuvahakuValittu - 1 + kuvahakuTulokset.length) % kuvahakuTulokset.length;
                    korostaKuvahaku();
                } else if (e.key === "Enter") {
                    e.preventDefault();
                    var valittu = kuvahakuTulokset[kuvahakuValittu >= 0 ? kuvahakuValittu : 0];
                    if (valittu) {
                        valitseKuvahaku(valittu);
                        kuvahakuKentta.blur();
                    }
                } else if (e.key === "Escape") {
                    suljeKuvahaku();
                    kuvahakuKentta.blur();
                }
            });
                                
            lataaKuvat();
        </script>

        <?php include "footer.php"; ?>
    </body>
</html>
