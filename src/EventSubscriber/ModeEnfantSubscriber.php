<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Mode enfant : une fois entré dans /aventure, on n'en sort plus sans adulte.
 * Même en tapant une adresse ou avec le bouton « retour », une page adulte renvoie vers /aventure
 * qui ouvre la fenêtre « Demande à un adulte » (PorteParentController).
 */
class ModeEnfantSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['surRequete', 0]];
    }

    public function surRequete(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $request = $event->getRequest();
        $chemin = $request->getPathInfo();
        if (preg_match('#^/(_wdt|_profiler|_error|assets|uploads|favicon)#', $chemin)) {
            return;
        }
        $session = $request->hasSession() ? $request->getSession() : null;
        if (!$session) {
            return;
        }
        if (preg_match('#^/aventure(/|$)#', $chemin)) {
            // On vient d'entrer dans le mode explorateur : la page demandera « Qui joue ? » tout de suite.
            if (!$session->get('mode_enfant')) {
                $request->attributes->set('entree_explorateur', true);
            }
            $session->set('mode_enfant', true);
            return;
        }
        if ($session->get('mode_enfant') && $request->isMethod('GET')) {
            $event->setResponse(new RedirectResponse($request->getBasePath().'/aventure?sortie='.rawurlencode($request->getRequestUri())));
        }
    }
}
