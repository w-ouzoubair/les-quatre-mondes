<?php

namespace App\Controller\Admin;

use App\Entity\Monde;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ColorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class MondeCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string { return Monde::class; }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Monde')->setEntityLabelInPlural('Mondes')->setDefaultSort(['ordre' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addFieldset('Identité');
        yield TextField::new('nom')->setHelp('Nom du monde dans la billetterie : « Les Abysses ».');
        yield TextField::new('nomVisite', 'Nom de la page adulte')->hideOnIndex()->setHelp('« Aquarium », « Ferme & montagne »…');
        yield TextField::new('etiquette', 'Étiquette courte (carnet enfant)')->hideOnIndex()->setHelp('« Aquarium », « Ferme », « Savane », « Serre ».');
        yield SlugField::new('slug')->setTargetFieldName('nom')->hideOnIndex();
        yield ColorField::new('couleur')->setHelp('Petites touches seulement (pictos, bordures), jamais en fond plein.');
        yield TextField::new('verbe', 'Relation à l\'animal');
        yield IntegerField::new('ordre')->hideOnIndex();
        yield FormField::addFieldset('Parcours Visite (adultes, vouvoiement)');
        yield TextareaField::new('texteVisite', 'Présentation')->hideOnIndex();
        yield TextareaField::new('accroche', 'Accroche sous le titre de la page monde')->hideOnIndex();
        yield TextareaField::new('infosPratiques', '« À savoir avant votre passage »')->hideOnIndex()->setHelp('Une information par ligne (3 conseillées).');
        yield TextField::new('faitEtonnant', '« Le saviez-vous ? »')->hideOnIndex();
        yield FormField::addFieldset('Photos de la page monde')->setHelp('Exportez-les depuis Figma (Export → JPG), 1600 px de large suffisent.');
        yield ImageField::new('photo', 'Grande photo')->setBasePath('uploads/mondes')->setUploadDir('public/uploads/mondes')
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')->setRequired(false);
        yield ImageField::new('photoSecondaire', 'Petite photo')->setBasePath('uploads/mondes')->setUploadDir('public/uploads/mondes')
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')->setRequired(false)->hideOnIndex();
        yield ImageField::new('photoCarte', 'Photo des cartes')->setBasePath('uploads/mondes')->setUploadDir('public/uploads/mondes')
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')->setRequired(false)->hideOnIndex();
        yield FormField::addFieldset('Parcours Explorateur (enfants, tutoiement, phrases courtes)');
        yield TextField::new('nomEnfant', 'Nom pour les enfants (« Le monde de l\'eau »)')->hideOnIndex();
        yield TextField::new('geste', 'Défi de la mission');
        yield TextField::new('tampon', 'Tampon gagné')->hideOnIndex();
        yield TextareaField::new('consigne', 'Consigne lue à voix haute')->hideOnIndex();
        yield TextareaField::new('lecon', 'Ce que l\'enfant retient')->hideOnIndex();
        yield FormField::addFieldset('Mascotte et mission surprise (pop-up)');
        yield ImageField::new('mascotteImage', 'Image de la mascotte (affiche enfants)')->setBasePath('uploads/mascottes')->setUploadDir('public/uploads/mascottes')
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')->setRequired(false)->hideOnIndex()->setHelp('Image détourée (PNG ou WebP transparent).');
        yield TextField::new('mascotteNom', 'Nom de la mascotte')->hideOnIndex()->setHelp('« Tessa la tortue » : le dernier mot sert à retrouver le vrai animal.');
        yield TextField::new('mascotteInvitation', 'Invitation de la mascotte')->hideOnIndex()->setHelp('« Viens nager avec moi ! »');
        yield TextField::new('bulle', 'Bulle de la mascotte')->hideOnIndex()->setHelp('« Bloup, bloup ! »');
        yield TextField::new('boutonBulle', 'Bouton sous la mascotte')->hideOnIndex()->setHelp('« Éclate la bulle »');
        yield TextareaField::new('secretMascotte', 'Le secret de ta mascotte')->hideOnIndex();
        yield TextareaField::new('etapesMission', 'Étapes de la mission')->hideOnIndex()->setHelp('Une étape par ligne (3).');
    }
}
