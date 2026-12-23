<?php

namespace App\Command;

use App\Entity\Observation;
use App\Entity\Produit;
use App\Entity\User;
use App\Repository\AnimalRepository;
use App\Repository\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Repository\MondeRepository;
use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Remplit les nouveaux contenus des maquettes (pages mondes, lodges, boutique) SANS rien effacer :
 * - un champ déjà rempli (par exemple dans le back-office) n'est jamais remplacé ;
 * - un produit qui existe déjà (même nom) n'est pas recréé ;
 * - photos, sons, commandes et comptes ne sont pas touchés.
 * On peut donc la relancer sans risque :  php bin/console app:contenus:completer
 */
#[AsCommand(name: 'app:contenus:completer', description: 'Ajoute les textes des mondes, les lodges et la boutique des maquettes, sans rien effacer.')]
class CompleterContenusCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private MondeRepository $mondes, private ProduitRepository $produits, private AnimalRepository $animaux, private UserRepository $users, private UserPasswordHasherInterface $hasher)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('figma', null, InputOption::VALUE_NONE, 'Remplace aussi les TEXTES des mondes par ceux de la maquette Figma (les photos envoyées ne sont jamais touchées).');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $figma = (bool) $input->getOption('figma');
        $n = 0;
        // Petit outil : remplit un champ s'il est vide (ou toujours, pour un texte, avec --figma).
        $mettre = function (object $o, string $champ, mixed $valeur, bool $texte = true) use ($figma, &$n): void {
            $actuel = $o->{'get'.ucfirst($champ)}();
            if ($actuel === null || $actuel === '' || ($texte && $figma && $actuel !== $valeur)) {
                $o->{'set'.ucfirst($champ)}($valeur);
                $n++;
            }
        };
        $fichierExiste = fn (string $dossier, string $f) => is_file(__DIR__.'/../../public/uploads/'.$dossier.'/'.$f);

        // ---------- Maquettes V2 : noms, mascottes, missions, photos et observations ----------
        $v2 = [
            'abysses' => ['Aquarium', 'Aquarium', 'Le monde de l\'eau',
                "Passe sous l'eau dans le grand tunnel. Lève les yeux : une raie ou un requin pourrait passer juste au-dessus de ta tête !",
                'Repère la tortue', 'Bloup, bloup !', 'Éclate la bulle', "Même sous l'eau, je dois remonter respirer à la surface !",
                "Retrouve la tortue dans le grand bassin.\nFais une pause au coin lecture, sous le tunnel.\nAjoute le tampon « Plongeur » à ton carnet.", 'Plongeur',
                "Tunnels sous-marins, bassins géants et lagons tropicaux : l'Aquarium vous fait passer de la surface aux profondeurs, à la rencontre de plus de 200 espèces.",
                "Nourrissage commenté à 11 h et 16 h\nParcours couvert, idéal par tous les temps\nDurée conseillée : 1 h 30", 'Les manchots du Cap peuvent nager jusqu\'à 20 km/h.',
                [['Raies & requins', 'Bassin principal', 'Sous l\'eau', 'raies-requins.jpg'], ['Manchots du Cap', 'Zone 2', 'Va voir les manchots', 'manchots-du-cap.jpg'],
                 ['Le grand tunnel', 'Au fil du sentier', 'Regarde au-dessus de toi', 'le-grand-tunnel.jpg'], ['Lagon tropical', 'Fin du parcours', 'À la fin du parcours', 'lagon-tropical.jpg']]],
            'sentiers' => ['Ferme & montagne', 'Ferme', 'La ferme des montagnes',
                "Suis le chemin entre les prés et les bois. Ouvre grand les yeux : tu pourrais apercevoir des chèvres, des cerfs et des biches.",
                'Compte les biches', 'Coucou, par ici !', 'Attrape la feuille', "Les taches claires sur mon dos m'aident à me cacher dans les herbes.",
                "Compte les biches dans la clairière.\nVa voir les chevreaux à la mini-ferme.\nAjoute le tampon « Berger » à ton carnet.", 'Berger',
                "Cerfs, chèvres des montagnes et animaux de la ferme vivent ici en semi-liberté, dans de grands espaces ouverts entre prairies et forêts.",
                "Sentier panoramique de 2 km\nAtelier fromage le week-end\nDurée conseillée : 2 h", 'Un chevreau sait marcher quelques minutes après sa naissance.',
                [['Ânes & chèvres', 'Clairière', 'Dans la clairière', 'anes-chevres.jpg'], ['Chalet d\'alpage', 'Alpage', 'Tout en haut, à l\'alpage', 'chalet-dalpage.jpg'],
                 ['Cerfs & biches', 'Bergerie', 'Près de la bergerie', 'cerfs-biches.jpg'], ['Marmottes', 'Mini-ferme', 'À la mini-ferme', 'marmottes.jpg']]],
            'plaine' => ['Savane', 'Savane', 'La grande savane',
                "Cherche les rayures des zèbres et les taches des girafes. Près des rochers et de l'eau, d'autres animaux t'attendent.",
                'Suis les empreintes', 'Salut, là-haut !', 'Suis la trace', "Même avec mon très long cou, je n'ai que sept vertèbres cervicales, comme toi !",
                "Mesure-toi à la girafe : jusqu'où arrives-tu ?\nSuis le jeu de piste des empreintes.\nAjoute le tampon « Safari » à ton carnet.", 'Safari',
                "Girafes, éléphants et zèbres partagent une plaine immense, avec cascades et rochers. Une immersion au plus près des grands animaux d'Afrique.",
                "Passerelle d'observation à 6 m\nRencontre avec les soigneurs à 14 h\nDurée conseillée : 2 h", 'La langue d\'une girafe mesure presque 50 cm !',
                [['Paresseux', 'Grande plaine', 'Dans la grande plaine', 'paresseux.jpg'], ['Suricates', 'Cascade', 'Près de la cascade', 'suricates.jpg'],
                 ['Zèbres', 'Point d\'eau', 'Au bord de l\'eau', 'zebres.jpg'], ['Lions', 'Rocher des lions', 'Sur le rocher', 'lions.jpg']]],
            'canopee' => ['Serre aux papillons', 'Serre', 'Le jardin des papillons',
                "Entre dans la serre : il y fait chaud et les papillons volent autour des fleurs. Arriveras-tu à en repérer un bleu ?",
                'Trouve un papillon bleu', 'Flap, flap, salut !', 'Touche le pétale', "Je peux goûter avec mes pattes ! C'est pratique quand je me pose sur une fleur.",
                "Ouvre l'œil et trouve un papillon bleu.\nObserve une chrysalide à la loupe.\nAjoute le tampon « Papillon » à ton carnet.", 'Papillon',
                "Sous une serre tropicale chaude et humide, des centaines de papillons volent librement entre orchidées, cascades et plantes géantes.",
                "Serre chauffée à 26 °C toute l'année\nÉclosoir visible en direct\nDurée conseillée : 45 min", 'Les papillons goûtent avec leurs pattes.',
                [['Monarque', 'Allée des fleurs', 'Parmi les fleurs', 'monarque.jpg'], ['Fleurs mellifères', 'Éclosoir', 'Le régal des papillons', 'fleurs-melliferes.jpg'],
                 ['Allée tropicale', 'Bassin', 'Près du bassin', 'allee-tropicale.jpg'], ['L\'éclosoir', 'Canopée', 'Là où naissent les papillons', 'leclosoir.jpg']]],
        ];
        foreach ($v2 as $slug => [$nomVisite, $etiquette, $nomEnfant, $consigne, $defi, $bulle, $bouton, $secret, $etapes, $tampon, $accroche, $infos, $fait, $obs]) {
            $m = $this->mondes->findOneBy(['slug' => $slug]);
            if (!$m) {
                continue;
            }
            $mettre($m, 'nomVisite', $nomVisite);
            $mettre($m, 'etiquette', $etiquette);
            $mettre($m, 'nomEnfant', $nomEnfant);
            $mettre($m, 'bulle', $bulle);
            $mettre($m, 'boutonBulle', $bouton);
            $mettre($m, 'secretMascotte', $secret);
            $mettre($m, 'etapesMission', $etapes);
            $mettre($m, 'tampon', $tampon);
            $mettre($m, 'accroche', $accroche);
            $mettre($m, 'infosPratiques', $infos);
            $mettre($m, 'faitEtonnant', $fait);
            if ($figma) {
                $mettre($m, 'consigne', $consigne);
                $mettre($m, 'geste', $defi);
            }
            // Photos livrées avec le site (public/uploads/mondes) : seulement si aucune photo n'a été envoyée.
            foreach (['photo' => '-panorama.jpg', 'photoSecondaire' => '-detail.jpg', 'photoCarte' => '-carte.jpg'] as $champ => $suffixe) {
                if ($fichierExiste('mondes', $slug.$suffixe)) {
                    $mettre($m, $champ, $slug.$suffixe, false);
                }
            }
            if ($m->getObservations()->isEmpty()) {
                foreach ($obs as $i => [$titre, $repere, $enfant, $photo]) {
                    $m->addObservation((new Observation())->setTitre($titre)->setRepere($repere)->setTexteEnfant($enfant)
                        ->setPhoto($fichierExiste('observations', $photo) ? $photo : null)->setOrdre($i + 1));
                    $n++;
                }
            }
        }

        // Mascottes des affiches « Albums tout doux » (Figma, page affiches).
        foreach (['abysses' => ['Tessa la tortue', 'Viens nager avec moi !'], 'sentiers' => ['Malo le bouquetin', 'Viens grimper avec moi !'],
                  'plaine' => ['Nino le léopard', 'Viens compter mes taches !'], 'canopee' => ['Marilys le papillon', 'Viens virevolter avec moi !']] as $slug => [$nomM, $inv]) {
            if (!$m = $this->mondes->findOneBy(['slug' => $slug])) {
                continue;
            }
            $mettre($m, 'mascotteNom', $nomM);
            $mettre($m, 'mascotteInvitation', $inv);
            if ($fichierExiste('mascottes', $slug.'.webp')) {
                $mettre($m, 'mascotteImage', $slug.'.webp', false);
            }
        }

        // Photos des animaux livrées avec le site, seulement pour un animal qui n'en a pas encore.
        foreach (['Manchot' => 'manchot-du-cap.jpg', 'Lion' => 'lion.jpg', 'Zèbre' => 'zebre.jpg', 'Monarque' => 'monarque.jpg',
                  'Marmotte' => 'marmotte.jpg', 'Cerf' => 'cerf.jpg', 'Chèvre' => 'chevre.jpg'] as $debut => $fichier) {
            foreach ($this->animaux->findAll() as $a) {
                if (!$a->getPhoto() && str_starts_with($a->getNom(), $debut) && $fichierExiste('animaux', $fichier)) {
                    $a->setPhoto($fichier);
                    $n++;
                }
            }
        }

        // ---------- Pages mondes ----------
        $textes = [
            'abysses' => ['Le monde de l\'eau', "Tunnels sous-marins, bassins géants et lagons tropicaux : l'Aquarium vous fait passer de la surface aux profondeurs, à la rencontre de plus de 200 espèces.",
                "Nourrissage commenté à 11 h et 16 h\nParcours couvert, idéal par tous les temps\nDurée conseillée : 1 h 30", 'Les manchots du Cap peuvent nager jusqu\'à 20 km/h.', 'Plongeur'],
            'sentiers' => ['La ferme des montagnes', "Cerfs, chèvres et ferme vosgienne : on nourrit les animaux de la ferme avec les soigneurs, puis on guette la faune de montagne sur les pentes boisées.",
                "Atelier ferme tous les jours à 10 h 30\nSentier en pente douce, accessible en poussette\nDurée conseillée : 1 h", 'La marmotte siffle très fort pour prévenir sa famille d\'un danger.', 'Berger'],
            'plaine' => ['La grande savane', "Girafes, éléphants et grande plaine : un bâtiment chauffé à grandes baies vitrées pour observer les animaux d'Afrique toute l'année.",
                "Nourrissage des éléphants à 11 h\nBaies vitrées chauffées en hiver\nDurée conseillée : 1 h 30", 'La langue de la girafe est bleue et mesure 50 cm.', 'Safari'],
            'canopee' => ['Le jardin des papillons', "Serre tropicale et papillons en liberté : des centaines d'ailes colorées parmi les plantes, à 26 °C toute l'année.",
                "Serre chauffée à 26 °C toute l'année\nPapillons en liberté : on regarde sans toucher\nDurée conseillée : 45 min", 'Le monarque parcourt plus de 4 000 km chaque automne.', 'Papillon'],
        ];
        foreach ($textes as $slug => [$enfant, $accroche, $infos, $fait, $tampon]) {
            $m = $this->mondes->findOneBy(['slug' => $slug]);
            if (!$m) {
                continue;
            }
            $m->getNomEnfant() ?: $m->setNomEnfant($enfant);
            $m->getAccroche() ?: $m->setAccroche($accroche);
            $m->getInfosPratiques() ?: $m->setInfosPratiques($infos);
            $m->getFaitEtonnant() ?: $m->setFaitEtonnant($fait);
            $m->getTampon() ?: $m->setTampon($tampon);
            $n++;
        }

        // ---------- Lodges : noms, prix et descriptions des maquettes « Hôtels » ----------
        $lodges = [
            'Nuit · Lodge des Abysses' => ['Nuit · Lodge des Abysses', 22900, "Chambre vitrée face au grand bassin : on s'endort avec les raies et les tortues. 4 couchages · petit-déjeuner · billets 2 jours."],
            'Nuit · Cabane des Sentiers' => ['Nuit · Chalet des Sentiers', 17900, "Chalet en bois au-dessus de l'enclos des marmottes, vue sur la montagne. 4 couchages · poêle à bois · billets 2 jours."],
            'Nuit · Camp de la Plaine' => ['Nuit · Tente de la Grande Plaine', 19900, "Tente safari sur pilotis, les girafes passent devant la terrasse au réveil. 4 couchages · terrasse · billets 2 jours."],
            'Nuit · Pavillon de la Canopée' => ['Nuit · Cabane de la Canopée', 18900, "Cabane perchée près de la serre, à 26 °C toute l'année. 4 couchages · accès serre en soirée · billets 2 jours."],
        ];
        foreach ($lodges as $ancien => [$nom, $prix, $desc]) {
            $p = $this->produits->findOneBy(['nom' => $ancien]);
            if ($p) {
                $p->setNom($nom)->setPrix($prix)->setDescription($desc);
                $n++;
            }
        }

        // ---------- Boutique souvenirs (maquettes « merch ») ----------
        $couleurs = "Noir #1E1E1E\nBleu ciel #A9CFE6\nJaune doux #F2E2A0\nMauve #CDA8D6\nVert sauge #A8BFA0";
        $boutique = [
            ['Gourde isotherme éco-responsable', 1990, 'Éco-responsable / Gourdes', $couleurs, null, 'Inox recyclé & bambou, Zéro plastique, Sans BPA',
                "Gourde isotherme double paroi en acier inoxydable recyclé et bouchon en bambou naturel. Garde vos boissons 12 h au chaud et 24 h au frais. Sans BPA, réutilisable et durable. Chaque achat soutient nos programmes de protection de la faune locale.",
                "Contenance : 500 ml\nDouble paroi en acier inoxydable recyclé\nBouchon en bambou naturel\n12 h au chaud, 24 h au frais", "Lavage à la main à l'eau savonneuse. Ne pas mettre au lave-vaisselle ni au congélateur.", 50],
            ['Sweat à capuche éco-responsable', 4990, 'Éco-responsable / Vêtements', $couleurs, 'S, M, L, XL, XXL', 'Coton bio & recyclé, Certifié GOTS, Fair Wear',
                "Sweat à capuche en coton biologique épais et polyester recyclé, ultra-confortable et respectueux de la nature. Coupe classique avec poche kangourou, cordon de serrage et logo « 4 Mondes » brodé sur la poitrine. Certifié GOTS.",
                "80 % coton biologique, 20 % polyester recyclé\nGrammage 300 g/m²\nLogo brodé\nCertifié GOTS", "Lavage à 30 °C, à l'envers. Pas de sèche-linge.", 40],
            ['Sweat à capuche enfant', 3490, 'Éco-responsable / Vêtements enfant', $couleurs, '4 ans, 6 ans, 8 ans, 10 ans, 12 ans', 'Coton bio, Certifié GOTS',
                "Le même sweat tout doux en version enfant, avec l'écureuil des 4 Mondes brodé dans le dos. Pour les explorateurs qui ont froid en sortant de la serre !",
                "100 % coton biologique\nÉcureuil brodé dans le dos\nCertifié GOTS", "Lavage à 30 °C, à l'envers.", 40],
            ['Casquette enfant 4 Mondes', 1690, 'Éco-responsable / Accessoires', "Vert forêt #1F3D2B\nOrange #C8692E\nBleu ciel #A9CFE6", null, 'Coton bio, Taille ajustable',
                "Casquette en coton biologique avec le logo écureuil brodé. Taille ajustable de 3 à 12 ans.", "Coton biologique\nRéglage à l'arrière\nDe 3 à 12 ans", "Lavage à la main.", 60],
            ['Puzzle des 4 Mondes (100 pièces)', 1890, 'Jeux & livres', null, null, 'Carton recyclé, Dès 5 ans',
                "Un puzzle de 100 pièces illustré avec les quatre mondes du parc et leurs animaux à retrouver. Idéal pour prolonger la visite à la maison.", "100 pièces · 40 × 30 cm\nCarton recyclé, encres végétales\nDès 5 ans", null, 30],
        ];
        foreach ($boutique as $i => [$nom, $prix, $cat, $coul, $tailles, $badges, $desc, $carac, $entretien, $stock]) {
            if ($this->produits->findOneBy(['nom' => $nom])) {
                continue;
            }
            $this->em->persist((new Produit())->setNom($nom)->setType('boutique')->setPrix($prix)->setCategorie($cat)->setCouleurs($coul)
                ->setTailles($tailles)->setBadges($badges)->setDescription($desc)->setCaracteristiques($carac)->setEntretien($entretien)
                ->setEngagement('Chaque achat soutient nos programmes de protection de la faune locale. Fabrication européenne, emballage sans plastique.')
                ->setStock($stock)->setPlacesParUnite(1)->setOrdre(36 + $i));
            $n++;
        }
        // Les souvenirs déjà présents reçoivent une catégorie s'ils n'en ont pas.
        foreach (['Peluche écureuil' => 'Peluches', 'Carnet d\'explorateur papier' => 'Jeux & livres', 'Parrainage d\'un animal' => 'Parrainage'] as $nom => $cat) {
            if (($p = $this->produits->findOneBy(['nom' => $nom])) && !$p->getCategorie()) {
                $p->setCategorie($cat);
                $n++;
            }
        }

        $this->em->flush();

        // ---------- Photos des lodges et de la boutique (seulement si vides) ----------
        foreach (['Abysses' => 'lodge-abysses.jpg', 'Sentiers' => 'lodge-sentiers.jpg', 'Plaine' => 'lodge-plaine.jpg', 'Canopée' => 'lodge-canopee.jpg'] as $mot => $f) {
            foreach ($this->produits->findBy(['type' => 'sejour']) as $p) {
                if (!$p->getImage() && str_contains($p->getNom(), $mot)) {
                    $p->setImage($f);
                    $n++;
                }
            }
        }
        $coloris = ['Noir' => 'noir', 'Bleu ciel' => 'bleu-ciel', 'Jaune doux' => 'jaune-doux', 'Mauve' => 'mauve', 'Vert sauge' => 'vert-sauge'];
        foreach (['Gourde isotherme éco-responsable' => ['gourde', "\ngourde-toutes.jpg"], 'Sweat à capuche éco-responsable' => ['sweat', '']] as $nom => [$pre, $extra]) {
            if (!$p = $this->produits->findOneBy(['nom' => $nom])) {
                continue;
            }
            $mettre($p, 'image', $pre.'-principale.jpg', false);
            $lignes = [];
            foreach ($coloris as $c => $f) {
                $lignes[] = $c.' = '.$pre.'-'.$f.'.jpg';
            }
            $mettre($p, 'galerie', implode("\n", $lignes).$extra, false);
        }

        // ---------- Compte parent de démonstration (pour la soutenance) ----------
        if (!$this->users->findOneBy(['email' => 'parent@4mondes.fr'])) {
            $parent = (new User())->setEmail('parent@4mondes.fr')->setPrenom('Camille')->setRoles(['ROLE_USER'])->setCodeParent('2468');
            $parent->setPassword($this->hasher->hashPassword($parent, 'Parent2026!'));
            $this->em->persist($parent);
            $io->note('Compte parent de démo : parent@4mondes.fr / Parent2026! · code parent 2468');
            $n++;
        }

        $this->em->flush();
        $io->success($n.' élément(s) complété(s). Rien n\'a été effacé.');
        return Command::SUCCESS;
    }
}
