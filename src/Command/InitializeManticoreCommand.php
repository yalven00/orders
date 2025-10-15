<?php

namespace App\Command;

use App\Service\ManticoreSearchService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:initialize-manticore',
    description: 'Initialize Manticore Search index'
)]
class InitializeManticoreCommand extends Command
{
    public function __construct(
        private ManticoreSearchService $manticoreService
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $this->manticoreService->initializeIndex();
            $io->success('Manticore Search index initialized successfully!');
            
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Failed to initialize Manticore index: ' . $e->getMessage());
            
            return Command::FAILURE;
        }
    }
}