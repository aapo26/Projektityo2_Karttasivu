<?php require "istunto.php"; ?>
<!DOCTYPE html>
<html lang="fi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tarkka maailmankartta</title>

  <!-- Leafletin tyylit -->
  <link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
  >

  <style>
    #map { height: 75vh; }
    #koordinaatit { padding: 4px 0; }
    .leaflet-popup-content img { max-width: 200px; max-height: 200px; }
  </style>
</head>

<body>

  <?php valikko(); ?>

  <p>
    <input type="text" id="kaupunkiHaku" size="40" placeholder="Hae kaupunkia tai koordinaatteja...">
    <button onclick="haeKaupunki()">Hae</button>
    <span id="hakutulos"></span>
  </p>

  <div id="map"></div>

  <div id="koordinaatit">Liikuta hiirtä kartalla nähdäksesi koordinaatit</div>

  <!-- Leaflet JavaScript -->
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

  <script>

    // ==================================
    // KARTAN ALUSTUS
    // ==================================

    var map = L.map("map", {
      center: [62, 25],
      zoom: 3,
      minZoom: 2,
      maxBounds: [[-85, -180], [85, 180]],
      maxBoundsViscosity: 1.0
    });

    // ==================================
    // PERUSKARTTA
    // ==================================

    var peruskartta = L.tileLayer(
      "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
      {
        attribution:
          '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        noWrap: true
      }
    );

    // ==================================
    // SATELLIITTIKUVA
    // ==================================

    var satelliitti = L.tileLayer(
      "https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}",
      {
        attribution: "Tiles &copy; Esri",
        noWrap: true
      }
    );

    // Oletuskartta
    peruskartta.addTo(map);

    // Karttatasojen valitsin
    var karttatasot = {
      "Peruskartta (kadut ja rajat)": peruskartta,
      "Satelliittikuva": satelliitti
    };

    L.control.layers(karttatasot).addTo(map);

    // Mittakaava
    L.control.scale({
      imperial: false
    }).addTo(map);


    // ==================================
    // HAKUTOIMINTO
    // ==================================

    var kaupunkiMerkki = null;

    async function haeKaupunki() {

      var hakusana = document
        .getElementById("kaupunkiHaku")
        .value.trim();

      var tulos = document.getElementById("hakutulos");

      if (!hakusana) {
        tulos.style.display = "block";
        tulos.textContent =
          "Kirjoita kaupungin nimi tai koordinaatit.";
        return;
      }

      tulos.style.display = "block";

      // ==================================
      // TARKISTETAAN KOORDINAATTIHAKU
      // ==================================

      var koordinaatit = hakusana.match(
        /^\s*(-?\d+(?:\.\d+)?)\s*[,;]\s*(-?\d+(?:\.\d+)?)\s*$/
      );

      if (koordinaatit) {

        var lat = parseFloat(koordinaatit[1]);
        var lng = parseFloat(koordinaatit[2]);

        // Tarkistetaan koordinaattien rajat
        if (
          lat < -90 || lat > 90 ||
          lng < -180 || lng > 180
        ) {
          tulos.textContent =
            "Virheelliset koordinaatit.";
          return;
        }

        // Poistetaan edellinen merkki
        if (kaupunkiMerkki) {
          map.removeLayer(kaupunkiMerkki);
        }

        // Zoomataan koordinaatteihin
        map.flyTo([lat, lng], 12, {
          animate: true,
          duration: 2
        });

        // Lisätään merkki
        kaupunkiMerkki = L.marker([lat, lng])
          .addTo(map)
          .bindPopup(
            "<b>Haetut koordinaatit</b><br>" +
            "Leveysaste: " + lat + "<br>" +
            "Pituusaste: " + lng
          )
          .openPopup();

        tulos.textContent =
          "Koordinaatit löytyivät: " +
          lat + ", " + lng;

        return;
      }


      // ==================================
      // KAUPUNGIN NIMELLÄ HAKEMINEN
      // ==================================

      tulos.textContent = "Haetaan kaupunkia...";

      try {

        var url =
          "https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=" +
          encodeURIComponent(hakusana);

        var vastaus = await fetch(url);

        if (!vastaus.ok) {
          throw new Error("Hakupalvelu ei vastannut.");
        }

        var data = await vastaus.json();

        if (data.length === 0) {
          tulos.textContent =
            "Kaupunkia ei löytynyt.";
          return;
        }

        var kaupunki = data[0];

        var lat = parseFloat(kaupunki.lat);
        var lng = parseFloat(kaupunki.lon);

        // Poistetaan vanha merkki
        if (kaupunkiMerkki) {
          map.removeLayer(kaupunkiMerkki);
        }

        // Zoomataan kaupunkiin
        map.flyTo([lat, lng], 12, {
          animate: true,
          duration: 2
        });

        // Lisätään kaupungin merkki
        kaupunkiMerkki = L.marker([lat, lng])
          .addTo(map)
          .bindPopup(
            "<b>" + escapeHTML(kaupunki.name) + "</b>"
          )
          .openPopup();

        tulos.textContent =
          "Löytyi: " + kaupunki.display_name;

      } catch (virhe) {

        tulos.textContent =
          "Haussa tapahtui virhe. Yritä uudelleen.";

        console.error(virhe);
      }
    }


    // ==================================
    // HTML-TEKSTIN SUOJAUS
    // ==================================

    function escapeHTML(text) {

      return String(text).replace(/[&<>"']/g, function(char) {

        return {
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#039;"
        }[char];

      });

    }


    // ==================================
    // ENTER-NÄPPÄIN HAKUUN
    // ==================================

    document
      .getElementById("kaupunkiHaku")
      .addEventListener("keydown", function(e) {

        if (e.key === "Enter") {
          haeKaupunki();
        }

      });


    // ==================================
    // HIIRIKURSORIN KOORDINAATIT
    // ==================================

    var koordinaattiLaatikko =
      document.getElementById("koordinaatit");

    map.on("mousemove", function(e) {

      var lat = e.latlng.lat.toFixed(5);
      var lng = e.latlng.lng.toFixed(5);

      koordinaattiLaatikko.innerHTML =
        "Leveysaste: <b>" + lat +
        "</b> | Pituusaste: <b>" + lng + "</b>";

    });


    // ==================================
    // HYVÄKSYTYT KUVAT KARTALLE
    // ==================================

    fetch("kuvat.php")
      .then(function(v) {
        if (!v.ok) throw new Error("Kuvien haku epäonnistui.");
        return v.json();
      })
      .then(function(kuvat) {
        kuvat.forEach(function(k) {
          var url = "kuva.php?id=" + Number(k.Kuva_ID);
          L.marker([Number(k.Kuva_lat), Number(k.Kuva_lng)])
            .addTo(map)
            .bindPopup(
              "<b>" + escapeHTML(k.Kuva_otsikko) + "</b><br>" +
              '<a href="' + url + '" target="_blank"><img src="' + url + '" alt=""></a><br>' +
              escapeHTML(k.Kuva_desc)
            );
        });
      })
      .catch(function(virhe) { console.error(virhe); });

  </script>

</body>
</html>
