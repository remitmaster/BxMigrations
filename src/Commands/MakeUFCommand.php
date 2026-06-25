<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Commands;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use YunaWeb\BxMigrations\Tui\Application as TuiApp;
use YunaWeb\BxMigrations\Tui\Wizard\UserFieldWizard;

final class MakeUFCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this->setName('make:uf')
            ->setDescription('TUI wizard: создать пользовательское поле (UF)');
    }

    protected function fire(InputInterface $input, OutputInterface $output): int
    {
        $wizard = new UserFieldWizard();
        (new TuiApp())->run($wizard, $this->migrator, $output);
        return self::SUCCESS;
    }
}
