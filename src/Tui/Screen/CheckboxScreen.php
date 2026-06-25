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

/**
 * @phpstan-type Option array{label: string, key: string, default: bool}
 */
final class CheckboxScreen implements ScreenInterface
{
    private int $activeIndex = 0;
    private bool $complete = false;
    private bool $cancelled = false;

    /** @var array<string, bool> */
    private array $checked = [];

    private string $sortValue = '500';
    private bool $editingSort = false;

    /**
     * @param Option[] $options
     */
    public function __construct(
        private readonly string $title,
        private readonly array $options,
        private readonly bool $hasSortField = false,
    ) {
        foreach ($options as $opt) {
            $this->checked[$opt['key']] = $opt['default'];
        }
    }

    /** @return Line[] */
    public function getLines(): array
    {
        $bold = Style::default()->addModifier(Modifier::BOLD);
        $lines = [];

        foreach ($this->options as $i => $opt) {
            $isActive = !$this->editingSort && $i === $this->activeIndex;
            $marker = $this->checked[$opt['key']] ? '[x]' : '[ ]';
            $prefix = $isActive ? '> ' : '  ';
            $lines[] = Line::fromSpans(
                Span::fromString($prefix),
                $isActive ? Span::styled($marker, $bold) : Span::fromString($marker),
                Span::fromString(' ' . $opt['label']),
            );
        }

        if ($this->hasSortField) {
            $sortIndex = count($this->options);
            $isActive = $this->editingSort || $this->activeIndex === $sortIndex;
            $cursor = $this->editingSort ? '_' : '';
            $lines[] = Line::fromSpans(
                Span::fromString($isActive ? '> ' : '  '),
                $isActive ? Span::styled('Сортировка:', $bold) : Span::fromString('Сортировка:'),
                Span::fromString(' [' . $this->sortValue . $cursor . ']'),
            );
        }

        $lines[] = Line::fromString('');
        $lines[] = Line::fromSpans(
            Span::styled('Space', $bold),
            Span::fromString(' тоглить  '),
            Span::styled('↑↓', $bold),
            Span::fromString(' навигация  '),
            Span::styled('Enter', $bold),
            Span::fromString(' продолжить  '),
            Span::styled('Esc', $bold),
            Span::fromString(' назад'),
        );

        return $lines;
    }

    public function handleKey(object $event): void
    {
        if ($this->editingSort) {
            $this->handleSortKey($event);
            return;
        }

        if ($event instanceof CharKeyEvent && $event->char === ' ') {
            $this->toggleCurrent();
            return;
        }

        if ($event instanceof CodedKeyEvent) {
            $totalItems = count($this->options) + ($this->hasSortField ? 1 : 0);
            match ($event->code) {
                KeyCode::Up => $this->activeIndex = max(0, $this->activeIndex - 1),
                KeyCode::Down => $this->activeIndex = min($totalItems - 1, $this->activeIndex + 1),
                KeyCode::Enter => $this->tryEnterOrComplete(),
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

        $result = $this->checked;

        if ($this->hasSortField) {
            $result['sort'] = (int) ($this->sortValue ?: '500');
        }

        return $result;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    private function toggleCurrent(): void
    {
        if (!isset($this->options[$this->activeIndex])) {
            return;
        }

        $key = $this->options[$this->activeIndex]['key'];
        $this->checked[$key] = !$this->checked[$key];
    }

    private function tryEnterOrComplete(): void
    {
        $sortIndex = count($this->options);
        if ($this->hasSortField && $this->activeIndex === $sortIndex) {
            $this->editingSort = true;
            $this->sortValue = '';
            return;
        }

        $this->complete = true;
    }

    private function finishSortEditing(): void
    {
        $this->editingSort = false;
        $this->complete = true;
    }

    private function handleSortKey(object $event): void
    {
        if ($event instanceof CharKeyEvent && ctype_digit($event->char)) {
            if (strlen($this->sortValue) < 7) {
                $this->sortValue .= $event->char;
            }
            return;
        }

        if ($event instanceof CodedKeyEvent) {
            match ($event->code) {
                KeyCode::Backspace => $this->sortValue = mb_substr($this->sortValue, 0, -1),
                KeyCode::Enter => $this->finishSortEditing(),
                KeyCode::Esc => $this->editingSort = false,
                default => null,
            };
        }
    }
}
