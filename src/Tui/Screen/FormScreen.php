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
 * @phpstan-type Field array{name: string, label: string, placeholder: string}
 */
final class FormScreen implements ScreenInterface
{
    private int $activeField = 0;
    private bool $complete = false;
    private bool $cancelled = false;

    /** @var array<string, string> */
    private array $values = [];

    /**
     * @param Field[] $fields
     * @param string[] $context Context lines shown above fields (e.g. "Инфоблок: Каталог")
     */
    public function __construct(
        private readonly string $title,
        private readonly array $fields,
        private readonly array $context = [],
    ) {
        foreach ($fields as $field) {
            $this->values[$field['name']] = '';
        }
    }

    /** @return Line[] */
    public function getLines(): array
    {
        $bold = Style::default()->addModifier(Modifier::BOLD);
        $lines = [];

        foreach ($this->context as $line) {
            $lines[] = Line::fromString($line);
        }

        if (!empty($this->context)) {
            $lines[] = Line::fromString('');
        }

        foreach ($this->fields as $i => $field) {
            $value = $this->values[$field['name']];
            $cursor = $i === $this->activeField ? '_' : '';
            $placeholder = $value === '' ? $field['placeholder'] : '';
            $displayValue = $value !== '' ? $value . $cursor : ($placeholder . $cursor);

            $isActive = $i === $this->activeField;
            $lines[] = Line::fromSpans(
                $isActive
                    ? Span::styled($field['label'] . ':', $bold)
                    : Span::fromString($field['label'] . ':'),
                Span::fromString(' [' . $displayValue . ']'),
            );
        }

        $lines[] = Line::fromString('');
        $lines[] = Line::fromSpans(
            Span::styled('Tab', $bold),
            Span::fromString(' след. поле  '),
            Span::styled('Enter', $bold),
            Span::fromString(' продолжить  '),
            Span::styled('Esc', $bold),
            Span::fromString(' назад'),
        );

        return $lines;
    }

    public function handleKey(object $event): void
    {
        if ($event instanceof CharKeyEvent) {
            $this->values[$this->fields[$this->activeField]['name']] .= $event->char;
            return;
        }

        if ($event instanceof CodedKeyEvent) {
            match ($event->code) {
                KeyCode::Backspace => $this->backspace(),
                KeyCode::Tab => $this->nextField(),
                KeyCode::Enter => $this->tryComplete(),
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

        return $this->values;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    private function backspace(): void
    {
        $name = $this->fields[$this->activeField]['name'];
        $current = $this->values[$name];
        if ($current !== '') {
            $this->values[$name] = mb_substr($current, 0, -1);
        }
    }

    private function nextField(): void
    {
        $this->activeField = ($this->activeField + 1) % count($this->fields);
    }

    private function tryComplete(): void
    {
        if ($this->activeField < count($this->fields) - 1) {
            $this->nextField();
            return;
        }

        $this->complete = true;
    }
}
