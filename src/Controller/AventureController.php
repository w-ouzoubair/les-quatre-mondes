<?php

namespace App\Controller;

use App\Entity\Animal;
use App\Entity\Monde;
use App\Repository\AnimalRepository;
use App\Repository\MondeRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Espace enfants « Je pars à l'aventure » : une grande carte, 4 mondes, 10 niveaux par monde.
 * Chaque niveau gagné dévoile un morceau du monde ; les 10 niveaux donnent la carte de collection du monde ;
 * les 4 cartes donnent le tampon final au centre de la carte.
 * Aucun compte : la progression reste dans le navigateur de l'enfant (localStorage « q4m_aventure »).
 */
class AventureController extends AbstractController
{
    /** Les jeux de chaque monde, dans l'ordre des 10 niveaux (voir assets/jeux/moteur.js). */
    public const JEUX = [
        'plaine'   => ['bruit', 'pays', 'bruit', 'pays', 'bruit', 'pays', 'bruit', 'pays', 'bruit', 'pays'],
        'sentiers' => ['bruit', 'repas', 'cultive', 'bruit', 'repas', 'cultive', 'bruit', 'repas', 'cultive', 'repas'],
        'abysses'  => ['profondeur', 'profondeur', 'profondeur', 'profondeur', 'profondeur', 'chemin', 'chemin', 'chemin', 'chemin', 'chemin'],
        'canopee'  => ['memory', 'attrape', 'memory', 'attrape', 'memory', 'attrape', 'memory', 'attrape', 'memory', 'attrape'],
    ];

    public const NOMS_JEUX = [
        'bruit' => 'Qui fait ce bruit ?', 'pays' => 'D’où je viens ?', 'repas' => 'Qui mange quoi ?', 'cultive' => 'La ferme a besoin de toi',
        'profondeur' => 'À quelle profondeur ?', 'chemin' => 'Fraye-toi un chemin', 'memory' => 'Memory des papillons', 'attrape' => 'Attrape les papillons',
    ];

    /** La grande carte des 4 mondes. */
    #[Route('/aventure', name: 'aventure')]
    public function carte(MondeRepository $mondes): Response
    {
        return $this->render('aventure/carte.html.twig', ['mondes' => $mondes->findBy([], ['ordre' => 'ASC']), 'jeux' => self::JEUX]);
    }

    /** Un monde : sa mascotte qui raconte, ses 10 niveaux et le puzzle du monde qui se dévoile. */
    #[Route('/aventure/monde/{slug}', name: 'aventure_monde')]
    public function monde(#[MapEntity(mapping: ['slug' => 'slug'])] Monde $monde): Response
    {
        return $this->render('aventure/monde.html.twig', [
            'monde' => $monde,
            'jeux' => self::JEUX[$monde->getSlug()] ?? self::JEUX['plaine'],
            'nomsJeux' => self::NOMS_JEUX,
        ]);
    }

    /** Écoute les animaux : un carrousel de photos par monde ; on touche la photo pour entendre l'animal. */
    #[Route('/aventure/animaux/{slug}', name: 'aventure_animaux', defaults: ['slug' => 'abysses'])]
    public function animaux(string $slug, MondeRepository $mondes, AnimalRepository $animaux): Response
    {
        $tous = $mondes->findBy([], ['ordre' => 'ASC']);
        $monde = current(array_filter($tous, fn ($m) => $m->getSlug() === $slug)) ?: throw $this->createNotFoundException();
        $liste = array_values(array_filter($animaux->findBy(['monde' => $monde], ['nom' => 'ASC']), fn (Animal $a) => $a->getPhoto() || $a->getEmoji()));
        return $this->render('aventure/animaux.html.twig', [
            'monde' => $monde, 'mondes' => $tous,
            'animaux' => array_map([$this, 'enTableau'], $liste),
        ]);
    }

    /** Un niveau : le jeu, ses règles et son chrono. */
    #[Route('/aventure/monde/{slug}/niveau/{n}', name: 'aventure_niveau', requirements: ['n' => '([1-9]|10)'])]
    public function niveau(#[MapEntity(mapping: ['slug' => 'slug'])] Monde $monde, int $n, AnimalRepository $animaux): Response
    {
        $jeux = self::JEUX[$monde->getSlug()] ?? self::JEUX['plaine'];
        $jeu = $jeux[$n - 1];
        return $this->render('aventure/niveau.html.twig', [
            'monde' => $monde,
            'n' => $n,
            'jeu' => $jeu,
            'nomJeu' => self::NOMS_JEUX[$jeu],
            // Données du jeu : les animaux du parc (ceux du monde d'abord), avec photo, son, continent et repas.
            'donnees' => [
                'monde' => $monde->getSlug(),
                'niveau' => $n,
                'jeu' => $jeu,
                'animauxMonde' => array_map([$this, 'enTableau'], $monde->getAnimaux()->toArray()),
                'animaux' => array_map([$this, 'enTableau'], $animaux->findAll()),
            ],
        ]);
    }

    /** Ma collection : les 4 mondes en gros boutons, on en touche un pour voir sa carte. */
    #[Route('/aventure/collection', name: 'aventure_collection')]
    public function collection(MondeRepository $mondes): Response
    {
        return $this->render('aventure/collection.html.twig', ['mondes' => $mondes->findBy([], ['ordre' => 'ASC'])]);
    }

    /** La carte de collection d'un seul monde ; les pictos sur le côté mènent aux autres mondes. */
    #[Route('/aventure/collection/{slug}', name: 'aventure_collection_monde')]
    public function collectionMonde(string $slug, MondeRepository $mondes): Response
    {
        $tous = $mondes->findBy([], ['ordre' => 'ASC']);
        $monde = current(array_filter($tous, fn ($m) => $m->getSlug() === $slug)) ?: throw $this->createNotFoundException();
        return $this->render('aventure/collection_monde.html.twig', ['monde' => $monde, 'mondes' => $tous]);
    }

    /** Où j'en suis : un monde par ligne, avec le niveau à jouer. */
    #[Route('/aventure/niveaux', name: 'aventure_niveaux')]
    public function niveaux(MondeRepository $mondes): Response
    {
        return $this->render('aventure/niveaux.html.twig', ['mondes' => $mondes->findBy([], ['ordre' => 'ASC'])]);
    }

    /** Les tampons : un par monde terminé, et le tampon final au centre. */
    #[Route('/aventure/tampons', name: 'aventure_tampons')]
    public function tampons(MondeRepository $mondes): Response
    {
        return $this->render('aventure/tampons.html.twig', ['mondes' => $mondes->findBy([], ['ordre' => 'ASC'])]);
    }

    #[Route('/jeux/carte/{code}', name: 'jeux_carte')]
    public function ancienneCarte(string $code, AnimalRepository $animaux): Response
    {
        $a = $animaux->findOneBy(['codeCarte' => mb_strtoupper($code)]);
        return $a?->getMonde() ? $this->redirectToRoute('aventure_monde', ['slug' => $a->getMonde()->getSlug()]) : $this->redirectToRoute('aventure');
    }

    #[Route('/jeux', name: 'jeux')]
    #[Route('/aventure/carnet', name: 'aventure_carnet')]
    public function anciensJeux(): Response
    {
        return $this->redirectToRoute('aventure');
    }

    private function enTableau(Animal $a): array
    {
        return [
            'id' => $a->getId(),
            'nom' => $a->getNom(),
            'emoji' => $a->getEmoji(),
            'photo' => $a->getPhoto() ? '/uploads/animaux/'.$a->getPhoto() : null,
            'son' => $a->getSon() ? '/uploads/sons/'.$a->getSon() : null,
            'cri' => $a->getCri(),
            'continent' => $a->getContinent(),
            'continentNom' => $a->getContinentNom(),
            'mange' => $a->getMange(),
            'monde' => $a->getMonde()?->getSlug(),
        ];
    }
}
