<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Barrière parentale de l'espace Explorateur.
 * Dès qu'on ouvre une page /aventure, la session passe en « mode enfant » (voir ModeEnfantSubscriber) :
 * toutes les pages adultes renvoient vers /aventure tant qu'un adulte n'a pas répondu ici.
 * La réponse attendue reste dans la session (jamais dans la page) : un enfant ne peut pas la lire.
 */
class PorteParentController extends AbstractController
{
    /** Question à poser : le code parent du compte connecté, sinon un calcul d'adulte. ?calcul=1 = « code oublié ». */
    #[Route('/aventure/porte', name: 'porte_question', methods: ['GET'])]
    public function question(Request $request): JsonResponse
    {
        $session = $request->getSession();
        $user = $this->getUser();
        if ($user instanceof User && $user->getCodeParent() && !$request->query->getBoolean('calcul')) {
            $session->set('porte_attendu', $user->getCodeParent());
            return new JsonResponse(['type' => 'code', 'consigne' => 'Tape le code parent à 4 chiffres.']);
        }
        $a = random_int(13, 24);
        $b = random_int(6, 9);
        $session->set('porte_attendu', (string) ($a * $b));
        return new JsonResponse(['type' => 'calcul', 'consigne' => "Combien font $a × $b ?", 'code' => $user instanceof User && $user->getCodeParent()]);
    }

    #[Route('/aventure/porte', name: 'porte_verifier', methods: ['POST'])]
    public function verifier(Request $request): JsonResponse
    {
        $session = $request->getSession();
        $attendu = (string) $session->get('porte_attendu', '');
        $reponse = trim((string) $request->request->get('reponse', ''));
        if ($attendu !== '' && hash_equals($attendu, $reponse)) {
            $session->remove('porte_attendu');
            $session->remove('mode_enfant');
            return new JsonResponse(['ok' => true]);
        }
        $essais = $session->get('porte_essais', 0) + 1;
        $session->set('porte_essais', $essais);
        return new JsonResponse(['ok' => false, 'nouveau' => $essais % 3 === 0]);
    }

    /** Mon compte : choisir ou retirer le code parent. */
    #[Route('/compte/code-parent', name: 'compte_code_parent', methods: ['POST'])]
    public function enregistrer(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$this->isCsrfTokenValid('code_parent', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        /** @var User $user */
        $user = $this->getUser();
        $code = trim((string) $request->request->get('code'));
        if ($request->request->has('supprimer')) {
            $user->setCodeParent(null);
            $this->addFlash('succes', 'Code parent supprimé : un calcul d\'adulte sera demandé à la place.');
        } elseif (preg_match('/^\d{4}$/', $code)) {
            $user->setCodeParent($code);
            $this->addFlash('succes', 'Code parent enregistré.');
        } else {
            $this->addFlash('erreur', 'Le code parent doit contenir exactement 4 chiffres.');
        }
        $em->flush();
        return $this->redirectToRoute('compte', ['_fragment' => 'enfants']);
    }
}
