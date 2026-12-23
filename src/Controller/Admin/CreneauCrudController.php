<?php

namespace App\Controller\Admin;

use App\Entity\Creneau;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;

class CreneauCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string { return Creneau::class; }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Créneau')->setEntityLabelInPlural('Créneaux et places')
            ->setDefaultSort(['debut' => 'ASC'])
            ->setPaginatorPageSize(30)
            ->setHelp('index', 'Les places réservées sont mises à jour automatiquement par les commandes : on ne les modifie pas à la main.');
    }

    public function configureActions(Actions $actions): Actions
    {
        $recurrents = Action::new('recurrents', 'Créer des créneaux récurrents', 'fa fa-repeat')
            ->linkToRoute('admin_creneaux_recurrents')->createAsGlobalAction();

        return $actions->add(Crud::PAGE_INDEX, $recurrents);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('activite')->add(DateTimeFilter::new('debut', 'Date'))->add('ouvert');
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('activite');
        yield TextField::new('libelle', 'Libellé');
        yield DateTimeField::new('debut', 'Début');
        yield DateTimeField::new('fin', 'Fin')->hideOnIndex();
        yield IntegerField::new('capacite', 'Capacité');
        yield IntegerField::new('placesReservees', 'Réservées')->hideOnForm();
        yield IntegerField::new('placesRestantes', 'Restantes')->onlyOnIndex()->setSortable(false);
        yield IntegerField::new('maxEnfants', 'Places enfants max.')->setRequired(false)->setHelp('Vide = pas de limite propre aux enfants.');
        yield IntegerField::new('enfantsReserves', 'Enfants inscrits')->hideOnForm();
        yield BooleanField::new('ouvert', 'Ouvert à la réservation')
            ->setHelp('Décochez pour fermer ce créneau (météo, soigneur absent…) sans perdre les réservations existantes.');
    }
}
