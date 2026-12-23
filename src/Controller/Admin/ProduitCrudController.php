<?php

namespace App\Controller\Admin;

use App\Entity\Produit;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class ProduitCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string { return Produit::class; }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Produit')->setEntityLabelInPlural('Produits et tarifs')
            ->setDefaultSort(['ordre' => 'ASC'])
            ->setHelp('edit', 'Changer un prix ne modifie pas les commandes déjà passées : chaque ligne garde le prix du jour de l\'achat.');
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('type')->add('actif');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('nom');
        yield ChoiceField::new('type')->setChoices(array_flip(Produit::TYPES));
        yield MoneyField::new('prix', 'Prix TTC')->setCurrency('EUR')->setStoredAsCents(true);
        yield AssociationField::new('activite', 'Activité à réserver')->setRequired(false)
            ->setHelp('Si renseignée, le visiteur doit choisir un créneau de cette activité.');
        yield FormField::addFieldset('Critères du tarif')->setHelp('Ce qui justifie le prix, affiché au visiteur. Vide = sans condition d\'âge.');
        yield IntegerField::new('ageMin', 'Âge minimum')->setRequired(false)->hideOnIndex();
        yield IntegerField::new('ageMax', 'Âge maximum')->setRequired(false)->hideOnIndex();
        yield TextField::new('critereAge', 'Critère')->onlyOnIndex();
        yield FormField::addFieldset('Ce que compte une unité sur le créneau');
        yield IntegerField::new('placesParUnite', 'Places')->hideOnIndex()->setHelp('4 pour le billet famille 2 + 2, 1 pour une chambre.');
        yield IntegerField::new('adultesParUnite', 'dont adultes')->hideOnIndex();
        yield IntegerField::new('enfantsParUnite', 'dont enfants')->hideOnIndex()
            ->setHelp('Sert aux places enfants et à la règle « 1 adulte pour N enfants ». Une chambre : 0 et 0.');
        yield FormField::addFieldset('Boutique et lodges : présentation')->setHelp('Utilisé par la page Boutique (souvenirs) et la page Séjourner (lodges).');
        yield ImageField::new('image', 'Photo')->setBasePath('uploads/produits')->setUploadDir('public/uploads/produits')
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')->setRequired(false);
        yield TextField::new('categorie', 'Catégorie (« Éco-responsable / Gourdes »)')->hideOnIndex();
        yield TextareaField::new('couleurs', 'Coloris')->hideOnIndex()->setHelp('Un par ligne : « Noir #1E1E1E ». Vide = pas de choix.');
        yield TextField::new('tailles', 'Tailles')->hideOnIndex()->setHelp('Séparées par des virgules : « S, M, L » ou « 4 ans, 6 ans ».');
        yield TextField::new('badges', 'Étiquettes')->hideOnIndex()->setHelp('Séparées par des virgules : « Coton bio, Certifié GOTS ».');
        yield TextareaField::new('caracteristiques', 'Caractéristiques techniques')->hideOnIndex()->setHelp('Une par ligne.');
        yield TextareaField::new('entretien', 'Entretien et conseils')->hideOnIndex();
        yield TextareaField::new('engagement', 'Notre engagement')->hideOnIndex();
        yield TextareaField::new('galerie', 'Galerie (fiche produit)')->hideOnIndex()
            ->setHelp('Une image de uploads/produits par ligne. « Noir = gourde-noir.jpg » relie la photo au coloris.');
        yield IntegerField::new('stock')->setRequired(false)->setHelp('Vide = stock non suivi. 0 = « Épuisé ».');
        yield FormField::addFieldset('Vente');
        yield BooleanField::new('actif', 'En vente');
        yield IntegerField::new('ordre')->hideOnIndex()
            ->setHelp('Billets : 1 adulte, 2 enfant, 3 moins de 3 ans, 4 famille (utilisé par le simulateur).');
        yield TextareaField::new('description')->hideOnIndex();
    }
}
