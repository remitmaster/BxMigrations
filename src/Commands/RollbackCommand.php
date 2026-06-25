<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class RollbackCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this->setName('rollback')
            ->setDescription('Откатывает последнюю выполненную миграцию')
            ->addOption('hard', null, InputOption::VALUE_NONE, 'Удалить из лога без вызова down()')
            ->addOption('delete', null, InputOption::VALUE_NONE, 'Удалить файл миграции после отката');
    }

    protected function fire(InputInterface $input, OutputInterface $output): int
    {
        $ran = $this->migrator->getRanMigrations();

        if (empty($ran)) {
            $this->info('Нет выполненных миграций для отката');
            return Command::SUCCESS;
        }

        $last = end($ran);

        if ($input->getOption('hard')) {
            $this->migrator->removeSuccessfulMigrationFromLog($last);
            $this->info("Удалена из лога (без вызова down): {$last}");
        } else {
            $this->migrator->rollbackMigration($last);
            $this->info("Откатана: {$last}");
        }

        if ($input->getOption('delete')) {
            if ($this->migrator->deleteMigrationFile($last)) {
                $this->info("Файл удалён: {$last}");
            } else {
                $this->abort("Не удалось удалить файл: {$last}");
            }
        }

        return Command::SUCCESS;
    }
}
