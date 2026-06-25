<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use YunaWeb\BxMigrations\Migrator;

abstract class AbstractCommand extends Command
{
    private OutputInterface $output;

    public function __construct(protected Migrator $migrator)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->output = $output;
        $this->migrator->setOutput($output);
        return $this->fire($input, $output);
    }

    abstract protected function fire(InputInterface $input, OutputInterface $output): int;

    protected function message(string $text): void
    {
        $this->output->writeln($text);
    }

    protected function info(string $text): void
    {
        $this->output->writeln("<info>{$text}</info>");
    }

    protected function abort(string $text): void
    {
        $this->output->writeln("<error>{$text}</error>");
    }
}
