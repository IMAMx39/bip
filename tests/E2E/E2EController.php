<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\E2E;

use Imamx95\Bip\Controller\ToastTrait;
use Imamx95\Bip\Toast\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Pages de l'application de bout en bout. Chaque action correspond à un scénario de assets/e2e.
 */
#[Route('/{_locale}', requirements: ['_locale' => 'fr|en'])]
final class E2EController extends AbstractController
{
    use ToastTrait;

    #[Route('/', name: 'home', methods: ['GET'])]
    public function home(): Response
    {
        return $this->render('home.html.twig');
    }

    #[Route('/autre', name: 'other', methods: ['GET'])]
    public function other(): Response
    {
        return $this->render('other.html.twig');
    }

    /** Formulaire classique : toast et flash en session, puis redirection 303. */
    #[Route('/enregistrer', name: 'save', methods: ['POST'])]
    public function save(): Response
    {
        $this->toast(Toast::success('Facture validée')->description('Envoyée à compta@client.fr'));
        $this->addFlash('warning', 'Stock bas');

        return $this->redirectToRoute('home', [], Response::HTTP_SEE_OTHER);
    }

    /** Lien GET qui pose un flash puis redirige : sert au changement de langue. */
    #[Route('/flash', name: 'flash', methods: ['GET'])]
    public function flash(): Response
    {
        $this->addFlash('success', 'Flash');

        return $this->redirectToRoute('home');
    }

    #[Route('/panier', name: 'stream', methods: ['POST'])]
    public function addToCart(): Response
    {
        return $this->toastStream(Toast::info('Ajouté au panier'));
    }

    #[Route('/supprimer', name: 'delete', methods: ['POST'])]
    public function delete(): Response
    {
        $this->addFlash('success', 'Devis supprimé');

        return $this->redirectToRoute('home', [], Response::HTTP_SEE_OTHER);
    }

    /** Toast persistant avec un lien d'action : il ne doit jamais être préchargé au survol. */
    #[Route('/avec-action', name: 'with_action', methods: ['GET'])]
    public function withAction(): Response
    {
        $this->toast(Toast::warning('Vous agissez en tant que Paul')->persistent()->action('Quitter', $this->generateUrl('action_target')));

        return $this->redirectToRoute('home');
    }

    #[Route('/cible-action', name: 'action_target', methods: ['GET'])]
    public function actionTarget(): Response
    {
        return $this->render('other.html.twig');
    }

    /** Exception métier listée dans bip.exceptions. */
    #[Route('/commander', name: 'order', methods: ['POST'])]
    public function order(): Response
    {
        throw new \DomainException('Plus que 2 articles en stock.');
    }

    /** Réponses d'erreur en HTML, comme les pages d'erreur de Symfony. */
    #[Route('/erreur/{status}', name: 'error', requirements: ['status' => '401|403|500'], methods: ['POST'])]
    public function error(int $status): Response
    {
        return new Response('<!DOCTYPE html><html><body><h1>Page d\'erreur '.$status.'</h1></body></html>', $status);
    }
}
