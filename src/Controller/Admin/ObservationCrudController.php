<?php

namespace App\Controller\Admin;

use App\Entity\Observation;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** Les 4 points d'observation de chaque monde (photo + repère adulte + phrase enfant). */
class ObservationCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string { return Observation::class; }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Observation')->setEntityLabelInPlural('Observations des mondes')
            ->setDefaultSort(['monde' => 'ASC', 'ordre' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('monde');
        yield IntegerField::new('ordre')->setHelp('1, 2, 3, 4 : donne aussi le numéro « 01 · ».');
        yield ImageField::new('photo')->setBasePath('uploads/observations')->setUploadDir('public/uploads/observations')
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')->setRequired(false);
        yield TextField::new('titre')->setHelp('« Raies & requins »');
        yield TextField::new('repere', 'Repère (adultes)')->setHelp('« Bassin principal »');
        yield TextField::new('texteEnfant', 'Phrase pour les enfants')->setHelp('« Va voir les manchots »');
    }
}
