<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Commands;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use YunaWeb\BxMigrations\Tui\Application as TuiApp;
use YunaWeb\BxMigrations\Tui\Wizard\IBlockWizard;

final class MakeIBlockCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this->setName('make:iblock')
            ->setDescription('TUI wizard: создать инфоблок');
    }

    protected function fire(InputInterface $input, OutputInterface $output): int
    {
        $wizard = new IBlockWizard();
        (new TuiApp())->run($wizard, $this->migrator, $output);
        return self::SUCCESS;
    }
}
