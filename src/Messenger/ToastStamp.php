<?php

declare(strict_types=1);

namespace Imamx95\Bip\Messenger;

use Imamx95\Bip\Toast\Toast;
use Symfony\Component\Messenger\Stamp\StampInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Toast shown automatically to a user when the message has been processed,
 * or when its processing has failed for good (no more retries).
 *
 *     $stamp = new ToastStamp($user,
 *         success: Toast::success('Export ready')->action('Download', $url),
 *         failure: Toast::error('The export failed'),
 *     );
 *
 *     $this->toast(Toast::loading('Exporting…')->id($stamp->getId()));
 *     $bus->dispatch(new ExportClients($id), [$stamp]);
 *
 * The loading toast then morphs into a success or an error, without any code in the handler.
 * Requires bip.mercure: the toast arrives through Mercure, from the worker.
 *
 * The stamp travels with the message: it only keeps the user identifier.
 */
final class ToastStamp implements StampInterface
{
    private readonly string $user;
    private readonly string $id;
    private readonly ?Toast $success;
    private readonly ?Toast $failure;

    /**
     * @param string|UserInterface $user    user, or their identifier (getUserIdentifier())
     * @param Toast|null           $success toast shown when the message has been processed
     * @param Toast|null           $failure toast shown when the processing has failed for good
     * @param string|null          $id      id shared by the toasts that have none; generated if null
     * @param string|null          $locale  language of the translatable messages (there is no request in a worker)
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
            throw new \InvalidArgumentException('The user identifier cannot be empty.');
        }
        if (null === $success && null === $failure) {
            throw new \InvalidArgumentException('A ToastStamp needs a success toast, a failure toast, or both.');
        }

        $this->id = $id ?? 'bip-messenger-'.bin2hex(random_bytes(8));
        // Same id for success and failure: a loading toast with this id morphs into one or the other
        $this->success = null === $success?->getId() ? $success?->id($this->id) : $success;
        $this->failure = null === $failure?->getId() ? $failure?->id($this->id) : $failure;
    }

    public function getUser(): string
    {
        return $this->user;
    }

    /**
     * Id of the toasts: give it to the loading toast shown when dispatching the message.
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
