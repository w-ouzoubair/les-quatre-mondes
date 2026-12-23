<?php

namespace App\Controller\Admin;

use App\Entity\Activite;
use App\Entity\Creneau;
use App\Repository\CreneauRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * « Tous les samedis de juillet à 11 h, 20 places » en un seul formulaire,
 * avec un aperçu avant création et sans jamais créer de doublon.
 */
#[IsGranted('ROLE_GESTIONNAIRE')]
class CreneauxRecurrentsController extends AbstractController
{
    private const JOURS = ['Lundi' => 1, 'Mardi' => 2, 'Mercredi' => 3, 'Jeudi' => 4, 'Vendredi' => 5, 'Samedi' => 6, 'Dimanche' => 7];

    #[Route('/admin/outils/creneaux-recurrents', name: 'admin_creneaux_recurrents')]
    public function index(Request $request, CreneauRepository $creneaux, EntityManagerInterface $em): Response
    {
        $form = $this->createFormBuilder(['du' => new \DateTimeImmutable('today'), 'au' => new \DateTimeImmutable('+1 month'), 'duree' => 30, 'places' => 20])
            ->add('activite', EntityType::class, ['class' => Activite::class, 'label' => 'Activité'])
            ->add('jours', ChoiceType::class, ['choices' => self::JOURS, 'multiple' => true, 'expanded' => true, 'label' => 'Jours', 'constraints' => [new Assert\Count(min: 1)]])
            ->add('du', DateType::class, ['input' => 'datetime_immutable', 'widget' => 'single_text', 'label' => 'Du'])
            ->add('au', DateType::class, ['input' => 'datetime_immutable', 'widget' => 'single_text', 'label' => 'Au'])
            ->add('heure', TimeType::class, ['input' => 'datetime_immutable', 'widget' => 'single_text', 'label' => 'Heure'])
            ->add('duree', IntegerType::class, ['label' => 'Durée (minutes)', 'constraints' => [new Assert\Positive()]])
            ->add('places', IntegerType::class, ['label' => 'Places par créneau', 'constraints' => [new Assert\Positive()]])
            ->add('enfants', IntegerType::class, ['label' => 'Places enfants max. (vide = activité par défaut)', 'required' => false, 'constraints' => [new Assert\PositiveOrZero()]])
            ->add('libelle', TextType::class, ['label' => 'Libellé', 'required' => false])
            ->add('apercu', SubmitType::class, ['label' => 'Voir l\'aperçu'])
            ->add('creer', SubmitType::class, ['label' => 'Créer les créneaux'])
            ->getForm();

        $form->handleRequest($request);
        $apercu = [];

        if ($form->isSubmitted() && $form->isValid()) {
            $d = $form->getData();
            /** @var \DateTimeImmutable $heure */
            $heure = $d['heure'];
            if ($d['au'] < $d['du'] || $d['du']->diff($d['au'])->days > 366) {
                $this->addFlash('erreur', 'La période doit aller de « Du » à « Au », sur un an au maximum.');
            } else {
                for ($jour = $d['du']; $jour <= $d['au']; $jour = $jour->modify('+1 day')) {
                    if (!in_array((int) $jour->format('N'), $d['jours'], true)) {
                        continue;
                    }
                    $debut = $jour->setTime((int) $heure->format('H'), (int) $heure->format('i'));
                    $apercu[] = ['debut' => $debut, 'doublon' => $creneaux->existe($d['activite'], $debut)];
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
                    $this->addFlash('succes', $crees.' créneau(x) créé(s)'.(count($apercu) - $crees ? ', '.(count($apercu) - $crees).' doublon(s) ignoré(s)' : '').'.');
                    return $this->redirectToRoute('admin');
                }
            }
        }

        return $this->render('admin/creneaux_recurrents.html.twig', ['form' => $form, 'apercu' => $apercu]);
    }
}
