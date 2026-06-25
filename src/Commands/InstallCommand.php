<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class InstallCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this->setName('install')
            ->setDescription('Создаёт таблицу миграций в базе данных');
    }

    protected function fire(InputInterface $input, OutputInterface $output): int
    {
        if ($this->migrator->install()) {
            $this->info('Таблица миграций успешно создана');
        } else {
            $this->info('Таблица миграций уже существует');
        }

        return Command::SUCCESS;
    }
}
