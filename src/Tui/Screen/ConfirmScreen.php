<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Tui\Screen;

use PhpTui\Term\Event\CharKeyEvent;
use PhpTui\Term\Event\CodedKeyEvent;
use PhpTui\Term\KeyCode;
use PhpTui\Tui\Style\Modifier;
use PhpTui\Tui\Style\Style;
use PhpTui\Tui\Text\Line;
use PhpTui\Tui\Text\Span;

final class ConfirmScreen implements ScreenInterface
{
    private bool $confirmed = false;
    private bool $cancelled = false;

    /**
     * @param array<string, string> $summary key → value pairs to show
     */
    public function __construct(
        private readonly string $title,
        private readonly array $summary,
        private readonly string $migrationName = '',
    ) {
    }

    /** @return Line[] */
    public function getLines(): array
    {
        $bold = Style::default()->addModifier(Modifier::BOLD);
        $lines = [];

        $lines[] = Line::fromString('Проверьте данные:');
        $lines[] = Line::fromString('');

        foreach ($this->summary as $key => $value) {
            $lines[] = Line::fromSpans(
                Span::styled($key . ': ', $bold),
                Span::fromString((string) $value),
            );
        }

        if ($this->migrationName !== '') {
            $lines[] = Line::fromString('');
            $lines[] = Line::fromSpans(
                Span::styled('Файл: ', $bold),
                Span::fromString($this->migrationName),
            );
        }

        $lines[] = Line::fromString('');
        $lines[] = Line::fromSpans(
            Span::styled('Enter', $bold),
            Span::fromString(' сгенерировать  '),
            Span::styled('q / Esc', $bold),
            Span::fromString(' отмена'),
        );

        return $lines;
    }

    public function handleKey(object $event): void
    {
        if ($event instanceof CharKeyEvent && $event->char === 'q') {
            $this->cancelled = true;
            return;
        }

        if ($event instanceof CodedKeyEvent) {
            match ($event->code) {
                KeyCode::Enter => $this->confirmed = true,
                KeyCode::Esc => $this->cancelled = true,
                default => null,
            };
        }
    }

    public function isComplete(): bool
    {
        return $this->confirmed || $this->cancelled;
    }

    public function getResult(): mixed
    {
        return $this->cancelled ? null : true;
    }

    public function getTitle(): string
    {
        return $this->title;
    }
}
