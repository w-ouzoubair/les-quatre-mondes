<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;

/** Les commandes se consultent ; leur statut ne change que par le Workflow (paiement, annulation). */
class CommandeCrudController extends AbstractCrudController
{
    private const STATUTS = ['En attente' => 'en_attente', 'Payée' => 'payee', 'Annulée' => 'annulee', 'Remboursée' => 'remboursee'];

    public static function getEntityFqcn(): string { return Commande::class; }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Commande')->setEntityLabelInPlural('Commandes')
            ->setDefaultSort(['creeLe' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::EDIT, Action::DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(ChoiceFilter::new('statut')->setChoices(self::STATUTS))->add('creeLe');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('numero', 'N°');
        yield AssociationField::new('client');
        yield ChoiceField::new('statut')->setChoices(self::STATUTS)->renderAsBadges([
            'en_attente' => 'warning', 'payee' => 'success', 'annulee' => 'secondary', 'remboursee' => 'info',
        ]);
        yield MoneyField::new('total')->setCurrency('EUR')->setStoredAsCents(true);
        yield DateTimeField::new('creeLe', 'Créée le');
        yield DateTimeField::new('payeeLe', 'Payée le')->hideOnIndex();
        yield CollectionField::new('lignes')->onlyOnDetail()->setTemplatePath('admin/commande_lignes.html.twig');
    }
}
