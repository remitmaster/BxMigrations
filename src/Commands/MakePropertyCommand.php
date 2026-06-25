<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Commands;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use YunaWeb\BxMigrations\Tui\Application as TuiApp;
use YunaWeb\BxMigrations\Tui\Wizard\PropertyWizard;

final class MakePropertyCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this->setName('make:property')
            ->setDescription('TUI wizard: создать свойство инфоблока');
    }

    protected function fire(InputInterface $input, OutputInterface $output): int
    {
        $wizard = new PropertyWizard();
        (new TuiApp())->run($wizard, $this->migrator, $output);
        return self::SUCCESS;
    }
}
