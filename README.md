# Les Quatre Mondes · Application Symfony

Une seule application, une seule base de données, deux parcours :

- **« Je pars à l'aventure »** (parcours A, enfants) : le carnet vivant, sans compte.
- **« Je prépare ma visite »** (parcours B, adultes) : billets, activités, nuits, boutique, panier unique, commande.

Plus un **back-office** pour la gestionnaire du parc.

Stack : Symfony 7.4 LTS, PHP 8.2+, Doctrine, Twig, AssetMapper, EasyAdmin 4, Workflow, Mailer.

---

## Installation de A à Z

### 1. Les outils (une seule fois)

1. PHP 8.2 ou plus, avec les extensions `pdo_sqlite` (ou `pdo_mysql`), `intl`, `mbstring`, `ctype`, `iconv`. Vérifier : `php -v` et `php -m`.
2. Composer : https://getcomposer.org/download/ puis `composer -V`.
3. Symfony CLI : https://symfony.com/download puis `symfony check:requirements`.
4. Git.

### 2. Créer le projet

```bash
symfony new les-quatre-mondes --version=lts --webapp
cd les-quatre-mondes
composer require easycorp/easyadmin-bundle:^4.24 symfony/workflow
composer require --dev doctrine/doctrine-fixtures-bundle
```

### 3. Copier nos fichiers

Copiez le contenu de ce dossier **par-dessus** le projet (accepter de remplacer les fichiers existants) :

```
src/            entités, contrôleurs, services, back-office, fixtures
templates/      les deux thèmes Twig (Visite et Explorateur) et le back-office
config/         workflow.yaml, security.yaml, routes/easyadmin.yaml
assets/styles/  app.css (les tokens du design system)
```

### 4. La base de données

Pour développer, SQLite suffit (aucun serveur à installer). Créez `.env.local` à la racine :

```dotenv
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"
```

Avec MySQL ou MariaDB (serveur de l'IUT, hébergeur) :

```dotenv
DATABASE_URL="mysql://utilisateur:motdepasse@127.0.0.1:3306/q4m?serverVersion=8.0&charset=utf8mb4"
```

Puis :

```bash
php bin/console doctrine:database:create
php bin/console make:migration
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n
```

### 5. Lancer

```bash
symfony serve -d
```

Ouvrir https://127.0.0.1:8000

### Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | admin@les4mondes.fr | admin123 |
| Gestionnaire | gestion@les4mondes.fr | gestion123 |
| Visiteur (Karim) | karim@exemple.fr | visite123 |

---

## Ce qu'il faut montrer en démo

1. `/` : l'accueil, deux intentions, aucune question d'âge.
2. `/visite/billets?a=1&e=2` : le simulateur de prix de Karim (billets ou pass annuel), puis le choix du créneau.
3. `/panier` puis `/commande/recapitulatif` : le compte est créé seulement à ce moment, puis paiement simulé et confirmation.
4. `/aventure` : le carnet vivant. Changez un texte d'un monde dans le back-office, rechargez : il change.
5. `/admin` (gestion@les4mondes.fr) : tableau de bord du jour (maquette BO1), puis « Calendrier des créneaux » et « + Nouveaux créneaux » (maquette BO2).
6. `/aventure/animal/1` : la page ouverte par le QR code d'un enclos.
7. `/api/mondes` : les mêmes données en JSON.

---

## Pages du site (maquettes Figma « maquettage appli » et « merch »)

| Page | Adresse | Maquette |
|---|---|---|
| Les 4 mondes | `/visite` | Les 4 Mondes · Préparer votre visite |
| Un monde (adultes) | `/visite/monde/{slug}` | Aquarium, Ferme & montagne, Savane, Serre aux papillons |
| Nos animaux, fiche animal (adultes / enfants) | `/animaux`, `/animaux/{id}?vue=enfant` | — |
| Un monde (enfants) | `/aventure/mondes`, `/aventure/monde/{slug}` | V2 · Le monde de l'eau… |
| Billets | `/visite/billets` | Réservation de billets |
| Séjourner | `/visite/sejours` | Hôtels · Réserver un séjour |
| Panier | `/panier` | Panier |
| Mon compte | `/compte` | Mon compte |
| Boutique, fiche produit | `/boutique`, `/boutique/{id}` | Boutique · Gourde isotherme, Sweat à capuche |

Sur téléphone, la navigation passe dans une barre d'onglets à pictos en bas de l'écran (Accueil, Mondes, Réserver, Boutique, Panier). Les 4 pictos des mondes sont ceux du Figma (`templates/pictos/`), les pictos d'interface sont dans `templates/_picto.html.twig`.

Photos : à envoyer dans le back-office (fiche Monde : grande et petite photo ; fiche Produit : photo du lodge ou de l'article). Sans photo, les pages affichent un fond aux couleurs du monde avec son picto.

Contenus des maquettes (textes des pages mondes, noms et prix des lodges, articles de la boutique) : `php bin/console app:contenus:completer`. Cette commande ne remplace jamais un champ déjà rempli et ne supprime rien.

## Design system : ce qui vient de Figma

| Figma | Dans le site |
|---|---|
| Variables « Collection », modes **Light / Dark** | `assets/styles/app.css` section 1 : mêmes noms (`--creme`, `--foret`, `--orange`, `--monde-…`, `--aquarium-…`, `--plaine-…`, `--papillon-…`, `--savane-…`, `--e8`…`--e80`, `--rayon-…`) |
| Normal/Visite/… et Normal/Explorateur/… | classes `.mode-visite` et `.mode-explorateur` (fond, carte, CTA, tailles de cible et de bouton, rayons) |
| Styles de texte Titre/Exo, Textes/Exo, Info/MONTSERRAT, Franklin Gothic Heavy | `h1` = SECTION 44/50, `h2` = SOUS-SECTION 32/40, corps = COURANT, `.t-intro`, `.t-editorial`, `.t-rubrique`, `.t-micro`, `.t-meta`, boutons = BOUTONS/PRINCIPAL et SECONDAIRE |
| Grilles Desktop 1440 · 12 col., Tablette 768 · 8 col., Mobile 390 · 4 col., Base 8 px | `.conteneur` (marges 80 / 32 / 16) et `.grille-12` (12 / 8 / 4 colonnes, gouttières 24 / 24 / 16), espacements multiples de 8 |
| Logo final (page Logo) | `assets/images/logo-4mondes.svg` et `templates/_logo.svg.twig` (couleur `currentColor`) |

Mode sombre : il suit le réglage du téléphone ; le bouton ☾ / ☀ des en-têtes le force et s'en souvient (localStorage). Le back-office reste en clair.

## Les jeux du parcours Explorateur (`/aventure/jeux`)

| Jeu | Adresse | Principe | Ce que le gestionnaire règle (fiche Animal) |
|---|---|---|---|
| Qui fait ce bruit ? | `/aventure/jeux/bruit` | On écoute le cri, on touche la bonne photo | Fichier son (mp3…) ou cri écrit, lu par la voix du téléphone |
| D'où je viens ? | `/aventure/jeux/continent` | On choisit le continent de l'animal, puis on écoute son histoire | Continent, histoire |
| Chasse aux cartes | `/aventure/jeux/album` et `/scanner` | On scanne les QR codes cachés près des enclos et on remplit son album | Code de la carte, PV, pays, mange, super-pouvoir, rareté ; action « QR code de la carte » pour imprimer l'étiquette |
| Memory des papillons | `/aventure/jeux/memory` | Les papillons ne font pas de bruit : on retrouve les paires | Case « Dans le memory », couleur des ailes |

Photo de l'animal : envoyée depuis le back-office ; sans photo, les jeux affichent l'emoji sur la couleur de l'animal. Étoiles, prénom, animaux trouvés et cartes restent **dans le navigateur** (localStorage) : aucun compte enfant, aucune donnée personnelle envoyée au parc. Le scanner utilise la caméra quand le navigateur le permet (adresse en https ou 127.0.0.1) ; sinon l'enfant ouvre l'appareil photo de son téléphone ou tape le code écrit sous le QR code.

## Architecture

```
src/Entity/        Monde, Animal, Activite, Creneau, Produit, Commande, LigneCommande, User
src/Service/       Panier (session), ReglesReservation (toutes les contraintes), ReservationService (réservation sans surréservation, paiement, annulation)
src/Controller/    Accueil, Visite (parcours B), Aventure et Jeux (parcours A), Panier, Commande, Compte, Security, Api
src/Controller/Admin/  Dashboard EasyAdmin (BO1), calendrier et créneaux récurrents (BO2), CRUD
assets/styles/admin.css  couleurs et polices du back-office
templates/base_visite.html.twig        thème parcours B
templates/base_explorateur.html.twig   thème parcours A (classe .mode-explorateur)
templates/aventure/carnet.html.twig    l'expérience immersive
config/packages/workflow.yaml          cycle de vie d'une commande
```

### Modèle de données

- **Monde** a deux textes : `texteVisite` (adultes) et `consigne`/`lecon` (enfants). **Animal** aussi : `texteVisite` et `texteExplorateur`. Une seule donnée, deux affichages.
- **Activite** : tout ce qui se réserve (entrée du parc, nourrissage, atelier, nuit d'hôtel). Elle porte les conditions de réservation (âge minimum, encadrement, taille de groupe, délai). Elle a des **Creneau** (date, heure, capacité, places enfants, ouvert/fermé, places réservées).
- **Produit** : ce qui s'achète (billet, pass, nuit, activité, boutique), prix en centimes. S'il est lié à une activité, il faut choisir un créneau.
- **Commande** → **LigneCommande** : un panier unique. Une ligne avec un créneau est une réservation.
- **User** : comptes adultes et personnel. Les enfants n'ont jamais de compte.

## Règles de réservation (contraintes du sujet)

Un visiteur = 1 ou plusieurs personnes. Toutes les lignes d'un panier ou d'une commande sur un même créneau forment **un groupe**, et les règles sont vérifiées sur ce groupe, à deux moments : à l'ajout au panier (le visiteur est prévenu tout de suite) et à la validation de la commande (dans la transaction verrouillée : c'est celle qui fait foi). Tout est dans `src/Service/ReglesReservation.php`.

| Règle | Où le gestionnaire la règle | Message au visiteur |
|---|---|---|
| Capacité du créneau | Créneau › Capacité | « Il ne reste que 3 place(s)… » |
| Places enfants max. sur le créneau | Créneau › Places enfants max. (défaut sur l'activité) | « Il ne reste que 1 place(s) enfant… » |
| 1 adulte obligatoire pour N enfants | Activité › Conditions de réservation | « il faut au moins 2 adulte(s) pour 5 enfant(s) » |
| Taille max. d'un groupe | Activité › Personnes max. par réservation | « 4 personnes maximum par réservation » |
| Âge minimum | Activité › Âge minimum, et tranches d'âge des tarifs | affiché sur la carte de l'activité |
| Délai de réservation | Activité › Fermeture des réservations (heures avant) | « Les réservations… sont closes » |
| Créneau fermé (météo, soigneur absent) | Créneau › Ouvert à la réservation | « Le créneau… est fermé » |

**Gamme tarifaire et critères explicites.** Chaque produit porte sa tranche d'âge (`ageMin`, `ageMax`), affichée à côté du prix (« 3 à 12 ans », « 13 ans et plus », « moins de 3 ans »). Chaque produit dit aussi combien d'adultes et d'enfants il compte sur le créneau : le billet famille compte 4 places, dont 2 adultes et 2 enfants. Une activité a plusieurs tarifs (adulte, enfant) réservés ensemble sur le même créneau.

## Réponses aux questions techniques du client

**Comment évitez-vous de vendre plus de places qu'un créneau n'en contient ?**
`ReservationService::creerCommande()` travaille dans une transaction. Chaque créneau est relu avec un verrou (`SELECT ... FOR UPDATE`, `LockMode::PESSIMISTIC_WRITE`). Si deux personnes réservent en même temps, la seconde attend que la première ait fini, puis voit le bon nombre de places. Si une règle n'est plus respectée (places, places enfants, encadrement…), une `ReservationRefuseeException` annule tout. Le verrou fonctionne pleinement avec MySQL. SQLite verrouille toute la base à l'écriture, ce qui donne le même résultat en démo.

**Pourquoi le composant Workflow plutôt qu'un simple champ statut ?**
Les transitions autorisées sont déclarées une fois, dans `config/packages/workflow.yaml`. On ne peut pas payer une commande annulée ni annuler une commande déjà payée : `can()` et `apply()` le garantissent partout. Le schéma s'obtient avec `php bin/console workflow:dump commande`.

**Comment les deux parcours partagent-ils les données ?**
Les mêmes entités, deux gabarits Twig (`base_visite` et `base_explorateur`) qui changent les tokens CSS. Chaque animal a ses deux textes. Le carnet vivant reçoit les textes des mondes depuis la base (`AventureController`), et `/api/mondes` les expose en JSON.

**Pourquoi stockez-vous si peu de données sur les enfants ?**
Il n'y a pas de compte enfant. La progression du carnet reste dans le navigateur (localStorage). C'est la protection des mineurs prévue par le RGPD : pas de donnée, pas de risque.

**Pourquoi les prix sont-ils en centimes ?**
Pour éviter les erreurs d'arrondi des nombres à virgule. Chaque ligne de commande garde le prix du jour de l'achat : un changement de tarif ne modifie pas les commandes passées.

## Git

```bash
git init
git add .
git commit -m "Les Quatre Mondes : application Symfony"
git remote add origin https://gitpeda.fmeuzeret.mmi-troyes.fr/<votre-groupe>/les-quatre-mondes.git
git push -u origin main
```

Le `.gitignore` de Symfony exclut déjà `vendor/`, `var/`, `.env.local` et `public/assets/` : ne les ajoutez pas.

## Assets

Le projet utilise **AssetMapper** (pas Webpack Encore : on n'utilise pas les deux ensemble). En développement avec `php -S`, lancez `php bin/console asset-map:compile` après chaque modification du CSS.

## Mise en production

1. Chargez les données de démo **avant** de passer en prod (les fixtures sont une dépendance de dev) :
   ```bash
   php bin/console doctrine:migrations:migrate -n
   php bin/console doctrine:fixtures:load -n
   ```
2. `.env.local` du serveur :
   ```dotenv
   APP_ENV=prod
   APP_DEBUG=0
   APP_SECRET=une-longue-chaine-aleatoire
   DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"
   MAILER_DSN=null://null
   ```
3. Puis :
   ```bash
   composer install --no-dev --optimize-autoloader --classmap-authoritative
   php bin/console cache:clear
   php bin/console cache:warmup
   php bin/console asset-map:compile
   php bin/console doctrine:migrations:migrate --no-interaction
   ```
4. Le vhost (Apache ou Nginx) pointe sur `public/` uniquement, et le serveur web peut écrire dans `var/` (cache, logs et base SQLite).

## E-mails

En local, installez Mailpit et mettez `MAILER_DSN=smtp://localhost:1025` dans `.env.local` : les confirmations de commande y apparaissent. Si le mailer n'est pas configuré, la commande passe quand même.

## Points à compléter par l'équipe

- Les tarifs des nuits d'hôtel et la composition du pass Famille sont des exemples (`AppFixtures`) : à valider.
- Le niveau Expert et le mode hors connexion du carnet (personas Lina) sont des pistes pour les points bonus.
- La version allemande des pages pratiques (clientèle frontalière) : `composer require symfony/translation` puis des fichiers `translations/messages.de.yaml`.

## Mise à jour « photos du groupe + maquettes V2 » (décembre)

Nouveautés : entité **Observation** (4 points d'observation par monde, back-office « Observations des mondes »),
nouveaux champs de **Monde** (nom adulte, étiquette, photo des cartes, bulle, bouton, secret de la mascotte, étapes de mission)
et de **Produit** (galerie par coloris). Photos livrées dans `public/uploads/` (mondes, observations, animaux, produits)
et `assets/images/visite-heros*.jpg`. Mascottes dessinées : `templates/mascottes/*.svg.twig`.

Pages refaites d'après Figma : accueil (247:2655), carnet enfants `/aventure` (469:1055), pages mondes enfants avec pop-up
« Surprise · Mission » (469:1842), pages mondes adultes avec observations (317:4377), fiche boutique avec galerie.
L'ancien carnet à tampons est maintenant sur `/aventure/carnet`.

Mise à jour SANS rien effacer (pas de fixtures !) :

    cp var/data.db ~/sauvegarde-data.db
    php bin/console cache:clear
    php bin/console make:migration
    php bin/console doctrine:migrations:migrate -n
    php bin/console app:contenus:completer --figma
    rm -rf public/assets && php bin/console asset-map:compile

`--figma` remplace les textes des mondes par ceux de la maquette. Les photos et sons déjà envoyés dans le back-office
ne sont jamais remplacés : une photo livrée n'est posée que là où il n'y en a pas.

## Espace enfants regroupé (décembre, suite)
- Fonds animés (bulles, feuilles, savane, papillons) : `templates/_fond_anime.html.twig`, seulement sur les pages enfants, sur ordinateur.
- Animaux : `/animaux` = adultes seulement ; enfants : `/aventure/animaux` et `/aventure/animal/{id}`.
- Jeux enfants : Qui fait ce bruit ?, D'où je viens ?, Memory (album et scanner retirés ; les anciens QR codes mènent à la fiche de l'animal).
- Barrière parentale côté serveur (`ModeEnfantSubscriber`, `PorteParentController`) : une fois dans /aventure, toute page adulte demande le code parent du compte ou un calcul d'adulte.
- Compte de démo créé par `app:contenus:completer` : parent@4mondes.fr / Parent2026! · code parent 2468.
- Mascottes des affiches « Albums tout doux » (Tessa la tortue, Malo le bouquetin, Nino le léopard, Marilys le papillon) :
  `public/uploads/mascottes/*.webp`, champs Mascotte de la fiche Monde ; section « En vrai, je ressemble à ça ! » avec la photo du vrai animal.

## Espace enfants refait (croquis du groupe)
- `/aventure` : la carte des 4 mondes, 10 niveaux par monde, « Ma collection » et le tampon final au centre.
- `/aventure/monde/{slug}` : la mascotte qui raconte (toucher sa tête), les 10 niveaux, le puzzle du monde (1 morceau par niveau) et la carte de collection.
- `/aventure/monde/{slug}/niveau/{1-10}` : le jeu du niveau (temps limité, points maximum, 1 à 3 étoiles).
  Savane : bruit / pays · Ferme : bruit / qui mange quoi / la ferme a besoin de toi · Aquarium : profondeur (1-5) puis chemin (6-10) · Serre : memory (3×3 → 6×6) / attrape.
- Jeux : `assets/jeux/moteur.js` ; progression dans le navigateur : `assets/jeux/progression.js` (clé `q4m_aventure`).
- Supprimé : ancien carnet, pages animaux enfants, anciens jeux (`/jeux` et les anciens QR codes redirigent vers la carte).
