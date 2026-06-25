<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Tui;

use PhpTui\Term\Actions;
use PhpTui\Term\Event\CharKeyEvent;
use PhpTui\Term\Terminal;
use PhpTui\Tui\DisplayBuilder;
use PhpTui\Tui\Extension\Core\Widget\BlockWidget;
use PhpTui\Tui\Extension\Core\Widget\Buffer\BufferContext;
use PhpTui\Tui\Extension\Core\Widget\BufferWidget;
use PhpTui\Tui\Extension\Core\Widget\ParagraphWidget;
use PhpTui\Tui\Text\Text;
use PhpTui\Tui\Text\Title;
use PhpTui\Tui\Widget\Borders;
use Symfony\Component\Console\Output\OutputInterface;
use YunaWeb\BxMigrations\Helpers;
use YunaWeb\BxMigrations\Migrator;
use YunaWeb\BxMigrations\Tui\Screen\ScreenInterface;
use YunaWeb\BxMigrations\Tui\Wizard\WizardInterface;

final class Application
{
    public function run(WizardInterface $wizard, Migrator $migrator, OutputInterface $output): void
    {
        $terminal = Terminal::new();
        $terminal->enableRawMode();
        $terminal->execute(Actions::alternateScreenEnable());
        $terminal->execute(Actions::cursorHide());

        $display = DisplayBuilder::default()->build();

        $answers = [];
        $quit = false;

        try {
            while (!$quit) {
                $steps = $wizard->buildSteps($answers);
                $stepIndex = count($answers);

                if ($stepIndex >= count($steps)) {
                    break;
                }

                $screen = $steps[$stepIndex];

                while (!$screen->isComplete()) {
                    $display->draw($this->buildWidget($screen));

                    $event = $terminal->events()->next();
                    if ($event === null) {
                        continue;
                    }

                    if ($event instanceof CharKeyEvent && $event->char === 'q') {
                        $quit = true;
                        break;
                    }

                    $screen->handleKey($event);
                }

                if ($quit) {
                    break;
                }

                if ($screen->isComplete()) {
                    $result = $screen->getResult();

                    if ($result === null) {
                        if (!empty($answers)) {
                            array_pop($answers);
                        } else {
                            $quit = true;
                        }
                    } else {
                        $answers[] = $result;
                    }
                }
            }
        } finally {
            $terminal->execute(Actions::cursorShow());
            $terminal->execute(Actions::alternateScreenDisable());
            $terminal->disableRawMode();
        }

        if ($quit) {
            $output->writeln('<comment>Отменено.</comment>');
            return;
        }

        $data = $wizard->buildMigrationData($answers);
        $name = preg_replace('/[^a-z0-9_]/i', '_', $wizard->getMigrationName($answers));

        $timestamp = date('Y_m_d_His') . '_' . substr((string) (int) (microtime(true) * 1000000), -6);
        $fileName = "{$timestamp}_{$name}.php";
        $className = Helpers::studly("{$name}_{$timestamp}");

        $content = $wizard->buildContent($className, $data);

        $config = $migrator->getConfig();
        $dir = rtrim($config['dir'], '/');
        $storage = $migrator->getFileStorage();
        $storage->createDirIfItDoesNotExist($dir);
        $storage->putContent("{$dir}/{$fileName}", $content);

        $output->writeln("<info>Создан файл миграции: {$fileName}</info>");
    }

    private function buildWidget(ScreenInterface $screen): BufferWidget
    {
        return BufferWidget::new(function (BufferContext $ctx) use ($screen): void {
            $block = BlockWidget::default();
            $block->borders = Borders::ALL;
            $block->titles = [Title::fromString($screen->getTitle())];
            $block->widget = ParagraphWidget::fromText(Text::fromLines(...$screen->getLines()));
            $ctx->draw($block);
        });
    }
}
