<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class ArchiveCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this->setName('archive')
            ->setDescription('Перемещает старые миграции в архивную папку')
            ->addOption('weeks', 'w', InputOption::VALUE_REQUIRED, 'Возраст миграций в неделях', 4);
    }

    protected function fire(InputInterface $input, OutputInterface $output): int
    {
        $weeks = (int) $input->getOption('weeks');
        $cutoff = new \DateTime("-{$weeks} weeks");

        $ran = $this->migrator->getRanMigrations();
        $toArchive = [];

        foreach ($ran as $migration) {
            if (preg_match('/^(\d{4})_(\d{2})_(\d{2})_/', $migration, $m)) {
                $migrationDate = \DateTime::createFromFormat('Y-m-d', "{$m[1]}-{$m[2]}-{$m[3]}");
                if ($migrationDate !== false && $migrationDate < $cutoff) {
                    $toArchive[] = $migration;
                }
            }
        }

        if (empty($toArchive)) {
            $this->info("Нет миграций старше {$weeks} нед. для архивации");
            return Command::SUCCESS;
        }

        $config = $this->migrator->getConfig();
        $archiveDir = rtrim($config['dir'], '/') . '/' . trim($config['dir_archive'], '/');

        $count = $this->migrator->moveMigrationFiles($toArchive, $archiveDir);
        $this->info("Перемещено в архив: {$count} файл(ов) → {$archiveDir}");

        return Command::SUCCESS;
    }
}
