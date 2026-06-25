<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Tui\Screen;

use PhpTui\Term\Event\CodedKeyEvent;
use PhpTui\Term\KeyCode;
use PhpTui\Tui\Style\Modifier;
use PhpTui\Tui\Style\Style;
use PhpTui\Tui\Text\Line;
use PhpTui\Tui\Text\Span;

/**
 * @phpstan-type Item array{label: string, value: mixed}
 */
final class ListScreen implements ScreenInterface
{
    private int $selectedIndex = 0;
    private bool $complete = false;
    private bool $cancelled = false;

    /**
     * @param Item[] $items
     */
    public function __construct(
        private readonly string $title,
        private readonly array $items,
    ) {
    }

    /** @return Line[] */
    public function getLines(): array
    {
        $bold = Style::default()->addModifier(Modifier::BOLD);
        $lines = [];

        foreach ($this->items as $i => $item) {
            $prefix = $i === $this->selectedIndex ? '> ' : '  ';
            $lines[] = Line::fromString($prefix . $item['label']);
        }

        $lines[] = Line::fromString('');
        $lines[] = Line::fromSpans(
            Span::styled('↑↓', $bold),
            Span::fromString(' навигация  '),
            Span::styled('Enter', $bold),
            Span::fromString(' выбрать  '),
            Span::styled('Esc', $bold),
            Span::fromString(' назад'),
        );

        return $lines;
    }

    public function handleKey(object $event): void
    {
        if ($event instanceof CodedKeyEvent) {
            match ($event->code) {
                KeyCode::Up => $this->moveUp(),
                KeyCode::Down => $this->moveDown(),
                KeyCode::Enter => $this->complete = true,
                KeyCode::Esc => $this->cancelled = true,
                default => null,
            };
        }
    }

    public function isComplete(): bool
    {
        return $this->complete || $this->cancelled;
    }

    public function getResult(): mixed
    {
        if ($this->cancelled) {
            return null;
        }

        return $this->items[$this->selectedIndex]['value'] ?? null;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    private function moveUp(): void
    {
        if ($this->selectedIndex > 0) {
            $this->selectedIndex--;
        }
    }

    private function moveDown(): void
    {
        if ($this->selectedIndex < count($this->items) - 1) {
            $this->selectedIndex++;
        }
    }
}
