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
#[AsCommand(name: self::NAME, description: 'Envoie un toast à un utilisateur par Mercure')]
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
            ->addArgument('user', InputArgument::REQUIRED, 'Identifiant de l\'utilisateur (getUserIdentifier())')
            ->addArgument('title', InputArgument::REQUIRED, 'Titre du toast')
            ->addOption('type', 't', InputOption::VALUE_REQUIRED, 'success, error, warning, info ou loading', 'info')
            ->addOption('description', 'd', InputOption::VALUE_REQUIRED, 'Description, sous le titre')
            ->addOption('id', null, InputOption::VALUE_REQUIRED, 'Identifiant : un toast déjà affiché avec cet id est remplacé')
            ->addOption('duration', null, InputOption::VALUE_REQUIRED, 'Durée d\'affichage en millisecondes (sinon celle du type)')
            ->addOption('persistent', null, InputOption::VALUE_NONE, 'Rester affiché jusqu\'à fermeture')
            ->addOption('progress', null, InputOption::VALUE_REQUIRED, 'Barre de progression, de 0 à 100')
            ->addOption('action', 'a', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Bouton, sous la forme "Libellé=/url" (répétable)')
            ->addOption('locale', 'l', InputOption::VALUE_REQUIRED, 'Langue de traduction des libellés')
            ->setHelp(<<<'HELP'
                Envoie un toast à l'utilisateur donné, sur son topic Mercure privé. Il s'affiche s'il a une page
                ouverte avec <info>{{ bip_toaster() }}</info> et qu'il est connecté.

                  <info>%command.full_name% imam@exemple.fr "Export prêt" --type=success</info>
                  <info>%command.full_name% imam@exemple.fr "Import des articles…" --type=loading --id=import --progress=40</info>
                  <info>%command.full_name% imam@exemple.fr "Facture validée" -d "Envoyée au client" -a "Ouvrir=/factures/118"</info>

                Demande bip.mercure (symfony/mercure-bundle).
                HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (null === $this->publisher) {
            $io->error('bip:toast demande Mercure : installez symfony/mercure-bundle et activez bip.mercure (bip: { mercure: true }).');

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
            $io->error(\sprintf('Envoi impossible au hub Mercure%s : %s', null !== $this->publisher->getHubName() ? \sprintf(' "%s"', $this->publisher->getHubName()) : '', $e->getMessage()));

            return Command::FAILURE;
        }

        $io->success(\sprintf('Toast envoyé à %s (topic %s).', $user, $topic));

        return Command::SUCCESS;
    }

    private function createToast(InputInterface $input): Toast
    {
        $typeName = (string) self::stringOption($input, 'type');
        $type = ToastType::tryFrom($typeName) ?? throw new \InvalidArgumentException(\sprintf('Type "%s" inconnu : success, error, warning, info ou loading.', $typeName));

        $toast = Toast::create($type, (string) $input->getArgument('title'))
            ->description(self::stringOption($input, 'description'))
            ->id(self::stringOption($input, 'id'));

        if ($input->getOption('persistent')) {
            $toast = $toast->persistent();
        } elseif (null !== $duration = self::stringOption($input, 'duration')) {
            if (!ctype_digit($duration)) {
                throw new \InvalidArgumentException(\sprintf('La durée doit être un nombre de millisecondes, "%s" donné.', $duration));
            }
            $toast = $toast->duration((int) $duration);
        }

        if (null !== $progress = self::stringOption($input, 'progress')) {
            if (!is_numeric($progress)) {
                throw new \InvalidArgumentException(\sprintf('La progression doit être un nombre de 0 à 100, "%s" donné.', $progress));
            }
            $toast = $toast->progress((float) $progress);
        }

        /** @var list<string> $actions */
        $actions = $input->getOption('action');
        foreach ($actions as $action) {
            $parts = explode('=', $action, 2);
            if (2 !== \count($parts) || '' === trim($parts[0]) || '' === trim($parts[1])) {
                throw new \InvalidArgumentException(\sprintf('Action "%s" invalide : utilisez "Libellé=/url".', $action));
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
