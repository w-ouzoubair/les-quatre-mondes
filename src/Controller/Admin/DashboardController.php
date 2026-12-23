<?php

namespace App\Controller\Admin;

use App\Entity\Activite;
use App\Entity\Animal;
use App\Entity\Commande;
use App\Entity\Creneau;
use App\Entity\Monde;
use App\Entity\Observation;
use App\Entity\Produit;
use App\Entity\User;
use App\Repository\ActiviteRepository;
use App\Repository\CommandeRepository;
use App\Repository\CreneauRepository;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Back-office : pensé pour la gestionnaire du parc (3e profil utilisateur).
 * Maquettes Figma BO1 (tableau de bord du jour) et BO2 (calendrier + créneaux récurrents).
 * Les pages sur mesure sont des méthodes de ce contrôleur : elles s'affichent ainsi
 * dans la mise en page d'EasyAdmin (menu latéral, en-tête).
 */
#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    private const JOURS = ['Lundi' => 1, 'Mardi' => 2, 'Mercredi' => 3, 'Jeudi' => 4, 'Vendredi' => 5, 'Samedi' => 6, 'Dimanche' => 7];

    public function __construct(
        private CreneauRepository $creneaux,
        private CommandeRepository $commandes,
        private ActiviteRepository $activites,
        private AdminUrlGenerator $urls,
    ) {}

    /** BO1 · Tableau de bord du jour : ce qui compte aujourd'hui, pas une liste de tables. */
    public function index(): Response
    {
        $auj = new \DateTimeImmutable('today');
        $attendus = 0;
        $presquePleins = [];
        foreach ($this->creneaux->duJour($auj) as $c) {
            if ($c->getActivite()?->getType() === Activite::TYPE_ENTREE) {
                $attendus += $c->getPlacesReservees();
            } elseif ($c->isPresquePlein()) {
                $presquePleins[] = [
                    'creneau' => $c,
                    'pourcent' => (int) round(100 * $c->getPlacesReservees() / max(1, $c->getCapacite())),
                    'modifier' => $this->urlCrud(CreneauCrudController::class, 'edit', $c->getId()),
                ];
            }
        }
        $aTraiter = array_map(fn (Commande $c) => [
            'commande' => $c,
            'objet' => $c->getLignes()->first() ? $c->getLignes()->first()->getProduit()->getNomComplet() : '—',
            'voir' => $this->urlCrud(CommandeCrudController::class, 'detail', $c->getId()),
        ], $this->commandes->aTraiter());

        return $this->render('admin/dashboard.html.twig', [
            'dateLongue' => $this->dateLongue($auj),
            'billetsVendus' => $this->commandes->billetsVendusLe($auj),
            'visiteursAttendus' => $attendus,
            'aTraiter' => $aTraiter,
            'presquePleins' => $presquePleins,
            'urlCommandes' => $this->urlCrud(CommandeCrudController::class, 'index'),
        ]);
    }

    /** BO2 · Calendrier du mois : chaque créneau avec son remplissage, cliquable pour le modifier. */
    #[Route('/admin/calendrier', name: 'admin_calendrier')]
    public function calendrier(Request $request): Response
    {
        return $this->render('admin/calendrier.html.twig', $this->donneesCalendrier($request) + ['form' => null, 'apercu' => []]);
    }

    /** BO2 · « Tous les samedis de juillet à 11 h, 20 places » : aperçu, pas de doublon, puis création. */
    #[Route('/admin/calendrier/recurrents', name: 'admin_creneaux_recurrents')]
    public function creneauxRecurrents(Request $request, EntityManagerInterface $em): Response
    {
        $initial = ['du' => new \DateTimeImmutable('today'), 'au' => new \DateTimeImmutable('+1 month'), 'duree' => 30, 'places' => 20];
        if ($act = $this->activites->find($request->query->getInt('activite'))) {
            $initial['activite'] = $act;
            $initial['places'] = $act->getCapaciteParDefaut();
        }
        $form = $this->createFormBuilder($initial)
            ->add('activite', EntityType::class, ['class' => Activite::class, 'label' => 'Activité'])
            ->add('jours', ChoiceType::class, ['choices' => self::JOURS, 'multiple' => true, 'expanded' => true, 'label' => 'Répéter le', 'constraints' => [new Assert\Count(min: 1, minMessage: 'Cochez au moins un jour.')]])
            ->add('du', DateType::class, ['input' => 'datetime_immutable', 'widget' => 'single_text', 'label' => 'Du'])
            ->add('au', DateType::class, ['input' => 'datetime_immutable', 'widget' => 'single_text', 'label' => 'Au'])
            ->add('heure', TimeType::class, ['input' => 'datetime_immutable', 'widget' => 'single_text', 'label' => 'Heure'])
            ->add('duree', IntegerType::class, ['label' => 'Durée (min)', 'constraints' => [new Assert\Positive()]])
            ->add('places', IntegerType::class, ['label' => 'Places', 'constraints' => [new Assert\Positive()]])
            ->add('enfants', IntegerType::class, ['label' => 'dont enfants max.', 'required' => false, 'help' => 'Vide = valeur de l\'activité', 'constraints' => [new Assert\PositiveOrZero()]])
            ->add('libelle', TextType::class, ['label' => 'Libellé (facultatif)', 'required' => false])
            ->add('apercu', SubmitType::class, ['label' => 'Voir l\'aperçu'])
            ->add('creer', SubmitType::class, ['label' => 'Créer les créneaux'])
            ->getForm();

        $form->handleRequest($request);
        $apercu = [];

        if ($form->isSubmitted() && $form->isValid()) {
            $d = $form->getData();
            $heure = $d['heure'];
            if ($d['au'] < $d['du'] || $d['du']->diff($d['au'])->days > 366) {
                $this->addFlash('danger', 'La période doit aller de « Du » à « Au », sur un an au maximum.');
            } else {
                for ($jour = $d['du']; $jour <= $d['au']; $jour = $jour->modify('+1 day')) {
                    if (in_array((int) $jour->format('N'), $d['jours'], true)) {
                        $debut = $jour->setTime((int) $heure->format('H'), (int) $heure->format('i'));
                        $apercu[] = ['debut' => $debut, 'doublon' => $this->creneaux->existe($d['activite'], $debut)];
                    }
                }
                if ($form->get('creer')->isClicked()) {
                    $crees = 0;
                    foreach ($apercu as $a) {
                        if ($a['doublon']) {
                            continue;
                        }
                        $em->persist((new Creneau())
                            ->setActivite($d['activite'])
                            ->setLibelle($d['libelle'] ?: $a['debut']->format('H\hi'))
                            ->setDebut($a['debut'])
                            ->setFin($a['debut']->modify('+'.$d['duree'].' minutes'))
                            ->setCapacite($d['places'])
                            ->setMaxEnfants($d['enfants'] ?? $d['activite']->getMaxEnfantsParDefaut()));
                        $crees++;
                    }
                    $em->flush();
                    $ignores = count($apercu) - $crees;
                    $this->addFlash('success', $crees.' créneau(x) créé(s)'.($ignores ? ', '.$ignores.' doublon(s) ignoré(s)' : '').'.');
                    return $this->redirectToRoute('admin_calendrier', [
                        'mois' => $d['du']->format('Y-m'), 'activite' => $d['activite']->getId(),
                    ]);
                }
            }
        }

        // Le calendrier reste visible derrière la fenêtre, comme sur la maquette.
        $q = $request->query->all();
        if ($form->isSubmitted() && $form->get('du')->getData()) {
            $q['mois'] = $form->get('du')->getData()->format('Y-m');
            $q['activite'] = $form->get('activite')->getData()?->getId();
        }
        $fond = $request->duplicate($q);
        return $this->render('admin/calendrier.html.twig', $this->donneesCalendrier($fond) + ['form' => $form, 'apercu' => $apercu]);
    }

    /** Étiquette à imprimer et à cacher près de l'enclos : QR code + code écrit (si l'enfant n'a pas de lecteur). */
    #[Route('/admin/qr-carte/{id}', name: 'admin_qr_carte')]
    public function qrCarte(Animal $animal): Response
    {
        if (!$animal->getCodeCarte()) {
            throw $this->createNotFoundException('Cet animal n\'a pas de code de carte.');
        }
        return $this->render('admin/qr_carte.html.twig', ['animal' => $animal]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle($this->logo().'<span class="q4m-marque">Les Quatre Mondes</span><span class="q4m-sous-titre">Espace gestionnaire</span>')
            ->setLocales(['fr'])
            ->disableDarkMode()
            ->renderContentMaximized();
    }

    public function configureAssets(): Assets
    {
        return Assets::new()
            ->addHtmlContentToHead('<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Exo:wght@400;500;600&family=Montserrat:wght@400;600&display=swap">')
            ->addCssFile('styles/admin.css');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Tableau de bord', 'fa fa-house');
        yield MenuItem::linkToRoute('Calendrier des créneaux', 'fa fa-calendar-days', 'admin_calendrier');
        yield MenuItem::linkToCrud('Liste des créneaux', 'fa fa-list', Creneau::class);
        yield MenuItem::linkToCrud('Réservations et commandes', 'fa fa-receipt', Commande::class);
        yield MenuItem::linkToCrud('Activités et conditions', 'fa fa-person-hiking', Activite::class);
        yield MenuItem::linkToCrud('Tarifs et produits', 'fa fa-tag', Produit::class);
        yield MenuItem::linkToCrud('Mondes', 'fa fa-map', Monde::class);
        yield MenuItem::linkToCrud('Observations des mondes', 'fa fa-binoculars', Observation::class);
        yield MenuItem::linkToCrud('Animaux et contenus', 'fa fa-paw', Animal::class);
        yield MenuItem::linkToCrud('Utilisateurs', 'fa fa-users', User::class)->setPermission('ROLE_ADMIN');
        yield MenuItem::section();
        yield MenuItem::linkToRoute('Voir le site', 'fa fa-eye', 'accueil');
        yield MenuItem::linkToLogout('Se déconnecter', 'fa fa-right-from-bracket');
    }

    /** Grille lundi → dimanche couvrant tout le mois demandé (?mois=2027-07&activite=3). */
    private function donneesCalendrier(Request $request): array
    {
        $mois = \DateTimeImmutable::createFromFormat('!Y-m', (string) $request->query->get('mois')) ?: new \DateTimeImmutable('first day of this month midnight');
        $mois = $mois->modify('first day of this month');
        $debutGrille = $mois->modify('-'.((int) $mois->format('N') - 1).' days');
        $finMois = $mois->modify('last day of this month');
        $finGrille = $finMois->modify('+'.(7 - (int) $finMois->format('N')).' days')->modify('+1 day');

        $toutes = $this->activites->findBy([], ['type' => 'ASC', 'nom' => 'ASC']);
        $activite = $request->query->getInt('activite') ? $this->activites->find($request->query->getInt('activite')) : null;
        // Par défaut : la première animation (l'entrée du parc a 3 créneaux par jour, trop chargé pour une vue mois).
        $activite ??= $this->activites->findOneBy(['type' => Activite::TYPE_ANIMATION], ['nom' => 'ASC']);

        $parJour = [];
        foreach ($this->creneaux->entre($debutGrille, $finGrille, $activite) as $c) {
            $parJour[$c->getDebut()->format('Y-m-d')][] = [
                'creneau' => $c,
                'modifier' => $this->urlCrud(CreneauCrudController::class, 'edit', $c->getId()),
            ];
        }
        $jours = [];
        for ($j = $debutGrille; $j < $finGrille; $j = $j->modify('+1 day')) {
            $jours[] = ['date' => $j, 'dansLeMois' => $j->format('m') === $mois->format('m'), 'creneaux' => $parJour[$j->format('Y-m-d')] ?? []];
        }

        return [
            'mois' => $mois,
            'titreMois' => $this->moisEnFrancais($mois),
            'precedent' => $mois->modify('-1 month')->format('Y-m'),
            'suivant' => $mois->modify('+1 month')->format('Y-m'),
            'jours' => $jours,
            'activites' => $toutes,
            'activite' => $activite,
        ];
    }

    /** Le logo Figma (SVG en currentColor), affiché en blanc dans le menu latéral. */
    private function logo(): string
    {
        $f = $this->getParameter('kernel.project_dir').'/assets/images/logo-4mondes.svg';
        return is_file($f) ? '<span class="q4m-logo">'.str_replace('role="img"', 'aria-hidden="true"', (string) file_get_contents($f)).'</span>' : '';
    }

    private function urlCrud(string $crud, string $action, ?int $id = null): string
    {
        $g = $this->urls->unsetAll()->setController($crud)->setAction($action);
        if ($id !== null) {
            $g->setEntityId($id);
        }
        return $g->generateUrl();
    }

    private function moisEnFrancais(\DateTimeImmutable $d): string
    {
        $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        return $mois[(int) $d->format('n') - 1].' '.$d->format('Y');
    }

    private function dateLongue(\DateTimeImmutable $d): string
    {
        $jours = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];
        return ucfirst($jours[(int) $d->format('N') - 1].' '.$d->format('j').' '.$this->moisEnFrancais($d));
    }
}
