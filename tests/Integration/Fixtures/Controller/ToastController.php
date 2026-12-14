<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Integration\Fixtures\Controller;

use Imamx95\Bip\Controller\ToastTrait;
use Imamx95\Bip\Tests\Integration\Fixtures\Exception\OrderLocked;
use Imamx95\Bip\Tests\Integration\Fixtures\Exception\OutOfStock;
use Imamx95\Bip\Toast\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Contrôleur de test : enregistre des toasts, redirige, rend la page ou répond en Turbo Stream.
 */
final class ToastController extends AbstractController
{
    use ToastTrait;

    public function save(): Response
    {
        $this->toast(Toast::success('Facture validée')->description('Envoyée à compta@client.fr'));
        $this->addFlash('warning', 'Stock bas');

        return $this->redirectToRoute('page', [], Response::HTTP_SEE_OTHER);
    }

    public function page(): Response
    {
        return $this->render('page.html.twig');
    }

    public function addToCart(): Response
    {
        return $this->toastStream(Toast::info('Ajouté au panier'));
    }

    public function fail(string $kind): Response
    {
        throw match ($kind) {
            'stock' => new OutOfStock('Plus que 2 articles en stock.'),
            'locked' => new OrderLocked(),
            default => new \RuntimeException('Base de données indisponible'),
        };
    }
}
