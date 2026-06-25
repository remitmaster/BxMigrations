<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Commands;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use YunaWeb\BxMigrations\Tui\Application as TuiApp;
use YunaWeb\BxMigrations\Tui\Wizard\HLBlockWizard;

final class MakeHLBlockCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this->setName('make:hlblock')
            ->setDescription('TUI wizard: создать HL-блок (Highload Block)');
    }

    protected function fire(InputInterface $input, OutputInterface $output): int
    {
        $wizard = new HLBlockWizard();
        (new TuiApp())->run($wizard, $this->migrator, $output);
        return self::SUCCESS;
    }
}
