<?php

declare(strict_types=1);

namespace Imamx95\Bip\Messenger;

use Imamx95\Bip\Toast\Toast;
use Symfony\Component\Messenger\Stamp\StampInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Toast affiché automatiquement chez un utilisateur quand le message a été traité,
 * ou quand son traitement a définitivement échoué (plus de nouvelle tentative).
 *
 *     $stamp = new ToastStamp($user,
 *         success: Toast::success('Export prêt')->action('Télécharger', $url),
 *         failure: Toast::error('L\'export a échoué'),
 *     );
 *
 *     $this->toast(Toast::loading('Export en cours…')->id($stamp->getId()));
 *     $bus->dispatch(new ExportClients($id), [$stamp]);
 *
 * Le toast de chargement se transforme alors en succès ou en erreur, sans code dans le handler.
 * Demande bip.mercure : le toast arrive par Mercure, depuis le worker.
 *
 * Le stamp voyage avec le message : il ne garde que l'identifiant de l'utilisateur.
 */
final class ToastStamp implements StampInterface
{
    private readonly string $user;
    private readonly string $id;
    private readonly ?Toast $success;
    private readonly ?Toast $failure;

    /**
     * @param string|UserInterface $user    utilisateur, ou son identifiant (getUserIdentifier())
     * @param Toast|null           $success toast affiché quand le message a été traité
     * @param Toast|null           $failure toast affiché quand le traitement a définitivement échoué
     * @param string|null          $id      id commun aux toasts qui n'en ont pas ; généré si null
     * @param string|null          $locale  langue des messages traduisibles (pas de requête dans un worker)
     */
    public function __construct(
        string|UserInterface $user,
        ?Toast $success = null,
        ?Toast $failure = null,
        ?string $id = null,
        private readonly ?string $locale = null,
    ) {
        $this->user = $user instanceof UserInterface ? $user->getUserIdentifier() : $user;
        if ('' === $this->user) {
            throw new \InvalidArgumentException('Identifiant d\'utilisateur vide.');
        }
        if (null === $success && null === $failure) {
            throw new \InvalidArgumentException('Un ToastStamp a besoin d\'un toast de succès, d\'échec, ou des deux.');
        }

        $this->id = $id ?? 'bip-messenger-'.bin2hex(random_bytes(8));
        // Même id pour le succès et l'échec : un toast de chargement de même id se transforme en l'un ou l'autre
        $this->success = null === $success?->getId() ? $success?->id($this->id) : $success;
        $this->failure = null === $failure?->getId() ? $failure?->id($this->id) : $failure;
    }

    public function getUser(): string
    {
        return $this->user;
    }

    /**
     * Id des toasts : à donner au toast de chargement affiché au moment du dispatch.
     */
    public function getId(): string
    {
        return $this->id;
    }

    public function getSuccess(): ?Toast
    {
        return $this->success;
    }

    public function getFailure(): ?Toast
    {
        return $this->failure;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }
}
