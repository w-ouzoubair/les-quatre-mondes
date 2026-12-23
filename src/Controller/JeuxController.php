<?php

namespace App\Controller;

use App\Entity\Animal;
use App\Repository\AnimalRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * « Mes jeux » du parcours Explorateur (maquettes Figma Jeu 1, 2, 3 et memory).
 * Toujours sans compte : étoiles, animaux trouvés et cartes de l'album restent dans le navigateur (localStorage).
 * Les contenus (cris, continents, histoires, cartes) se gèrent dans le back-office, fiche Animal.
 */
#[Route('/aventure/jeux')]
class JeuxController extends AbstractController
{
    public function __construct(private AnimalRepository $animaux) {}

    #[Route('', name: 'jeux')]
    public function index(): Response
    {
        $tous = $this->animaux->findAll();
        return $this->render('jeux/index.html.twig', [
            'nbBruit' => count(array_filter($tous, fn (Animal $a) => $a->getSon() || $a->getCri())),
            'nbContinent' => count(array_filter($tous, fn (Animal $a) => $a->getContinent())),
            'nbCartes' => count(array_filter($tous, fn (Animal $a) => $a->getCodeCarte())),
            'vignettes' => $this->vignettes($tous),
        ]);
    }

    /** Jeu 1 · Qui fait ce bruit ? On écoute le cri, puis on touche la bonne photo. */
    #[Route('/bruit', name: 'jeux_bruit')]
    public function bruit(): Response
    {
        $liste = array_values(array_filter($this->animaux->findAll(), fn (Animal $a) => $a->getSon() || $a->getCri()));
        return $this->render('jeux/bruit.html.twig', ['animaux' => array_map($this->enTableau(...), $liste)]);
    }

    /** Jeu 2 · D'où je viens ? On regarde l'animal et on choisit son continent. */
    #[Route('/continent', name: 'jeux_continent')]
    public function continent(): Response
    {
        $liste = array_values(array_filter($this->animaux->findAll(), fn (Animal $a) => $a->getContinent()));
        return $this->render('jeux/continent.html.twig', [
            'animaux' => array_map($this->enTableau(...), $liste),
            'continents' => Animal::CONTINENTS,
        ]);
    }

    /** Memory des papillons : ils ne font pas de bruit, alors on retrouve les paires. */
    #[Route('/memory', name: 'jeux_memory')]
    public function memory(): Response
    {
        $liste = $this->animaux->findBy(['dansLeMemory' => true], ['nom' => 'ASC']);
        return $this->render('jeux/memory.html.twig', ['animaux' => array_map($this->enTableau(...), $liste)]);
    }

    /** Jeu 3 · Mon album : toutes les cartes, celles déjà trouvées sont retournées (localStorage). */
    #[Route('/album', name: 'jeux_album')]
    public function album(): Response
    {
        return $this->render('jeux/album.html.twig', ['cartes' => $this->cartes(), 'types' => array_values(array_unique(Animal::TYPES_CARTE))]);
    }

    /** Jeu 3 · Scanner un QR code (caméra du téléphone, ou code tapé à la main). */
    #[Route('/scanner', name: 'jeux_scanner')]
    public function scanner(): Response
    {
        $cartes = $this->cartes();
        return $this->render('jeux/scanner.html.twig', [
            'indices' => array_map(fn ($c) => ['code' => $c['code'], 'indice' => $c['indice'], 'monde' => $c['mondeNom']], $cartes),
        ]);
    }

    /** Jeu 3 · Page ouverte par le QR code caché près de l'enclos : « Nouvelle carte ! ». */
    #[Route('/carte/{code}', name: 'jeux_carte')]
    public function carte(string $code): Response
    {
        foreach ($this->cartes() as $c) {
            if ($c['code'] === mb_strtoupper($code)) {
                return $this->render('jeux/carte.html.twig', ['carte' => $c, 'total' => count($this->cartes())]);
            }
        }
        $this->addFlash('erreur', 'Ce code ne correspond à aucune carte. Vérifie les lettres et les chiffres !');
        return $this->redirectToRoute('jeux_scanner');
    }

    /** Les cartes à collectionner, numérotées dans l'ordre des mondes. */
    private function cartes(): array
    {
        $liste = array_filter($this->animaux->findAll(), fn (Animal $a) => $a->getCodeCarte());
        usort($liste, fn (Animal $a, Animal $b) => [$a->getMonde()?->getOrdre(), $a->getNom()] <=> [$b->getMonde()?->getOrdre(), $b->getNom()]);
        $out = [];
        foreach (array_values($liste) as $i => $a) {
            $out[] = $this->enTableau($a) + ['numero' => $i + 1];
        }
        return $out;
    }

    /** Petites images des cartes de l'accueil des jeux. */
    private function vignettes(array $tous): array
    {
        $prendre = function (callable $filtre) use ($tous) {
            foreach ($tous as $a) {
                if ($filtre($a)) {
                    return $this->enTableau($a);
                }
            }
            return null;
        };
        return [
            'bruit' => $prendre(fn (Animal $a) => $a->getNom() === 'Lion') ?? $prendre(fn (Animal $a) => (bool) $a->getCri()),
            'continent' => $prendre(fn (Animal $a) => $a->getNom() === 'Girafe') ?? $prendre(fn (Animal $a) => (bool) $a->getContinent()),
            'cartes' => $prendre(fn (Animal $a) => $a->getNom() === 'Manchot du Cap') ?? $prendre(fn (Animal $a) => (bool) $a->getCodeCarte()),
            'memory' => $prendre(fn (Animal $a) => $a->isDansLeMemory()),
        ];
    }

    /** Ce dont le JavaScript des jeux a besoin, sans rien de personnel. */
    private function enTableau(Animal $a): array
    {
        return [
            'id' => $a->getId(),
            'nom' => $a->getNom(),
            'feminin' => $a->isFeminin(),
            'emoji' => $a->getEmoji(),
            'couleur' => $a->getCouleur(),
            'photo' => $a->getPhoto() ? '/uploads/animaux/'.$a->getPhoto() : null,
            'son' => $a->getSon() ? '/uploads/sons/'.$a->getSon() : null,
            'cri' => $a->getCri(),
            'continent' => $a->getContinent(),
            'continentNom' => $a->getContinentNom(),
            'histoire' => $a->getHistoire() ?: $a->getTexteExplorateur(),
            'indice' => $a->getTexteExplorateur(),
            'fait' => $a->getTexteExplorateur(),
            'papillon' => $a->isDansLeMemory(),
            'monde' => $a->getMonde()?->getSlug(),
            'mondeNom' => $a->getMonde()?->getNom(),
            'mondeCouleur' => $a->getMonde()?->getCouleur(),
            'type' => $a->getTypeCarte(),
            'code' => $a->getCodeCarte(),
            'pv' => $a->getPointsDeVie(),
            'gabarit' => $a->getGabarit(),
            'pays' => $a->getPays(),
            'mange' => $a->getMange(),
            'pouvoir' => $a->getPouvoir(),
            'force' => $a->getForcePouvoir(),
            'effet' => $a->getPouvoirDescription(),
            'faiblesse' => $a->getFaiblesse(),
            'rarete' => $a->getRarete(),
        ];
    }
}
