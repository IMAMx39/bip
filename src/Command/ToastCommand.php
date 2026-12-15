<?php

declare(strict_types=1);

namespace Imamx95\Bip\Command;

use Imamx95\Bip\Mercure\ToastPublisher;
use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\ToastType;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Envoie un toast à un utilisateur par Mercure, pour essayer la configuration sans écrire de code :
 *
 *     bin/console bip:toast imam@exemple.fr "Export prêt" --type=success --action="Télécharger=/exports/42.csv"
 *
 * @internal
 */
#[AsCommand(name: self::NAME, description: 'Send a toast to a user through Mercure')]
final class ToastCommand extends Command
{
    public const NAME = 'bip:toast';

    public function __construct(
        private readonly ?ToastPublisher $publisher = null,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('user', InputArgument::REQUIRED, 'User identifier (getUserIdentifier())')
            ->addArgument('title', InputArgument::REQUIRED, 'Toast title')
            ->addOption('type', 't', InputOption::VALUE_REQUIRED, 'success, error, warning, info or loading', 'info')
            ->addOption('description', 'd', InputOption::VALUE_REQUIRED, 'Description, below the title')
            ->addOption('id', null, InputOption::VALUE_REQUIRED, 'Identifier: a visible toast with the same id is replaced')
            ->addOption('duration', null, InputOption::VALUE_REQUIRED, 'Display time in milliseconds (defaults to the one of the type)')
            ->addOption('persistent', null, InputOption::VALUE_NONE, 'Stay visible until dismissed')
            ->addOption('progress', null, InputOption::VALUE_REQUIRED, 'Progress bar, from 0 to 100')
            ->addOption('action', 'a', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Button, written as "Label=/url" (can be repeated)')
            ->addOption('locale', 'l', InputOption::VALUE_REQUIRED, 'Language used to translate the labels')
            ->setHelp(<<<'HELP'
                Sends a toast to the given user, on their private Mercure topic. It shows up if they are logged in
                and have a page open with <info>{{ bip_toaster() }}</info>.

                  <info>%command.full_name% user@example.com "Export ready" --type=success</info>
                  <info>%command.full_name% user@example.com "Importing products…" --type=loading --id=import --progress=40</info>
                  <info>%command.full_name% user@example.com "Invoice validated" -d "Sent to the customer" -a "Open=/invoices/118"</info>

                Requires bip.mercure (symfony/mercure-bundle).
                HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (null === $this->publisher) {
            $io->error('bip:toast requires Mercure: install symfony/mercure-bundle and enable bip.mercure (bip: { mercure: true }).');

            return Command::FAILURE;
        }

        $user = (string) $input->getArgument('user');

        try {
            $toast = $this->createToast($input);
            $topic = $this->publisher->topicFor($user);
            $this->publisher->push($user, $toast, self::stringOption($input, 'locale'));
        } catch (\InvalidArgumentException $e) {
            $io->error($e->getMessage());

            return Command::INVALID;
        } catch (\Throwable $e) {
            $io->error(\sprintf('Unable to send the toast to the Mercure hub%s: %s', null !== $this->publisher->getHubName() ? \sprintf(' "%s"', $this->publisher->getHubName()) : '', $e->getMessage()));

            return Command::FAILURE;
        }

        $io->success(\sprintf('Toast sent to %s (topic %s).', $user, $topic));

        return Command::SUCCESS;
    }

    private function createToast(InputInterface $input): Toast
    {
        $typeName = (string) self::stringOption($input, 'type');
        $type = ToastType::tryFrom($typeName) ?? throw new \InvalidArgumentException(\sprintf('Unknown type "%s": use success, error, warning, info or loading.', $typeName));

        $toast = Toast::create($type, (string) $input->getArgument('title'))
            ->description(self::stringOption($input, 'description'))
            ->id(self::stringOption($input, 'id'));

        if ($input->getOption('persistent')) {
            $toast = $toast->persistent();
        } elseif (null !== $duration = self::stringOption($input, 'duration')) {
            if (!ctype_digit($duration)) {
                throw new \InvalidArgumentException(\sprintf('The duration must be a number of milliseconds, "%s" given.', $duration));
            }
            $toast = $toast->duration((int) $duration);
        }

        if (null !== $progress = self::stringOption($input, 'progress')) {
            if (!is_numeric($progress)) {
                throw new \InvalidArgumentException(\sprintf('The progress must be a number from 0 to 100, "%s" given.', $progress));
            }
            $toast = $toast->progress((float) $progress);
        }

        /** @var list<string> $actions */
        $actions = $input->getOption('action');
        foreach ($actions as $action) {
            $parts = explode('=', $action, 2);
            if (2 !== \count($parts) || '' === trim($parts[0]) || '' === trim($parts[1])) {
                throw new \InvalidArgumentException(\sprintf('Invalid action "%s": use "Label=/url".', $action));
            }
            $toast = $toast->action(trim($parts[0]), trim($parts[1]));
        }

        return $toast;
    }

    private static function stringOption(InputInterface $input, string $name): ?string
    {
        $value = $input->getOption($name);

        return \is_string($value) && '' !== $value ? $value : null;
    }
}
