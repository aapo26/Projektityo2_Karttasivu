<?php
session_start();
require_once "Yhteys.php";

$virhe = "";

if (!isset($_SESSION["omat_kuvat"])) {
    $_SESSION["omat_kuvat"] = [];
}

// 1. UUDEN KUVAN LÄHETYS
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["lisaa_kuva"])) {
    $otsikko = trim($_POST["otsikko"] ?? "");
    $kuvaus = trim($_POST["kuvaus"] ?? "");
    $posX = filter_input(INPUT_POST, "pos_x", FILTER_VALIDATE_FLOAT);
    $posY = filter_input(INPUT_POST, "pos_y", FILTER_VALIDATE_FLOAT);
    $leveys = filter_input(INPUT_POST, "leveys", FILTER_VALIDATE_FLOAT);
    $korkeus = filter_input(INPUT_POST, "korkeus", FILTER_VALIDATE_FLOAT);

    if ($posX === false || $posY === false || $leveys === false || $korkeus === false || empty($otsikko)) {
        $virhe = "Valitse alue ruudulta ja anna kuvalle otsikko.";
    } elseif (!isset($_FILES["kuva"]) || $_FILES["kuva"]["error"] !== UPLOAD_ERR_OK) {
        $virhe = "Kuvan lataus epäonnistui. Valitse kuvatiedosto.";
    } else {
        $tarkistus = getimagesize($_FILES["kuva"]["tmp_name"]);
        $sallitut = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];

        if ($tarkistus === false || !isset($sallitut[$tarkistus["mime"]])) {
            $virhe = "Sallitut kuvamuodot ovat vain JPG, PNG ja WEBP.";
        } else {
            if (!is_dir("uploads")) {
                mkdir("uploads", 0755, true);
            }

            $paate = $sallitut[$tarkistus["mime"]];
            $tiedostonimi = uniqid("kuva_", true) . "." . $paate;
            $kohdepolku = "uploads/" . $tiedostonimi;

            if (move_uploaded_file($_FILES["kuva"]["tmp_name"], $kohdepolku)) {
                $stmt = $pdo->prepare(
                    "INSERT INTO Karttakuvat (Kuva_lisaaja, Kuva_polku, Kuva_otsikko, Kuva_desc, Lat, Lng, Leveys, Korkeus, Kuva_tila) 
                     VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, 'Vastaanotettu')"
                );
                $stmt->execute([$kohdepolku, $otsikko, $kuvaus, $posY, $posX, $leveys, $korkeus]);
                $_SESSION["omat_kuvat"][] = (int)$pdo->lastInsertId();

                header("Location: Etusivu.php?lisatty=1");
                exit;
            } else {
                $virhe = "Tiedoston tallentaminen epäonnistui.";
            }
        }
    }
}

// 2. OMAN KUVAN PERUMINEN
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["peruuta_kuva_id"])) {
    $kuva_id = filter_input(INPUT_POST, "peruuta_kuva_id", FILTER_VALIDATE_INT);
    if ($kuva_id && in_array($kuva_id, $_SESSION["omat_kuvat"], true)) {
        $stmt = $pdo->prepare("UPDATE Karttakuvat SET Kuva_tila = 'Peruutettu' WHERE Kuva_ID = ?");
        $stmt->execute([$kuva_id]);
        header("Location: Etusivu.php");
        exit;
    }
}

// 3. HAE HYVÄKSYTYT KUVAT RUUDULLE
$hyvaksytytKuvat = $pdo->query("SELECT Kuva_ID, Kuva_polku, Kuva_otsikko, Kuva_desc, Lat, Lng, Leveys, Korkeus FROM Karttakuvat WHERE Kuva_tila = 'Hyväksytty'")->fetchAll(PDO::FETCH_ASSOC);

// 4. HAE OMAT KUVAT
$omatKuvat = [];
if (!empty($_SESSION["omat_kuvat"])) {
    $placeholders = implode(",", array_fill(0, count($_SESSION["omat_kuvat"]), "?"));
    $omatStmt = $pdo->prepare("SELECT * FROM Karttakuvat WHERE Kuva_ID IN ($placeholders) ORDER BY Kuva_aika DESC");
    $omatStmt->execute($_SESSION["omat_kuvat"]);
    $omatKuvat = $omatStmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kuva-ikkuna</title>

    <?php include "Header.php"; ?>

    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f4f6f8; color: #222; margin: 0; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        .header { text-align: center; margin-bottom: 20px; }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; text-align: center; font-weight: bold; }
        .alert-success { background: #d1e7dd; color: #0f5132; }
        .alert-danger { background: #f8d7da; color: #842029; }
        .alert-warning { background: #fff3cd; color: #664d03; }
        .alert-secondary { background: #e2e3e5; color: #41464b; }

        /* SIMPPELI IKKUNA KUVILLE */
        #kuva-ikkuna {
            position: relative;
            width: 100%;
            height: 550px;
            background: #ffffff;
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            cursor: crosshair;
            user-select: none;
        }

        /* VEDETTÄVÄ VALINTARUUTU */
        #valinta-laatikko {
            display: none;
            position: absolute;
            border: 2px dashed #198754;
            background: rgba(25, 135, 84, 0.2);
            pointer-events: none;
            z-index: 30;
            box-sizing: border-box;
        }
        #valinta-laatikko.virhe {
            border-color: #dc3545;
            background: rgba(220, 53, 69, 0.25);
        }

        /* RUUDULLA NÄKYVÄT HYVÄKSYTYT KUVAT (Ei reunoja, ei tekstiä) */
        .ruutu-kuva {
            position: absolute;
            cursor: pointer;
            transition: transform 0.15s;
            box-sizing: border-box;
        }
        .ruutu-kuva:hover {
            transform: scale(1.01);
            z-index: 20;
        }
        .ruutu-kuva img {
            width: 100%;
            height: 100%;
            object-fit: fill;
            display: block;
        }

        /* PONNAHDUSSIVUT (MODAL) */
        .modal-tausta {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.55);
            z-index: 100;
            align-items: center;
            justify-content: center;
        }
        .modal-tausta.auki { display: flex; }
        .modal-laatikko {
            background: white;
            padding: 24px;
            border-radius: 12px;
            width: 90%;
            max-width: 440px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .form-ryhma { margin-bottom: 14px; }
        .form-ryhma label { display: block; font-weight: bold; margin-bottom: 5px; }
        .form-ryhma input, .form-ryhma textarea {
            width: 100%; padding: 9px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box;
        }
        .napit { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }
        .btn { padding: 9px 16px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .btn-success { background: #198754; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-danger { background: #dc3545; color: white; width: 100%; }

        /* OMAT KUVAT -LISTA */
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px; margin-top: 16px; }
        .kortti { background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); display: flex; flex-direction: column; }
        .kortti img { width: 100%; height: 160px; object-fit: cover; }
        .kortti-sisalto { padding: 15px; flex-grow: 1; }
        .kortti-ala { padding: 0 15px 15px; }
        .popup-img { width: 100%; max-height: 260px; object-fit: cover; border-radius: 8px; margin-bottom: 10px; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>Kuva-ikkuna</h1>
        <p>Paina hiiri pohjaan ja vedä ikkunaan laatikko sen kokoiseksi, kuin haluat kuvan näkyvän.</p>
    </div>

    <?php if (isset($_GET["lisatty"])): ?>
        <div class="alert alert-success">Kuva lähetetty! Se ilmestyy ruudulle, kun ylläpitäjä on hyväksynyt sen.</div>
    <?php endif; ?>
    <?php if (!empty($virhe)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($virhe) ?></div>
    <?php endif; ?>

    <!-- SIMPPELI KUVA-IKKUNA -->
    <div id="kuva-ikkuna">
        <div id="valinta-laatikko"></div>

        <?php foreach ($hyvaksytytKuvat as $kuva): ?>
            <div class="ruutu-kuva"
                 data-x="<?= (float)$kuva['Lng'] ?>"
                 data-y="<?= (float)$kuva['Lat'] ?>"
                 data-w="<?= (float)$kuva['Leveys'] ?>"
                 data-h="<?= (float)$kuva['Korkeus'] ?>"
                 style="left: <?= (float)$kuva['Lng'] ?>%; top: <?= (float)$kuva['Lat'] ?>%; width: <?= (float)$kuva['Leveys'] ?>%; height: <?= (float)$kuva['Korkeus'] ?>%;"
                 onclick="avaaKuva(event, '<?= htmlspecialchars($kuva['Kuva_polku'], ENT_QUOTES) ?>', '<?= htmlspecialchars($kuva['Kuva_otsikko'], ENT_QUOTES) ?>', '<?= htmlspecialchars($kuva['Kuva_desc'], ENT_QUOTES) ?>')">
                <img src="<?= htmlspecialchars($kuva['Kuva_polku']) ?>" alt="">
            </div>
        <?php endforeach; ?>
    </div>

    <!-- OMAT LÄHETETYT KUVAT -->
    <?php if (!empty($omatKuvat)): ?>
        <h3 style="margin-top: 35px;">Lähettämäsi kuvat</h3>
        <div class="grid">
            <?php foreach ($omatKuvat as $kuva): ?>
                <?php $tila = $kuva["Kuva_tila"]; $id = (int)$kuva["Kuva_ID"]; ?>
                <div class="kortti">
                    <img src="<?= htmlspecialchars($kuva["Kuva_polku"]) ?>" alt="Kuva">
                    <div class="kortti-sisalto">
                        <h4 style="margin: 0 0 8px;"><?= htmlspecialchars($kuva["Kuva_otsikko"]) ?></h4>
                        <p style="margin: 0; font-size: 14px; color: #555;"><?= htmlspecialchars($kuva["Kuva_desc"]) ?></p>
                    </div>
                    <div class="kortti-ala">
                        <?php if ($tila === "Hyväksytty"): ?>
                            <div class="alert alert-success" style="padding: 6px; margin-bottom: 8px;">✓ Hyväksytty</div>
                        <?php elseif ($tila === "Hylätty"): ?>
                            <div class="alert alert-danger" style="padding: 6px; margin-bottom: 8px;">✕ Hylätty</div>
                        <?php elseif ($tila === "Peruutettu"): ?>
                            <div class="alert alert-secondary" style="padding: 6px; margin-bottom: 8px;">⊘ Peruutettu</div>
                        <?php else: ?>
                            <div class="alert alert-warning" style="padding: 6px; margin-bottom: 8px;">● Vastaanotettu</div>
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
        <h3 style="margin-top: 0;">Lisää kuva valittuun laatikkoon</h3>
        <p id="koordinaatti-info" style="font-size: 13px; color: #666;"></p>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="pos_x" id="input_x">
            <input type="hidden" name="pos_y" id="input_y">
            <input type="hidden" name="leveys" id="input_w">
            <input type="hidden" name="korkeus" id="input_h">

            <div class="form-ryhma">
                <label>Kuvan otsikko *</label>
                <input type="text" name="otsikko" required maxlength="100">
            </div>

            <div class="form-ryhma">
                <label>Valitse kuva (JPG, PNG, WEBP) *</label>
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
        <p id="katso-kuvaus" style="margin: 0 0 16px; color: #444;"></p>
        <div class="napit">
            <button type="button" class="btn btn-secondary" onclick="suljeModalit()">Sulje</button>
        </div>
    </div>
</div>

<script>
    const ikkuna = document.getElementById('kuva-ikkuna');
    const laatikko = document.getElementById('valinta-laatikko');

    let piirretaan = false;
    let alkuX = 0, alkuY = 0;
    let nykyinenX = 0, nykyinenY = 0, nykyinenW = 0, nykyinenH = 0;

    function osuukoToiseenKuvaan(x, y, w, h) {
        const kuvat = document.querySelectorAll('.ruutu-kuva');
        for (const k of kuvat) {
            const kx = parseFloat(k.dataset.x);
            const ky = parseFloat(k.dataset.y);
            const kw = parseFloat(k.dataset.w);
            const kh = parseFloat(k.dataset.h);

            if (x < kx + kw + 0.3 && x + w + 0.3 > kx &&
                y < ky + kh + 0.3 && y + h + 0.3 > ky) {
                return true;
            }
        }
        return false;
    }

    ikkuna.addEventListener('mousedown', function(e) {
        if (e.target.closest('.ruutu-kuva')) return;
        const rect = ikkuna.getBoundingClientRect();
        piirretaan = true;
        alkuX = e.clientX - rect.left;
        alkuY = e.clientY - rect.top;

        laatikko.style.left = (alkuX / rect.width * 100) + '%';
        laatikko.style.top = (alkuY / rect.height * 100) + '%';
        laatikko.style.width = '0%';
        laatikko.style.height = '0%';
        laatikko.classList.remove('virhe');
        laatikko.style.display = 'block';
    });

    window.addEventListener('mousemove', function(e) {
        if (!piirretaan) return;
        const rect = ikkuna.getBoundingClientRect();
        const hiiriX = Math.max(0, Math.min(rect.width, e.clientX - rect.left));
        const hiiriY = Math.max(0, Math.min(rect.height, e.clientY - rect.top));

        const vasen = Math.min(alkuX, hiiriX);
        const yla = Math.min(alkuY, hiiriY);
        const leveysPx = Math.abs(hiiriX - alkuX);
        const korkeusPx = Math.abs(hiiriY - alkuY);

        nykyinenX = (vasen / rect.width) * 100;
        nykyinenY = (yla / rect.height) * 100;
        nykyinenW = (leveysPx / rect.width) * 100;
        nykyinenH = (korkeusPx / rect.height) * 100;

        laatikko.style.left = nykyinenX + '%';
        laatikko.style.top = nykyinenY + '%';
        laatikko.style.width = nykyinenW + '%';
        laatikko.style.height = nykyinenH + '%';

        if (osuukoToiseenKuvaan(nykyinenX, nykyinenY, nykyinenW, nykyinenH)) {
            laatikko.classList.add('virhe');
        } else {
            laatikko.classList.remove('virhe');
        }
    });

    window.addEventListener('mouseup', function() {
        if (!piirretaan) return;
        piirretaan = false;
        const rect = ikkuna.getBoundingClientRect();

        const leveysPx = (nykyinenW / 100) * rect.width;
        const korkeusPx = (nykyinenH / 100) * rect.height;

        if (leveysPx < 35 || korkeusPx < 35) {
            laatikko.style.display = 'none';
            return;
        }

        if (osuukoToiseenKuvaan(nykyinenX, nykyinenY, nykyinenW, nykyinenH)) {
            alert('Laatikko menee toisen kuvan päälle! Piirrä se vapaaseen kohtaan.');
            laatikko.style.display = 'none';
            return;
        }

        document.getElementById('input_x').value = nykyinenX.toFixed(2);
        document.getElementById('input_y').value = nykyinenY.toFixed(2);
        document.getElementById('input_w').value = nykyinenW.toFixed(2);
        document.getElementById('input_h').value = nykyinenH.toFixed(2);
        document.getElementById('koordinaatti-info').textContent = `Valittu koko: ${Math.round(leveysPx)} × ${Math.round(korkeusPx)} px`;
        document.getElementById('lisaaModal').classList.add('auki');
    });

    function avaaKuva(e, polku, otsikko, kuvaus) {
        e.stopPropagation();
        document.getElementById('katso-kuva').src = polku;
        document.getElementById('katso-otsikko').textContent = otsikko;
        document.getElementById('katso-kuvaus').textContent = kuvaus;
        document.getElementById('katsoModal').classList.add('auki');
    }

    function suljeModalit() {
        document.getElementById('lisaaModal').classList.remove('auki');
        document.getElementById('katsoModal').classList.remove('auki');
        laatikko.style.display = 'none';
    }
</script>

</body>
</html>
