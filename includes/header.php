<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jeu du pendu</title>
    <link rel="stylesheet" href="Style/index.css">
</head>
<body>
    <div id="logo">Jeu du pendu</div>
    <div class="btn_header">
        <?php if (isset($_SESSION['user_id'])) { ?>
            <a href="index.php">Accueil</a>
            <a href="niveau.php">Jouer</a>
            <a href="classement.php">Classement</a>
            <a href="regles.php">Règles du jeu</a>
            <a href="logout.php">Déconnexion</a>
        <?php } else { ?>
            <a href="login.php">J'ai un compte</a>
            <a href="register.php">Créer un compte</a>
        <?php } ?>
    </div>

    <!-- Musique de Noël : démarre à l'ouverture, un bouton pour la couper ou la relancer -->
    <audio id="musique" src="sons/noel.mp3" loop></audio>
    <button type="button" id="bouton-musique" title="Couper la musique" aria-label="Couper la musique">&#128266;</button>

    <script>
        var musique = document.getElementById('musique');
        var bouton = document.getElementById('bouton-musique');

        // On reprend la musique là où elle s'était arrêtée sur la page précédente
        var temps = localStorage.getItem('musiqueTemps');
        if (temps != null) {
            musique.currentTime = parseFloat(temps);
        }

        // Juste avant de quitter la page, on retient où en est la musique
        window.addEventListener('pagehide', function () {
            localStorage.setItem('musiqueTemps', musique.currentTime);
        });

        // Si le joueur avait coupé la musique, elle reste coupée sur les autres pages
        if (localStorage.getItem('musique') == 'off') {
            bouton.innerHTML = '&#128263;';
            bouton.title = 'Lancer la musique';
        } else {
            // On essaie de lancer la musique dès l'ouverture de la page
            musique.play().catch(function () {
                // Le navigateur bloque le son tant qu'on n'a pas cliqué : on la lance au premier clic
                document.addEventListener('click', function () {
                    if (localStorage.getItem('musique') != 'off') {
                        musique.play();
                    }
                }, { once: true });
            });
        }

        // Le bouton coupe ou relance la musique
        bouton.addEventListener('click', function (e) {
            e.stopPropagation();
            if (musique.paused) {
                musique.play();
                bouton.innerHTML = '&#128266;';
                bouton.title = 'Couper la musique';
                localStorage.setItem('musique', 'on');
            } else {
                musique.pause();
                bouton.innerHTML = '&#128263;';
                bouton.title = 'Lancer la musique';
                localStorage.setItem('musique', 'off');
            }
        });
    </script>