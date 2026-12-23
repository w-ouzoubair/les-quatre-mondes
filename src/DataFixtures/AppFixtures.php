<?php

namespace App\DataFixtures;

use App\Entity\Activite;
use App\Entity\Animal;
use App\Entity\Commande;
use App\Entity\Creneau;
use App\Entity\LigneCommande;
use App\Entity\Monde;
use App\Entity\Produit;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration : php bin/console doctrine:fixtures:load
 * Tarifs repris du dossier. Les prix des nuits d'hôtel sont des EXEMPLES à valider par l'équipe.
 */
class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher) {}

    public function load(ObjectManager $om): void
    {
        // ---------- Comptes ----------
        $comptes = [
            ['admin@les4mondes.fr', 'Admin', ['ROLE_ADMIN'], 'admin123'],
            ['gestion@les4mondes.fr', 'Claire', ['ROLE_GESTIONNAIRE'], 'gestion123'],
            ['karim@exemple.fr', 'Karim', [], 'visite123'],
        ];
        $users = [];
        foreach ($comptes as [$email, $prenom, $roles, $mdp]) {
            $u = (new User())->setEmail($email)->setPrenom($prenom)->setRoles($roles);
            $u->setPassword($this->hasher->hashPassword($u, $mdp));
            $om->persist($u);
            $users[$prenom] = $u;
        }

        // ---------- Les 4 mondes et leurs animaux ----------
        $donnees = [
            ['abysses', 'Les Abysses', '#1F4E79', 'Contempler', 'Descends au fond du grand bassin',
                "Une descente de la surface vers les profondeurs du grand bassin : requins, raies, tortues et poissons tropicaux. Bassin visible en intérieur toute l'année.",
                "Glisse ton doigt vers le haut pour descendre dans le grand bassin. Touche chaque animal que tu croises.",
                "Plus on descend, moins il y a de lumière. Chaque étage de l'océan a ses animaux.",
                [['Tortue verte', "Herbivore, elle remonte respirer à la surface.", "Je remonte respirer à la surface, puis je redescends manger des algues.", '11 h', true],
                 ['Poisson-clown', "Il vit en symbiose avec les anémones du récif.", "Je me cache dans une anémone. Ses piquants ne me font rien !", null, true],
                 ['Requin à pointes noires', "Visible dans la zone profonde du grand bassin.", "Je sens les odeurs de très loin dans l'eau.", '16 h', true]]],
            ['sentiers', 'Les Sentiers', '#46652B', 'Nourrir et guetter', 'Nourris la chèvre, guette la marmotte',
                "La ferme, où l'on peut nourrir les animaux avec les soigneurs, puis les pentes boisées où l'on observe la faune de montagne en silence.",
                "À la ferme, la chèvre a faim. Fais glisser le foin jusqu'à elle.",
                "La chèvre est un animal de la ferme : on peut la nourrir. La marmotte est sauvage : on la guette en silence.",
                [['Chèvre des Vosges', "Atelier ferme tous les jours à 10 h 30, sur réservation.", "Je mange du foin… et parfois les lacets !", '10 h 30', false],
                 ['Marmotte des Alpes', "Elle hiberne d'octobre à avril dans son terrier.", "Je siffle très fort pour prévenir ma famille d'un danger.", null, false],
                 ['Bouquetin', "Il se déplace sur les rochers les plus raides de l'enclos.", "Mes sabots m'accrochent aux rochers comme des ventouses.", null, false]]],
            ['plaine', 'La Grande Plaine', '#8A5410', 'Observer de loin', 'Approche le lion… mais pas trop !',
                "Le fond de vallée accueille éléphants, zèbres, gazelles, gorilles et lions. Bâtiment chauffé à grandes baies vitrées : animaux visibles toute l'année.",
                "Tes jumelles suivent ton doigt. Avance tout doucement et reste sur un animal pour bien l'observer.",
                "Un animal sauvage, on ne s'en approche pas. On l'observe de loin, calmement.",
                [['Éléphant d\'Afrique', "Nourrissage commenté à 11 h, sur réservation.", "Ma trompe a plus de 40 000 muscles !", '11 h', true],
                 ['Lion', "Il dort jusqu'à 20 heures par jour.", "Je dors presque toute la journée. Chut !", '15 h', false],
                 ['Zèbre', "Chaque zèbre a des rayures uniques.", "Mes rayures sont uniques, comme tes empreintes de doigts.", null, false]]],
            ['canopee', 'La Canopée', '#1E6B45', 'Chercher', 'Trouve le papillon-feuille caché',
                "Une serre tropicale chauffée où volent des centaines de papillons parmi les plantes et les petits oiseaux.",
                "Un papillon se cache parmi ces feuilles. Il ressemble à une feuille morte. Trouve-le !",
                "Le papillon-feuille se camoufle pour ne pas être mangé. Et chaque papillon a d'abord été une chenille.",
                [['Papillon-feuille', "Ailes fermées, il imite une feuille morte.", "Ailes fermées, je ressemble à une feuille morte. Ailes ouvertes, je suis bleu et orange !", null, true],
                 ['Morpho bleu', "Ses ailes reflètent la lumière en bleu métallique.", "Mes ailes ne sont pas bleues : c'est la lumière qui joue un tour à tes yeux !", null, true]]],
        ];
        $mondes = [];
        foreach ($donnees as $i => [$slug, $nom, $couleur, $verbe, $geste, $visite, $consigne, $lecon, $animaux]) {
            $m = (new Monde())->setSlug($slug)->setNom($nom)->setCouleur($couleur)->setVerbe($verbe)->setGeste($geste)
                ->setTexteVisite($visite)->setConsigne($consigne)->setLecon($lecon)->setOrdre($i);
            foreach ($animaux as [$an, $tv, $te, $nourr, $interieur]) {
                $m->addAnimal((new Animal())->setNom($an)->setTexteVisite($tv)->setTexteExplorateur($te)->setNourrissage($nourr)->setVisibleEnInterieur($interieur));
            }
            $om->persist($m);
            $mondes[$slug] = $m;
        }

        // ---------- Nouveaux animaux pour les jeux ----------
        $nouveaux = [
            ['Manchot du Cap', 'abysses', "Il nage sous l'eau à toute vitesse pour attraper les poissons.", "Je nage en costume noir et blanc, mais je ne vole pas !"],
            ['Vache vosgienne', 'sentiers', "Race locale à la robe pie noire, élevée dans les fermes des Vosges.", "Mon lait sert à faire le munster, le fromage des Vosges !"],
            ['Cerf élaphe', 'sentiers', "En automne, le brame du cerf résonne dans les pentes boisées.", "Chaque année, mes bois tombent… puis repoussent encore plus grands !"],
            ['Girafe', 'plaine', "Le plus grand animal terrestre, jusqu'à 5,5 m.", "Ma langue est bleue et mesure 50 cm !"],
            ['Gorille', 'plaine', "Le plus grand des singes, il vit en famille autour d'un mâle dos argenté.", "Je tape sur ma poitrine pour dire « c'est moi le chef » !"],
            ['Ara bleu', 'canopee', "Perroquet d'Amérique du Sud aux plumes bleues et jaunes.", "Mon bec est si fort que je casse les noix les plus dures !"],
            ['Monarque', 'canopee', "Papillon migrateur : il parcourt des milliers de kilomètres.", "Je voyage plus de 4 000 km sans GPS !"],
            ['Machaon', 'canopee', "L'un des plus grands papillons d'Europe, jaune rayé de noir.", "Mes ailes ont de petites queues, comme une hirondelle !"],
            ['Papillon hibou', 'canopee', "Ses ailes portent deux grands yeux, comme ceux d'un hibou.", "J'ai des faux yeux dessinés sur mes ailes pour faire peur !"],
            ['Citron', 'canopee', "Papillon jaune-vert qui imite une feuille.", "Je suis le premier papillon à voler au printemps !"],
        ];
        foreach ($nouveaux as [$nom, $slug, $tv, $te]) {
            $mondes[$slug]->addAnimal((new Animal())->setNom($nom)->setTexteVisite($tv)->setTexteExplorateur($te));
        }

        // Fiches de jeu : [emoji, couleur, cri, continent, histoire, memory, PV, gabarit, pays, mange, pouvoir, force, effet, faiblesse, rareté]
        $jeux = [
            'Tortue verte' => ['🐢', '#3E8E5E', null, null, "Je nage dans tous les océans chauds. Je peux vivre plus de 80 ans ! Je remonte respirer à la surface, puis je redescends brouter les algues.", false, 90, '1 m · 150 kg', 'Océans chauds', 'Algues', 'Carapace bouclier', 20, 'Bloque une attaque', 'Sacs plastique', 2],
            'Poisson-clown' => ['🐠', '#F07A22', null, 'oceanie', "Je viens de la Grande Barrière de corail, en Océanie. Je vis caché dans une anémone : ses piquants ne me font rien !", false, 30, '10 cm · 250 g', 'Australie', 'Plancton', 'Cachette urticante', 10, 'Se cache dans l\'anémone', 'Eau trop chaude', 1],
            'Requin à pointes noires' => ['🦈', '#4A6F8A', null, 'asie', "Je viens des mers chaudes d'Asie. Je sens une goutte de sang dans l'eau à des centaines de mètres !", false, 100, '1,6 m · 25 kg', 'Indonésie', 'Poissons', 'Flair marin', 40, 'Trouve sa proie de loin', 'Pêche', 3],
            'Manchot du Cap' => ['🐧', '#2B3440', 'Hi-haaan !', 'afrique', "Je suis un oiseau qui ne vole pas, mais je nage très vite ! Je vis en Afrique, au bord de l'océan. Mon cri ressemble à celui d'un âne.", false, 60, '60 cm · 3 kg', 'Afrique du Sud, Namibie', 'Sardines, anchois, calamars', 'Plongeon éclair', 30, 'Fonce sous l\'eau à 20 km/h pour attraper son repas', 'Eau trop chaude', 3],
            'Chèvre des Vosges' => ['🐐', '#8C6A4A', 'Mêêêêh !', 'europe', "Je vis dans les fermes des Vosges, en Europe. Je grimpe partout et je goûte à tout… même aux lacets !", false, 50, '70 cm · 50 kg', 'France', 'Foin, herbe', 'Coup de tête', 20, 'Pousse avec ses cornes', 'Pluie', 1],
            'Vache vosgienne' => ['🐄', '#3A3A3A', 'Meuuuh !', 'europe', "Je suis une vache des Vosges, en Europe. Avec mon lait, on fabrique le munster !", false, 120, '1,4 m · 600 kg', 'France', 'Herbe, foin', 'Meuglement', 20, 'Appelle tout le troupeau', 'Les mouches', 1],
            'Marmotte des Alpes' => ['🐿️', '#A0784E', 'Fiiiiiit !', 'europe', "Je vis dans les montagnes d'Europe. Quand je vois un danger, je siffle très fort pour prévenir ma famille !", false, 40, '50 cm · 5 kg', 'Alpes', 'Herbes, fleurs', 'Sifflet d\'alarme', 20, 'Toute la famille se cache', 'L\'aigle', 2],
            'Bouquetin' => ['🐐', '#7A6650', null, 'europe', "Je vis en Europe, sur les rochers les plus raides des montagnes. Mes sabots m'accrochent comme des ventouses !", false, 80, '90 cm · 100 kg', 'Alpes', 'Herbes, lichens', 'Escalade', 30, 'Grimpe sur les falaises', 'Le loup', 2],
            'Cerf élaphe' => ['🦌', '#8A5A2E', 'Brrrââââ !', 'europe', "Je vis dans les forêts d'Europe. En automne, je brame très fort pour impressionner les autres cerfs !", false, 110, '1,3 m · 200 kg', 'France', 'Herbes, feuilles, glands', 'Brame', 30, 'Fait trembler la forêt', 'Les chasseurs', 2],
            'Éléphant d\'Afrique' => ['🐘', '#8D8D8D', 'Pouuuuuh !', 'afrique', "Je viens d'Afrique. Je suis l'animal le plus lourd sur terre, et ma trompe a plus de 40 000 muscles !", false, 200, '3,5 m · 6 t', 'Kenya, Tanzanie', 'Herbes, fruits, écorce', 'Trompe géante', 50, 'Arrose tout le monde', 'Les braconniers', 3],
            'Lion' => ['🦁', '#C8892E', 'Rooooaaarr !', 'afrique', "Je viens d'Afrique. Mon rugissement s'entend jusqu'à 8 km ! Je dors presque 20 heures par jour.", false, 150, '1,2 m · 190 kg', 'Tanzanie, Kenya', 'Zèbres, gazelles', 'Rugissement', 50, 'S\'entend à 8 km', 'La chaleur de midi', 3],
            'Zèbre' => ['🦓', '#2F2F2F', 'Ouah-ouah-hiii !', 'afrique', "Je viens d'Afrique. Mes rayures sont uniques, comme tes empreintes de doigts. Et mon cri ressemble à un aboiement !", false, 90, '1,4 m · 350 kg', 'Kenya, Botswana', 'Herbes', 'Ruade', 40, 'Donne de grands coups de sabot', 'Le lion', 1],
            'Girafe' => ['🦒', '#D19A45', null, 'afrique', "Je suis l'animal le plus grand du monde : jusqu'à 5 mètres ! Avec mon long cou, je mange les feuilles tout en haut des arbres. Ma langue est bleue et mesure 50 cm.", false, 110, '5 m · 1 t', 'Kenya, Namibie', 'Feuilles d\'acacia', 'Long cou', 30, 'Attrape les feuilles les plus hautes', 'Boire (elle doit écarter les pattes)', 2],
            'Gorille' => ['🦍', '#3B3B3B', 'Hou-hou-hou-hou !', 'afrique', "Je viens des forêts d'Afrique. Je tape sur ma poitrine pour impressionner. Je suis très fort mais je mange surtout des feuilles !", false, 160, '1,7 m · 180 kg', 'Congo, Gabon', 'Feuilles, fruits', 'Tambour', 40, 'Tape sur sa poitrine', 'La forêt qui disparaît', 3],
            'Ara bleu' => ['🦜', '#2C7BC4', 'Craaaa craaaa !', 'amerique', "Je viens des forêts d'Amérique du Sud. Mon bec est si fort que je casse les noix les plus dures !", false, 50, '85 cm · 1 kg', 'Brésil', 'Noix, graines, fruits', 'Bec casse-noix', 30, 'Ouvre toutes les coquilles', 'Les cages', 2],
            'Papillon-feuille' => ['🦋', '#8B5A2B', null, 'asie', "Je viens des forêts d'Asie. Ailes fermées, je ressemble à une feuille morte. Ailes ouvertes, je suis bleu et orange !", true, 20, '10 cm · 1 g', 'Inde', 'Fruits pourris', 'Camouflage', 20, 'Disparaît parmi les feuilles', 'Les oiseaux', 2],
            'Morpho bleu' => ['🦋', '#2B6FE0', null, 'amerique', "Je viens d'Amérique du Sud. Mes ailes ne sont pas bleues : c'est la lumière qui joue un tour à tes yeux !", true, 20, '15 cm · 1 g', 'Costa Rica', 'Jus de fruits', 'Éclair bleu', 20, 'Éblouit ses ennemis', 'La pluie', 2],
            'Monarque' => ['🦋', '#E8741C', null, 'amerique', "Je viens d'Amérique du Nord. Chaque automne, je voyage plus de 4 000 km jusqu'au Mexique !", true, 20, '10 cm · 0,5 g', 'Mexique, Canada', 'Nectar', 'Grand voyage', 20, 'Vole 4 000 km', 'Le froid', 3],
            'Machaon' => ['🦋', '#F2CF3C', null, 'europe', "Je vis en Europe, peut-être même dans ton jardin ! Mes ailes ont de petites queues, comme une hirondelle.", true, 20, '8 cm · 0,5 g', 'France', 'Nectar', 'Queue d\'hirondelle', 10, 'Trompe les oiseaux', 'Les pesticides', 1],
            'Papillon hibou' => ['🦋', '#7B5A9C', null, 'amerique', "Je viens d'Amérique du Sud. Sur mes ailes, deux grands yeux font croire que je suis un hibou !", true, 20, '13 cm · 1 g', 'Colombie', 'Fruits mûrs', 'Faux yeux', 20, 'Fait peur aux lézards', 'Les fourmis', 2],
            'Citron' => ['🦋', '#C9D93A', null, 'europe', "Je vis en Europe. Je suis le premier papillon à voler au printemps, couleur citron !", true, 20, '6 cm · 0,3 g', 'France', 'Nectar', 'Réveil du printemps', 10, 'Vole dès le premier soleil', 'Le froid', 1],
        ];
        $n = 0;
        foreach ($mondes as $m) {
            foreach ($m->getAnimaux() as $animal) {
                if (!isset($jeux[$animal->getNom()])) {
                    continue;
                }
                [$emoji, $couleur, $cri, $continent, $histoire, $memory, $pv, $gabarit, $pays, $mange, $pouvoir, $force, $effet, $faiblesse, $rarete] = $jeux[$animal->getNom()];
                $code = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $animal->getNom())), 0, 6)).'-'.str_pad((string) ++$n, 2, '0', STR_PAD_LEFT);
                $animal->setEmoji($emoji)->setCouleur($couleur)->setCri($cri)->setContinent($continent)->setHistoire($histoire)
                    ->setDansLeMemory($memory)->setCodeCarte($code)->setPointsDeVie($pv)->setGabarit($gabarit)->setPays($pays)
                    ->setMange($mange)->setPouvoir($pouvoir)->setForcePouvoir($force)->setPouvoirDescription($effet)
                    ->setFaiblesse($faiblesse)->setRarete($rarete)
                    ->setFeminin(in_array($animal->getNom(), ['Tortue verte', 'Chèvre des Vosges', 'Vache vosgienne', 'Marmotte des Alpes', 'Girafe'], true));
            }
        }

        // ---------- Activités (tout ce qui se réserve) ----------
        $mk = function (string $nom, string $type, int $cap, ?Monde $monde = null, ?string $desc = null) use ($om) {
            $a = (new Activite())->setNom($nom)->setType($type)->setCapaciteParDefaut($cap)->setMonde($monde)->setDescription($desc);
            $om->persist($a);
            return $a;
        };
        $entree = $mk('Entrée du parc', Activite::TYPE_ENTREE, 300, null, 'Accès aux quatre mondes.')
            ->setEnfantsParAdulte(6)
            ->setConditions('Les enfants de moins de 13 ans visitent le parc accompagnés d\'un adulte. Billets non remboursables, modifiables jusqu\'à la veille.');
        $elephants = $mk('Nourrissage des éléphants', Activite::TYPE_ANIMATION, 20, $mondes['plaine'],
            'Donnez les fruits aux éléphants avec un soigneur, derrière la barrière de sécurité.')
            ->setAgeMinimum(6)->setEnfantsParAdulte(4)->setMaxPersonnesParReservation(8)->setFermetureHeuresAvant(1)->setMaxEnfantsParDefaut(12);
        $plongee = $mk('Plongée-observation aux Abysses', Activite::TYPE_ANIMATION, 10, $mondes['abysses'],
            'Masque et tuba dans le bassin d\'observation, encadré par un moniteur diplômé.')
            ->setAgeMinimum(8)->setEnfantsParAdulte(1)->setMaxPersonnesParReservation(4)->setFermetureHeuresAvant(24)->setMaxEnfantsParDefaut(4)
            ->setConditions('Savoir nager. Maillot de bain obligatoire. Contre-indiqué en cas de problème cardiaque.');
        $ferme = $mk('Atelier ferme', Activite::TYPE_ANIMATION, 16, $mondes['sentiers'],
            'Brosser, nourrir et soigner les chèvres et les lapins de la ferme.')
            ->setAgeMinimum(3)->setEnfantsParAdulte(3)->setMaxPersonnesParReservation(6)->setMaxEnfantsParDefaut(10);
        $lodges = [
            'Lodge des Abysses' => [$mk('Nuit au Lodge des Abysses', Activite::TYPE_NUIT, 12, $mondes['abysses']), 22900],
            'Cabane des Sentiers' => [$mk('Nuit à la Cabane des Sentiers', Activite::TYPE_NUIT, 10, $mondes['sentiers']), 13900],
            'Camp de la Plaine' => [$mk('Nuit au Camp de la Plaine', Activite::TYPE_NUIT, 14, $mondes['plaine']), 17900],
            'Pavillon de la Canopée' => [$mk('Nuit au Pavillon de la Canopée', Activite::TYPE_NUIT, 8, $mondes['canopee']), 24900],
        ];

        // ---------- Créneaux sur les 45 prochains jours ----------
        $auj = new \DateTimeImmutable('today');
        $creneauxDuJour = [];
        for ($j = 0; $j < 45; $j++) {
            $d = $auj->modify("+$j day");
            $faire = function (Activite $a, string $lib, string $h1, string $h2, int $cap, bool $lendemain = false) use ($om, $d, $j, &$creneauxDuJour) {
                [$a1, $b1] = array_map('intval', explode(':', $h1));
                [$a2, $b2] = array_map('intval', explode(':', $h2));
                $fin = $d->setTime($a2, $b2);
                $c = (new Creneau())->setActivite($a)->setLibelle($lib)->setDebut($d->setTime($a1, $b1))
                    ->setFin($lendemain ? $fin->modify('+1 day') : $fin)->setCapacite($cap)->setMaxEnfants($a->getMaxEnfantsParDefaut());
                $om->persist($c);
                if ($j === 0) { $creneauxDuJour[$a->getNom().' '.$lib] = $c; }
                return $c;
            };
            $faire($entree, 'Matin', '09:30', '13:00', 300);
            $faire($entree, 'Après-midi', '13:00', '18:00', 300);
            $faire($entree, 'Journée entière', '09:30', '18:00', 400);
            $faire($elephants, '11 h', '11:00', '11:30', 20);
            $faire($plongee, '14 h', '14:00', '14:45', 10);
            $faire($ferme, '10 h 30', '10:30', '11:15', 16);
            foreach ($lodges as [$act]) {
                $faire($act, 'Nuit', '17:00', '11:00', $act->getCapaciteParDefaut(), true);
            }
        }

        // ---------- Produits ----------
        // [nom, type, prix en centimes, activité, places, adultes, enfants, âge min, âge max, description, ordre]
        $p = function (string $nom, string $type, int $prix, ?Activite $a, int $places, int $adultes, int $enfants, ?int $ageMin, ?int $ageMax, ?string $desc, int $ordre) use ($om) {
            $x = (new Produit())->setNom($nom)->setType($type)->setPrix($prix)->setActivite($a)
                ->setPlacesParUnite($places)->setAdultesParUnite($adultes)->setEnfantsParUnite($enfants)
                ->setAgeMin($ageMin)->setAgeMax($ageMax)->setDescription($desc)->setOrdre($ordre);
            $om->persist($x);
            return $x;
        };
        // Gamme tarifaire de l'entrée : le critère est l'âge, affiché à côté de chaque prix.
        $adulte = $p('Billet adulte', 'billet', 2400, $entree, 1, 1, 0, 13, null, null, 1);
        $enfant = $p('Billet enfant', 'billet', 1700, $entree, 1, 0, 1, 3, 12, null, 2);
        $p('Billet moins de 3 ans', 'billet', 0, $entree, 1, 0, 1, 0, 2, 'Gratuit, mais à réserver : il compte dans les places du créneau.', 3);
        $p('Billet famille 2 + 2', 'billet', 7500, $entree, 4, 2, 2, null, null, '2 adultes et 2 enfants de 3 à 12 ans : 7 € d\'économie.', 4);
        $p('Pass annuel Solo', 'pass', 5900, null, 1, 0, 0, null, null, 'Une personne, accès illimité pendant un an.', 10);
        $p('Pass annuel Duo', 'pass', 9900, null, 1, 0, 0, null, null, 'Deux personnes nommées.', 11);
        $p('Pass annuel Famille', 'pass', 16900, null, 1, 0, 0, null, null, '2 adultes et jusqu\'à 3 enfants de 3 à 12 ans, accès illimité pendant un an.', 12);
        $o = 20;
        foreach ($lodges as $hotel => [$act, $prix]) {
            // Une chambre = 1 place du créneau « Nuit » ; ni adulte ni enfant compté.
            $p('Nuit · '.$hotel, 'sejour', $prix, $act, 1, 0, 0, null, null, 'Une chambre jusqu\'à 4 personnes, billets 2 jours inclus. Tarif d\'exemple à valider.', $o++);
        }
        // Activités : un tarif adulte et un tarif enfant, les règles sont sur l'activité.
        $p('Adulte', 'activite', 900, $elephants, 1, 1, 0, 13, null, null, 30);
        $p('Enfant', 'activite', 600, $elephants, 1, 0, 1, 6, 12, null, 31);
        $p('Adulte', 'activite', 1500, $plongee, 1, 1, 0, 13, null, null, 32);
        $p('Enfant', 'activite', 1200, $plongee, 1, 0, 1, 8, 12, null, 33);
        $p('Adulte accompagnateur', 'activite', 300, $ferme, 1, 1, 0, 13, null, null, 34);
        $p('Enfant', 'activite', 600, $ferme, 1, 0, 1, 3, 12, null, 35);
        $p('Peluche écureuil', 'boutique', 1490, null, 1, 0, 0, null, null, null, 40);
        $p('Carnet d\'explorateur papier', 'boutique', 690, null, 1, 0, 0, null, null, null, 41);
        $p('Parrainage d\'un animal', 'boutique', 3000, null, 1, 0, 0, null, null, 'Un an de parrainage, reversé à la conservation.', 42);

        // ---------- Une commande payée aujourd'hui (pour le tableau de bord) ----------
        $matin = $creneauxDuJour['Entrée du parc Matin'];
        $cmd = (new Commande())->setClient($users['Karim']);
        $cmd->addLigne((new LigneCommande())->setProduit($adulte)->setCreneau($matin)->setQuantite(1));
        $cmd->addLigne((new LigneCommande())->setProduit($enfant)->setCreneau($matin)->setQuantite(2));
        $cmd->setStatut('payee')->setPayeeLe(new \DateTimeImmutable());
        $matin->setPlacesReservees(3)->setEnfantsReserves(2);
        $om->persist($cmd);

        // Trois commandes en attente de paiement : la liste « Commandes à traiter » du tableau de bord
        $apres = $creneauxDuJour['Entrée du parc Après-midi'];
        foreach ([['Lucie', 'lucie@exemple.fr', 2, 1], ['Thomas', 'thomas@exemple.fr', 1, 0], ['Sofia', 'sofia@exemple.fr', 2, 3]] as [$prenom, $email, $nA, $nE]) {
            $u = (new User())->setEmail($email)->setPrenom($prenom);
            $u->setPassword($this->hasher->hashPassword($u, 'visite123'));
            $om->persist($u);
            $cmd = (new Commande())->setClient($u);
            $cmd->addLigne((new LigneCommande())->setProduit($adulte)->setCreneau($apres)->setQuantite($nA));
            if ($nE) { $cmd->addLigne((new LigneCommande())->setProduit($enfant)->setCreneau($apres)->setQuantite($nE)); }
            $apres->setPlacesReservees($apres->getPlacesReservees() + $nA + $nE)->setEnfantsReserves($apres->getEnfantsReserves() + $nE);
            $om->persist($cmd);
        }

        // Quelques créneaux presque pleins aujourd'hui
        $creneauxDuJour['Nourrissage des éléphants 11 h']->setPlacesReservees(18)->setEnfantsReserves(10);
        $creneauxDuJour['Plongée-observation aux Abysses 14 h']->setPlacesReservees(9)->setEnfantsReserves(3);
        $creneauxDuJour['Atelier ferme 10 h 30']->setPlacesReservees(14)->setEnfantsReserves(9);

        $om->flush();
    }
}
