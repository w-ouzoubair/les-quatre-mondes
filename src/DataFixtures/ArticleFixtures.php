<?php

namespace App\DataFixtures;

use App\Entity\Article;
use App\Entity\ArticleImage;
use App\Entity\Category;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class ArticleFixtures extends Fixture
{
    // Catégorie parent => sous-catégories
    private const CATEGORIES = [
        'Protection' => ['Casques', 'Gilets'],
        'Gadgets'    => ['Grappins', 'Lampes'],
        'Véhicules'  => ['Drones', 'Motos'],
    ];

    // Pour ajouter un article : ajouter une ligne ici.
    // 'fichiers' = noms des images présentes dans public/images/articles/
    private const ARTICLES = [
        [
            'sku' => 'PRO-CAS-001', 'titre' => 'Casque tactique', 'prix' => 129.90,
            'description' => 'Casque renforcé, visière anti-éclats.',
            'categorie' => 'Casques', 'fichiers' => ['casque-1.jpg', 'casque-2.jpg'],
        ],
        [
            'sku' => 'PRO-GIL-001', 'titre' => 'Gilet pare-balles', 'prix' => 349.00,
            'description' => 'Gilet léger, niveau de protection III.',
            'categorie' => 'Gilets', 'fichiers' => ['gilet-1.jpg'],
        ],
        [
            'sku' => 'GAD-GRA-001', 'titre' => 'Grappin compact', 'prix' => 89.50,
            'description' => 'Portée 30 m, câble en kevlar.',
            'categorie' => 'Grappins', 'fichiers' => ['grappin-1.jpg', 'grappin-2.jpg'],
        ],
        [
            'sku' => 'GAD-LAM-001', 'titre' => 'Lampe infrarouge', 'prix' => 45.00,
            'description' => 'Vision nocturne discrète.',
            'categorie' => 'Lampes', 'fichiers' => ['lampe-1.jpg'],
        ],
        [
            'sku' => 'VEH-DRO-001', 'titre' => 'Drone de repérage', 'prix' => 499.00,
            'description' => 'Autonomie 40 min, caméra thermique.',
            'categorie' => 'Drones', 'fichiers' => ['drone-1.jpg'],
        ],
    ];

    public function load(ObjectManager $manager): void
    {
        // 1. Catégories parents puis sous-catégories
        $sousCategories = []; // titre => entité

        foreach (self::CATEGORIES as $titreParent => $enfants) {
            $parent = new Category();
            $parent->setTitre($titreParent);
            $manager->persist($parent);

            foreach ($enfants as $titreEnfant) {
                $enfant = new Category();
                $enfant->setTitre($titreEnfant);
                $enfant->setParent($parent);
                $manager->persist($enfant);
                $sousCategories[$titreEnfant] = $enfant;
            }
        }

        // 2. Articles, liés à leur catégorie, avec leurs images
        foreach (self::ARTICLES as $data) {
            $article = new Article();
            $article->setSku($data['sku']);
            $article->setTitre($data['titre']);
            $article->setDescription($data['description']);
            $article->setPrix($data['prix']);
            $article->addCategory($sousCategories[$data['categorie']]);
            $manager->persist($article);

            foreach ($data['fichiers'] as $position => $fichier) {
                $image = new ArticleImage();
                $image->setTitre($data['titre'] . ' - photo ' . ($position + 1));
                $image->setFichier($fichier);
                $image->setPosition($position + 1);
                $article->addImage($image);
                $manager->persist($image);
            }
        }

        $manager->flush(); // un seul flush à la fin
    }
}