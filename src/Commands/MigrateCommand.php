<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class MigrateCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this->setName('migrate')
            ->setDescription('Запускает непримененные миграции')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Показать список без выполнения');
    }

    protected function fire(InputInterface $input, OutputInterface $output): int
    {
        $migrations = $this->migrator->getMigrationsToRun();

        if (empty($migrations)) {
            $this->info('Нет новых миграций для выполнения');
            return Command::SUCCESS;
        }

        if ($input->getOption('dry-run')) {
            $this->info('Будут выполнены (' . count($migrations) . '):');
            foreach ($migrations as $migration) {
                $this->message("  {$migration}");
            }
            return Command::SUCCESS;
        }

        $ran = $this->migrator->runMigrations();
        $this->info('Выполнено миграций: ' . count($ran));

        return Command::SUCCESS;
    }
}
