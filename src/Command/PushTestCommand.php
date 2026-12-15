<?php

declare(strict_types=1);

namespace App\Command;

use App\Push\FcmClient;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Schickt eine Test-Push direkt an ein einzelnes Geraet (FID bzw. FCM-Token) – ohne Topic-Abo und ohne News.
 */
#[AsCommand(name: 'app:push:test', description: 'Sendet eine Test-Push an ein einzelnes Geraet (FID).')]
class PushTestCommand extends Command
{
    public function __construct(private readonly FcmClient $fcm)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('token', InputArgument::REQUIRED, 'Firebase Installation ID (vollstaendig, siehe tl_app_device.token)')
            ->addOption('title', null, InputOption::VALUE_REQUIRED, 'Titel', 'Test-Push')
            ->addOption('body', null, InputOption::VALUE_REQUIRED, 'Text', 'Die Push-Benachrichtigung funktioniert.')
            ->addOption('news', null, InputOption::VALUE_REQUIRED, 'News-ID: ein Tipp auf die Mitteilung oeffnet diese News');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!$this->fcm->isConfigured()) {
            $io->error('Push ist nicht eingerichtet (fcm_project_id / fcm_service_account_file leer).');

            return Command::FAILURE;
        }

        $message = [
            'token' => (string) $input->getArgument('token'),
            'notification' => [
                'title' => (string) $input->getOption('title'),
                'body' => (string) $input->getOption('body'),
            ],
        ];

        $newsId = $input->getOption('news');
        if (null !== $newsId) {
            if (!ctype_digit((string) $newsId)) {
                $io->error('--news erwartet eine numerische News-ID.');

                return Command::FAILURE;
            }
            $message['data'] = ['newsId' => (string) $newsId];
        }

        try {
            $this->fcm->send($message);
        } catch (\Throwable $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $io->success('Von FCM angenommen. Die Mitteilung sollte in wenigen Sekunden auf dem Geraet erscheinen.');

        return Command::SUCCESS;
    }
}
