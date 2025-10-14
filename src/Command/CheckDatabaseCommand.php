<?php

namespace App\Command;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:check-database')]
class CheckDatabaseCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $connection = $this->entityManager->getConnection();
            $connection->connect();
            $output->writeln('Database connection successful!');
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $output->writeln('Database connection failed: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}