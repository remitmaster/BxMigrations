<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class MakeCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this->setName('make')
            ->setDescription('Создаёт файл миграции из шаблона')
            ->addArgument('name', InputArgument::REQUIRED, 'Имя миграции (snake_case)')
            ->addOption('template', 't', InputOption::VALUE_OPTIONAL, 'Шаблон', 'default')
            ->addOption('dir', 'd', InputOption::VALUE_OPTIONAL, 'Подпапка', '');
    }

    protected function fire(InputInterface $input, OutputInterface $output): int
    {
        $name = (string) $input->getArgument('name');
        $template = (string) $input->getOption('template');
        $subDir = (string) $input->getOption('dir');

        $fileName = $this->migrator->createMigration($name, $template, false, $subDir);
        $this->info("Создана миграция: {$fileName}");

        return Command::SUCCESS;
    }
}
