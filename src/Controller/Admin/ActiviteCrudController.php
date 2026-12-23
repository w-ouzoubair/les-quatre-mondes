<?php

namespace App\Controller\Admin;

use App\Entity\Activite;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class ActiviteCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string { return Activite::class; }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Activité')->setEntityLabelInPlural('Activités et hôtels')
            ->setHelp('index', 'Tout ce qui se réserve sur un créneau : entrée du parc, nourrissages, ateliers, nuits à l\'hôtel.');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('nom');
        yield ChoiceField::new('type')->setChoices([
            'Entrée du parc' => Activite::TYPE_ENTREE,
            'Animation (nourrissage, atelier...)' => Activite::TYPE_ANIMATION,
            'Nuit à l\'hôtel' => Activite::TYPE_NUIT,
        ]);
        yield AssociationField::new('monde')->setRequired(false);
        yield IntegerField::new('capaciteParDefaut', 'Places par créneau (par défaut)');
        yield IntegerField::new('maxEnfantsParDefaut', 'Places enfants par créneau (par défaut)')->hideOnIndex()
            ->setHelp('Vide = pas de limite propre aux enfants. Reprise par l\'outil « créneaux récurrents ».');
        yield FormField::addFieldset('Conditions de réservation')->setHelp('Ces règles sont vérifiées automatiquement ET affichées en clair aux visiteurs.');
        yield IntegerField::new('ageMinimum', 'Âge minimum')->setRequired(false)->hideOnIndex();
        yield IntegerField::new('enfantsParAdulte', '1 adulte obligatoire pour … enfants')->setRequired(false)->hideOnIndex()
            ->setHelp('Ex. 4 : un adulte peut accompagner jusqu\'à 4 enfants. Vide = pas de règle.');
        yield IntegerField::new('maxPersonnesParReservation', 'Personnes max. par réservation')->setRequired(false)->hideOnIndex();
        yield IntegerField::new('fermetureHeuresAvant', 'Fermeture des réservations (heures avant)')->hideOnIndex();
        yield TextareaField::new('conditions', 'Conditions particulières (texte libre)')->hideOnIndex();
        yield ArrayField::new('reglesLisibles', 'Règles affichées')->onlyOnIndex();
        yield TextareaField::new('description')->hideOnIndex();
    }
}
