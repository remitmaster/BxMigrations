<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class StatusCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this->setName('status')
            ->setDescription('Статус миграций: последние выполненные и новые');
    }

    protected function fire(InputInterface $input, OutputInterface $output): int
    {
        $ran = $this->migrator->getRanMigrations();
        $pending = $this->migrator->getMigrationsToRun();

        $statusCount = (int) ($this->migrator->getConfig()['status_count'] ?? 20);
        $recentRan = array_slice($ran, -$statusCount);

        $table = new Table($output);
        $table->setHeaders(['Статус', 'Миграция']);

        foreach ($recentRan as $migration) {
            $table->addRow(['<info>✓ выполнена</info>', $migration]);
        }

        foreach ($pending as $migration) {
            $table->addRow(['<comment>○ ожидает</comment>', $migration]);
        }

        $table->render();

        return Command::SUCCESS;
    }
}
