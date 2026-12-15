<?php

declare(strict_types=1);

namespace Imamx95\Bip\Mercure;

use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use Symfony\Component\Mercure\HubRegistry;
use Symfony\Component\Mercure\ProtocolVersion;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Affiche un toast en temps réel chez un utilisateur, sans requête de sa part :
 * depuis un worker Messenger, une commande, un listener…
 *
 *     $publisher->push($user, Toast::success('Export prêt')->id('export-42')->action('Télécharger', $url));
 *
 * Le toast passe par Mercure, sur un topic privé propre à l'utilisateur ; {{ bip_toaster() }}
 * s'y abonne automatiquement quand l'utilisateur est connecté.
 */
final class ToastPublisher
{
    public const USER_PLACEHOLDER = '{user}';

    public function __construct(
        private readonly HubRegistry $hubs,
        private readonly Toaster $toaster,
        private readonly string $topic = 'bip/toasts/{user}',
        private readonly ?string $hub = null,
    ) {
        if (!str_contains($topic, self::USER_PLACEHOLDER)) {
            throw new \InvalidArgumentException(\sprintf('The Mercure topic of Bip must contain %s, "%s" given.', self::USER_PLACEHOLDER, $topic));
        }
    }

    /**
     * @param string|UserInterface $user   utilisateur, ou son identifiant (getUserIdentifier())
     * @param Toast|list<Toast>    $toasts
     * @param string|null          $locale langue de traduction des messages (pas de requête dans un worker)
     */
    public function push(string|UserInterface $user, Toast|array $toasts, ?string $locale = null): void
    {
        $payloads = [];
        foreach (\is_array($toasts) ? $toasts : [$toasts] as $toast) {
            foreach ($toast->getActions() as $action) {
                if ($action->needsToken()) {
                    throw new \LogicException(\sprintf('The action "%s" needs a CSRF token, which cannot be generated outside a request: use a GET action, or an already generated CSRF token.', $action->url));
                }
            }
            $payloads[] = $this->toaster->normalize($toast, $locale);
        }

        if ([] === $payloads) {
            return;
        }

        $topic = $this->topicFor($user);
        foreach ($payloads as $data) {
            $this->toaster->record($data, 'mercure');
        }

        $this->hubs->getHub($this->hub)->publish(new Update(
            $topic,
            json_encode($payloads, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES),
            private: true,
        ));
    }

    /**
     * Topic privé de l'utilisateur.
     */
    public function topicFor(string|UserInterface $user): string
    {
        $identifier = $user instanceof UserInterface ? $user->getUserIdentifier() : $user;
        if ('' === $identifier) {
            throw new \InvalidArgumentException('The user identifier cannot be empty.');
        }

        return str_replace(self::USER_PLACEHOLDER, rawurlencode($identifier), $this->topic);
    }

    public function getHubName(): ?string
    {
        return $this->hub;
    }

    public function getPublicUrl(): string
    {
        return $this->hubs->getHub($this->hub)->getPublicUrl();
    }

    /**
     * Version du protocole Mercure du hub : « 1.0 » (abonnement par match=) ou « 0.x » (topic=).
     * symfony/mercure ne la connaît que depuis sa prise en charge du protocole 1.0 : avant, c'est 0.x.
     */
    public function getProtocolVersion(): string
    {
        if (!enum_exists(ProtocolVersion::class)) {
            return '0.x';
        }

        return $this->hubs->getHub($this->hub)->getProtocolVersion()->value;
    }
}
