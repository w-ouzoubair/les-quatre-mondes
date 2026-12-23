<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\User;
use App\Exception\ReservationRefuseeException;
use App\Repository\CommandeRepository;
use App\Repository\UserRepository;
use App\Service\Panier;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Tunnel : récapitulatif -> (création du compte si besoin) -> commande -> paiement simulé -> confirmation.
 * Le compte n'est demandé qu'ici, jamais avant : les prix sont visibles sans compte (constat de l'axe 1).
 */
#[Route('/commande')]
class CommandeController extends AbstractController
{
    #[Route('/recapitulatif', name: 'commande_recap')]
    public function recap(Panier $panier): Response
    {
        if ($panier->estVide()) {
            return $this->redirectToRoute('panier');
        }
        return $this->render('commande/recap.html.twig', ['lignes' => $panier->lignes(), 'total' => $panier->total()]);
    }

    #[Route('/valider', name: 'commande_valider', methods: ['POST'])]
    public function valider(
        Request $request,
        Panier $panier,
        ReservationService $reservations,
        Security $security,
        UserRepository $users,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('valider', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        /** @var User|null $client */
        $client = $this->getUser();
        if (!$client) {
            // Création du compte au moment de la commande
            $email = trim((string) $request->request->get('email'));
            $prenom = trim((string) $request->request->get('prenom'));
            $mdp = (string) $request->request->get('motdepasse');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $prenom === '' || mb_strlen($mdp) < 8) {
                $this->addFlash('erreur', 'Indiquez votre prénom, une adresse e-mail valide et un mot de passe d\'au moins 8 caractères.');
                return $this->redirectToRoute('commande_recap');
            }
            if ($users->findOneBy(['email' => mb_strtolower($email)])) {
                $this->addFlash('erreur', 'Un compte existe déjà avec cette adresse : connectez-vous.');
                return $this->redirectToRoute('app_login');
            }
            $client = (new User())->setEmail($email)->setPrenom($prenom);
            $client->setPassword($hasher->hashPassword($client, $mdp));
            $em->persist($client);
            $em->flush();
            $security->login($client, 'form_login', 'main');
        }

        try {
            $commande = $reservations->creerCommande($client, $panier->lignes());
        } catch (ReservationRefuseeException $e) {
            $this->addFlash('erreur', $e->getMessage().' Modifiez votre panier ou choisissez un autre créneau.');
            return $this->redirectToRoute('panier');
        }

        $panier->vider();
        return $this->redirectToRoute('commande_paiement', ['numero' => $commande->getNumero()]);
    }

    #[Route('/{numero}/paiement', name: 'commande_paiement')]
    public function paiement(string $numero, CommandeRepository $commandes): Response
    {
        $commande = $this->commandeDuClient($numero, $commandes);
        if ($commande->getStatut() !== 'en_attente') {
            return $this->redirectToRoute('commande_confirmation', ['numero' => $numero]);
        }
        return $this->render('commande/paiement.html.twig', ['commande' => $commande]);
    }

    /** Paiement SIMULÉ : un clic, aucune donnée bancaire. */
    #[Route('/{numero}/payer', name: 'commande_payer', methods: ['POST'])]
    public function payer(string $numero, Request $request, CommandeRepository $commandes, ReservationService $reservations, MailerInterface $mailer): Response
    {
        $commande = $this->commandeDuClient($numero, $commandes);
        if (!$this->isCsrfTokenValid('payer'.$numero, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $reservations->payer($commande);

        try {
            $mailer->send((new TemplatedEmail())
                ->from('billetterie@les4mondes.fr')
                ->to($commande->getClient()->getEmail())
                ->subject('Votre commande '.$commande->getNumero().' est confirmée')
                ->htmlTemplate('emails/confirmation.html.twig')
                ->context(['commande' => $commande]));
        } catch (\Throwable) {
            // L'envoi d'e-mail ne doit jamais bloquer la commande (ex. MAILER_DSN non configuré).
        }

        return $this->redirectToRoute('commande_confirmation', ['numero' => $numero]);
    }

    #[Route('/{numero}/confirmation', name: 'commande_confirmation')]
    public function confirmation(string $numero, CommandeRepository $commandes): Response
    {
        return $this->render('commande/confirmation.html.twig', ['commande' => $this->commandeDuClient($numero, $commandes)]);
    }

    #[Route('/{numero}/annuler', name: 'commande_annuler', methods: ['POST'])]
    public function annuler(string $numero, Request $request, CommandeRepository $commandes, ReservationService $reservations): Response
    {
        $commande = $this->commandeDuClient($numero, $commandes);
        if ($this->isCsrfTokenValid('annuler'.$numero, (string) $request->request->get('_token'))) {
            try {
                $reservations->annuler($commande);
                $this->addFlash('succes', 'Commande annulée, les places ont été libérées.');
            } catch (\LogicException $e) {
                $this->addFlash('erreur', $e->getMessage());
            }
        }
        return $this->redirectToRoute('compte');
    }

    private function commandeDuClient(string $numero, CommandeRepository $commandes): Commande
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $commande = $commandes->findOneBy(['numero' => $numero]);
        if (!$commande || ($commande->getClient() !== $this->getUser() && !$this->isGranted('ROLE_GESTIONNAIRE'))) {
            throw $this->createNotFoundException();
        }
        return $commande;
    }
}
