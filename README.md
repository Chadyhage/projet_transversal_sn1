# Jeu du pendu en ligne

Projet transversal B1 — EPSI.
Jeu du pendu en ligne avec comptes utilisateurs, trois niveaux de difficulté, calcul des points et classement des joueurs.

## Membres du groupe

- Chady Hage
- Matteo
- Abdoullah Benzouak
- Mohamed Taher Chaib

## Technologies utilisées

| Partie | Technologie |
|---|---|
| Interface | HTML5, CSS3 (responsive), un peu de JavaScript (musique, carte de définition) |
| Serveur | PHP 8 |
| Base de données | MySQL (accès avec PDO) |
| Environnement local | WAMP (Apache + PHP + MySQL + phpMyAdmin) |
| Travail en équipe | Git et GitHub |

## Installation

1. Installer et lancer **WAMP**. L'icône doit être verte.
2. Cloner le dépôt dans le dossier `www` de WAMP :
   ```
   cd C:\wamp64\www
   git clone https://github.com/Chadyhage/projet_transversal_sn1.git
   ```
3. Ouvrir **phpMyAdmin** (http://localhost/phpmyadmin) et créer une base de données nommée **`pendu`** (interclassement `utf8mb4_general_ci`).
4. Dans la base `pendu`, onglet **Importer**, importer les fichiers dans cet ordre :
   1. `Database/pendu.sql` : crée les tables et ajoute les 60 mots ;
   2. `Database/definitions.sql` : ajoute la colonne `definition` et la définition de chaque mot.
5. Vérifier la connexion dans `config.php`. Par défaut, WAMP utilise l'utilisateur `root` sans mot de passe :
   ```php
   $dbh = new PDO('mysql:host=localhost;dbname=pendu;charset=utf8mb4', 'root', '');
   ```
6. Ouvrir le site : http://localhost/projet_transversal_sn1/
7. Créer un compte, se connecter et jouer.

Les comptes sont enregistrés dans la base locale. Chaque membre du groupe doit donc créer son propre compte sur son ordinateur.

## Organisation des fichiers

```
projet_transversal_sn1/
├── config.php            Démarre la session et se connecte à la base (PDO)
├── index.php             Menu principal (après connexion)
├── register.php          Inscription
├── login.php             Connexion
├── logout.php            Déconnexion (ferme la session)
├── niveau.php            Choix du niveau : facile, moyen, difficile
├── jeu.php               Déroulement complet d'une partie
├── classement.php        Classement des 10 meilleurs joueurs
├── regles.php            Règles du jeu et calcul des points
├── includes/
│   ├── header.php        Haut de page commun : menu et musique
│   ├── footer.php        Bas de page commun
│   └── fonctions.php     Fonctions réutilisées dans plusieurs pages
├── Style/
│   └── index.css         Thème de Noël et responsive
├── images/
│   └── pendu_1.svg ... pendu_8.svg   Visuel du pendu (une image par étape)
├── sons/
│   └── noel.mp3          Musique de fond
├── Database/
│   ├── pendu.sql         Tables et liste des mots
│   └── definitions.sql   Définitions des mots
└── projet final.pdf      Cahier des charges
```

Chaque page commence par charger `config.php` et `includes/fonctions.php`, puis affiche `includes/header.php`. Le menu et la connexion à la base ne sont donc écrits qu'une seule fois.

### Fonctions de `includes/fonctions.php`

| Fonction | Rôle |
|---|---|
| `proteger($texte)` | Applique `htmlspecialchars()` avant d'afficher un texte (protection XSS) |
| `exigerConnexion()` | Redirige vers `login.php` si le joueur n'est pas connecté |
| `interdireSiConnecte()` | Redirige vers `index.php` si le joueur est déjà connecté |
| `motMasque($mot, $lettres)` | Renvoie le mot avec des `_` à la place des lettres non trouvées |
| `calculerPoints($niveau, $essais, $victoire, $motEntier)` | Calcule les points gagnés ou perdus en fin de partie |

## Base de données

Base `pendu`, 3 tables :

**users** : les joueurs
| Colonne | Type | Remarque |
|---|---|---|
| id | INT | Clé primaire, auto-incrément |
| email | VARCHAR(255) | Unique |
| pseudo | VARCHAR(20) | Unique, affiché dans le classement |
| password | VARCHAR(255) | Mot de passe **haché** |
| created_at | DATETIME | Date d'inscription |

**words** : les mots à deviner
| Colonne | Type | Remarque |
|---|---|---|
| id | INT | Clé primaire |
| word | VARCHAR(30) | Le mot, en majuscules, unique |
| difficulty | VARCHAR(10) | `easy`, `medium` ou `hard` |
| definition | TEXT | Ajoutée par `definitions.sql`, affichée après une victoire |

**games** : une ligne par partie terminée
| Colonne | Type | Remarque |
|---|---|---|
| id | INT | Clé primaire |
| user_id | INT | Clé étrangère vers `users.id` |
| word_id | INT | Clé étrangère vers `words.id` |
| difficulty | VARCHAR(10) | Niveau joué |
| attempts | INT | Nombre d'essais |
| victory | TINYINT(1) | 1 = victoire, 0 = défaite |
| points | INT | Points gagnés (positif) ou perdus (négatif) |
| created_at | DATETIME | Date de la partie |

La base contient 60 mots, 20 par niveau.

Le **classement n'est pas stocké** : il est recalculé à chaque affichage à partir de la table `games` :
```sql
SELECT users.pseudo, SUM(games.points) AS total, COUNT(games.id) AS parties
FROM users
INNER JOIN games ON games.user_id = users.id
GROUP BY users.id, users.pseudo
ORDER BY total DESC
LIMIT 10
```

## Fonctionnement du jeu

1. **Choix du niveau** (`niveau.php`) : le joueur choisit facile, moyen ou difficile.
2. **Tirage du mot** (`jeu.php`) : un mot du niveau choisi est tiré au hasard :
   ```sql
   SELECT id, word, definition FROM words WHERE difficulty = ? ORDER BY RAND() LIMIT 1
   ```
3. **Lettres révélées au départ** : 2 lettres en facile, 1 en moyen, aucune en difficile. Une lettre révélée apparaît à toutes ses places dans le mot.
4. **La partie est gardée dans la session**, dans `$_SESSION['partie']` : le mot, les lettres proposées, les vies (7 au départ), le nombre d'essais, etc. Cela permet de continuer la partie d'un clic à l'autre.
5. **À chaque tour**, le joueur propose une lettre ou le mot entier :
   - lettre correcte : elle apparaît partout dans le mot ;
   - lettre incorrecte : −1 vie ;
   - lettre déjà proposée : rien ne se passe (le bouton est désactivé) ;
   - mot correct : victoire immédiate et bonus ;
   - mot incorrect : −2 vies.
6. **Affichage** : le mot avec ses `_`, les lettres déjà testées, les vies restantes et le visuel du pendu. L'image affichée est `pendu_(8 − vies).svg` : à 7 vies la potence est vide, à 0 vie le pendu est complet.
7. **Fin de partie** : quand toutes les lettres sont trouvées (victoire) ou qu'il n'y a plus de vie (défaite), les points sont calculés et la partie est enregistrée **une seule fois** dans la table `games`.

## Calcul des points

**Victoire :**
- points de base : 10 en facile, 20 en moyen, 30 en difficile ;
- bonus de rapidité : `15 − nombre d'essais`, sans jamais descendre en dessous de 0 ;
- bonus mot entier : +10 si le joueur a trouvé en proposant le mot entier.

**Défaite :** −15 en facile, −10 en moyen, −5 en difficile.
On perd moins de points sur un mot difficile, car l'échec est plus compréhensible.

Exemple : une victoire en moyen en 9 essais, en proposant le mot, rapporte 20 + 6 + 10 = **36 points**.

Ces règles sont aussi expliquées aux joueurs sur la page `regles.php`.

## Sécurité

| Risque | Ce que nous avons fait |
|---|---|
| Injection SQL | Toutes les requêtes avec une donnée du joueur utilisent des **requêtes préparées** PDO (`prepare` puis `execute` avec des `?`) |
| Faille XSS | Tout texte venant d'un joueur (pseudo, définition) est affiché avec `proteger()`, c'est-à-dire `htmlspecialchars()` |
| Vol de mots de passe | Les mots de passe sont **hachés** avec `password_hash()` et vérifiés avec `password_verify()`. Ils ne sont jamais stockés en clair |
| Email invalide | Vérification avec `filter_var($email, FILTER_VALIDATE_EMAIL)` |
| Mot de passe faible | Règle de la **CNIL** : au moins 12 caractères, avec une majuscule, une minuscule, un chiffre et un caractère spécial (vérifié avec `preg_match`) |
| Comptes en double | Email et pseudo uniques, vérifiés en PHP et en base (`UNIQUE`) |
| Accès sans être connecté | `exigerConnexion()` renvoie vers `login.php` sur toutes les pages du jeu |
| Retour sur login/register une fois connecté | `interdireSiConnecte()` renvoie vers l'accueil |
| Valeurs envoyées à la main | Le niveau est comparé à une liste autorisée (`easy`, `medium`, `hard`). Une lettre doit être une seule lettre de A à Z |
| Erreur de base de données | Message simple affiché au joueur, sans détail technique |
| Déconnexion | `session_unset()` puis `session_destroy()` |

## Responsive

Le site s'adapte à la taille de l'écran grâce aux `@media` dans `Style/index.css` :
- **ordinateur** : contenu centré, 900 px de large au maximum ;
- **tablette** (jusqu'à 900 px) : marges réduites ;
- **téléphone** (jusqu'à 600 px) : titres plus petits, menu sur plusieurs lignes, boutons assez grands pour le doigt ;
- **petit téléphone** (jusqu'à 380 px) : lettres et tableau du classement resserrés.

Les images ne dépassent jamais de l'écran (`max-width: 100%`), et les champs de formulaire prennent toute la largeur disponible.

## Travail en équipe

- Le projet est hébergé sur GitHub : chaque membre fait `git pull` avant de travailler, puis `git add`, `git commit` et `git push`.
- On n'ajoute que les fichiers modifiés (`git add fichier`), jamais tout le dossier sans vérifier.
- Le fichier `.gitignore` empêche d'envoyer les fichiers système inutiles (`.DS_Store` sur Mac).
- Les parties communes (menu, connexion à la base, fonctions) sont écrites une seule fois et réutilisées avec `require` et `include`, pour éviter le code dupliqué.
