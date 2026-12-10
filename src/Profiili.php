<?php

require_once "Yhteys.php";
require_once "Oikeudet.php";

// Tarkistaa, että käyttäjä on kirjautunut sisään
$profiiliKayttaja = vaadi_kirjautuminen();
?>

<!DOCTYPE html>
<html lang="fi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Profiili</title>

        <link rel="stylesheet" href="Sivut.css">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>

    <body>

        <?php include 'Header.php'; ?>

        <section class="lomake-laatikko container text-center my-5 py-5">
            <div class="row g-3 justify-content-center mx-auto">

                <div class="col-md-12">
                    <h1 class="display-1" style="font-size: 10rem;">
                        <i class="bi bi-person"></i>
                    </h1>
                </div>

                <div>
                    <h2>Terve <?php echo htmlspecialchars($profiiliKayttaja['User_etunimi']); ?>!</h2>
                </div>

<<<<<<< HEAD
        <div class="col-md-12">
            <a href="OmatKuvat.php" class="btn btn-info">
                Kuvakartta ja omat kuvat
            </a>
        </div>

        <div class="col-md-12">
            <a href="vaihda_kayttajanimi.php" class="btn btn-primary">
                Vaihda käyttäjänimi
            </a>
        </div>

        <div class="col-md-12">
            <a href="vaihda_salasana.php" class="btn btn-primary">
                Vaihda salasana
            </a>
        </div>
=======
                <div class="col-md-12">
                    <a href="Etusivu.php" class="oma btn">
                        Kuvakartta ja omat kuvat
                    </a>
                </div>

                <div class="col-md-12">
                    <a href="vaihda_salasana.php" class="change btn">
                        Vaihda salasana
                    </a>
                </div>
>>>>>>> 34151d9ffd0e5aa530b50d92ef23dd1599b5a37c

                <div class="col-md-12">
                    <form action="kirjaudu_ulos.php" method="POST"
                          onsubmit="return confirm('Haluatko varmasti kirjautua ulos?');">
                        <button type="submit" class="logout btn">
                            Kirjaudu ulos
                        </button>
                    </form>
                </div>

                <div class="col-md-12">
                    <a href="poista_tili.php" class="poista btn">
                        Poista tili
                    </a>
                </div>

                        <?php if (!empty($onAdmin)): ?>
                    <div class="col-md-12">
                        <a href="KuvatAdmin.php" class="admin btn">
                            Admin: kuvien tarkastus
                        </a>
                    </div>
                    <div class="col-md-12">
                        <a href="KayttajatAdmin.php" class="admin btn">
                            Admin: käyttäjät
                        </a>
                    </div>
                <?php endif; ?>
                        
            </div>
        </section>

    </body>
</html>