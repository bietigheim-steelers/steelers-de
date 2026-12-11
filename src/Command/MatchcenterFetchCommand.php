<?php

declare(strict_types=1);

namespace App\Command;

use App\Matchcenter\MatchcenterStore;
use App\Matchcenter\MatchcenterUpdater;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:matchcenter:fetch', description: 'Fragt ein Spiel sofort bei der Live-Daten-API ab.')]
class MatchcenterFetchCommand extends Command
{
    public function __construct(
        private readonly MatchcenterStore $store,
        private readonly MatchcenterUpdater $updater,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('id', InputArgument::REQUIRED, 'Spiel-ID (tl_tilastot_client_games.id)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $id = (int) $input->getArgument('id');

        $game = $this->store->game($id);
        if ($game === null) {
            $io->error('Spiel nicht gefunden.');

            return Command::FAILURE;
        }

        if (!$this->updater->update($game, $this->store->find($id))) {
            $io->error('Abruf fehlgeschlagen, Details im Log.');

            return Command::FAILURE;
        }

        $io->success(sprintf('Spiel %d gespeichert (%s).', $id, $this->store->find($id)['state']));

        return Command::SUCCESS;
    }
}
