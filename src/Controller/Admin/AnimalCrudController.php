<?php

namespace App\Controller\Admin;

use App\Entity\Animal;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ColorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use Symfony\Component\Validator\Constraints\File;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** Une seule fiche par animal, avec les deux textes côte à côte et un aperçu de chaque parcours. */
class AnimalCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string { return Animal::class; }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Animal')->setEntityLabelInPlural('Animaux')->setDefaultSort(['nom' => 'ASC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $apercuEnfant = Action::new('apercuExplorateur', 'Aperçu Explorateur', 'fa fa-child')
            ->linkToRoute('aventure_monde', fn (Animal $a) => ['slug' => $a->getMonde()?->getSlug()])
            ->setHtmlAttributes(['target' => '_blank']);
        $apercuAdulte = Action::new('apercuVisite', 'Aperçu Visite', 'fa fa-ticket')
            ->linkToRoute('visite_monde', fn (Animal $a) => ['slug' => $a->getMonde()?->getSlug()])
            ->setHtmlAttributes(['target' => '_blank']);

        $qr = Action::new('qrCarte', 'QR code de la carte', 'fa fa-qrcode')
            ->linkToRoute('admin_qr_carte', fn (Animal $a) => ['id' => $a->getId()])
            ->displayIf(fn (Animal $a) => (bool) $a->getCodeCarte())
            ->setHtmlAttributes(['target' => '_blank']);

        return $actions
            ->add(Crud::PAGE_INDEX, $qr)->add(Crud::PAGE_EDIT, $qr)
            ->add(Crud::PAGE_INDEX, $apercuEnfant)->add(Crud::PAGE_INDEX, $apercuAdulte)
            ->add(Crud::PAGE_EDIT, $apercuEnfant)->add(Crud::PAGE_EDIT, $apercuAdulte);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('monde');
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addTab('Fiche')->setIcon('fa fa-paw');
        yield TextField::new('nom');
        yield AssociationField::new('monde');
        yield TextField::new('nourrissage')->setHelp('Ex. « 11 h et 16 h ». Affiché côté Visite.');
        yield BooleanField::new('visibleEnInterieur', 'Visible en intérieur l\'hiver');
        yield FormField::addColumn(6);
        yield TextareaField::new('texteVisite', 'Texte Visite (adultes)')->hideOnIndex();
        yield FormField::addColumn(6);
        yield TextareaField::new('texteExplorateur', 'Texte Explorateur (un fait étonnant)')->hideOnIndex()
            ->setHelp('Sert aussi d\'indice dans la chasse aux cartes.');

        yield FormField::addTab('Jeux · image et son')->setIcon('fa fa-gamepad');
        yield ImageField::new('photo', 'Photo')->setBasePath('uploads/animaux')->setUploadDir('public/uploads/animaux')
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')->setRequired(false)
            ->setHelp('Utilisée dans tous les jeux. Sans photo, les jeux affichent l\'emoji sur la couleur ci-dessous.');
        yield TextField::new('emoji', 'Emoji de secours')->hideOnIndex();
        yield ColorField::new('couleur', 'Couleur')->hideOnIndex()->setHelp('Fond des vignettes ; couleur des ailes dans le memory.');
        yield BooleanField::new('feminin', 'Nom féminin (« la girafe »)')->hideOnIndex();
        yield ImageField::new('son', 'Cri enregistré (mp3, ogg, wav)')->setBasePath('uploads/sons')->setUploadDir('public/uploads/sons')
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')->setRequired(false)->onlyOnForms()
            ->setFileConstraints(new File(maxSize: '5M', mimeTypes: ['audio/mpeg', 'audio/ogg', 'audio/wav', 'audio/x-wav', 'audio/mp4', 'audio/webm']));
        yield TextField::new('cri', 'Cri écrit')->hideOnIndex()
            ->setHelp('Ex. « Rooaarr ! ». Lu par la voix du téléphone s\'il n\'y a pas de fichier son. Vide et sans son = absent de « Qui fait ce bruit ? ».');

        yield FormField::addTab('Jeux · D\'où je viens ?')->setIcon('fa fa-earth-europe');
        yield ChoiceField::new('continent')->setChoices(array_flip(Animal::CONTINENTS))->setRequired(false)
            ->setHelp('Vide = absent du jeu « D\'où je viens ? ».');
        yield TextareaField::new('histoire', 'Histoire racontée')->hideOnIndex()->setHelp('Lue à voix haute après la bonne réponse, et au dos de la carte.');
        yield BooleanField::new('dansLeMemory', 'Dans le memory des papillons');

        yield FormField::addTab('Jeux · Carte à collectionner')->setIcon('fa fa-id-card');
        yield TextField::new('codeCarte', 'Code de la carte')->setRequired(false)
            ->setHelp('Imprimé sous le QR code caché près de l\'enclos. Vide = pas de carte.');
        yield IntegerField::new('pointsDeVie', 'Points de vie (PV)')->hideOnIndex();
        yield TextField::new('gabarit', 'Taille · poids')->hideOnIndex();
        yield TextField::new('pays')->hideOnIndex();
        yield TextField::new('mange')->hideOnIndex();
        yield TextField::new('pouvoir', 'Super-pouvoir')->hideOnIndex();
        yield IntegerField::new('forcePouvoir', 'Force du pouvoir')->hideOnIndex();
        yield TextField::new('pouvoirDescription', 'Effet du pouvoir')->hideOnIndex();
        yield TextField::new('faiblesse')->hideOnIndex();
        yield IntegerField::new('rarete', 'Rareté (1 à 3 étoiles)')->hideOnIndex();
    }
}
