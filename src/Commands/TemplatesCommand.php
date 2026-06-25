<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class TemplatesCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this->setName('templates')
            ->setDescription('Список зарегистрированных шаблонов миграций');
    }

    protected function fire(InputInterface $input, OutputInterface $output): int
    {
        $templates = $this->migrator->getTemplates()->getTemplates();

        if (empty($templates)) {
            $this->info('Нет зарегистрированных шаблонов');
            return Command::SUCCESS;
        }

        $table = new Table($output);
        $table->setHeaders(['Название', 'Путь']);

        foreach ($templates as $name => $path) {
            $table->addRow([$name, $path]);
        }

        $table->render();

        return Command::SUCCESS;
    }
}
