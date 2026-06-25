<?php

declare(strict_types=1);

namespace YunaWeb\Tests\BxMigrations\Unit\Tui\Screen;

use PhpTui\Term\Event\CharKeyEvent;
use PhpTui\Term\Event\CodedKeyEvent;
use PhpTui\Term\KeyCode;
use PHPUnit\Framework\TestCase;
use YunaWeb\BxMigrations\Tui\Screen\FormScreen;

final class FormScreenTest extends TestCase
{
    private function makeScreen(): FormScreen
    {
        return new FormScreen('Форма', [
            ['name' => 'code', 'label' => 'Код', 'placeholder' => 'MY_CODE'],
            ['name' => 'name', 'label' => 'Название', 'placeholder' => 'Моё поле'],
        ]);
    }

    public function testInitialStateNotComplete(): void
    {
        $screen = $this->makeScreen();
        self::assertFalse($screen->isComplete());
    }

    public function testTypingBuildsValue(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CharKeyEvent::new('A'));
        $screen->handleKey(CharKeyEvent::new('B'));
        $screen->handleKey(CharKeyEvent::new('C'));

        // Enter on first field → moves to second
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));
        self::assertFalse($screen->isComplete());

        // Enter on last field → complete
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));
        self::assertTrue($screen->isComplete());

        $result = $screen->getResult();
        self::assertIsArray($result);
        self::assertSame('ABC', $result['code']);
    }

    public function testBackspaceDeletesLastChar(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CharKeyEvent::new('A'));
        $screen->handleKey(CharKeyEvent::new('B'));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Backspace));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));
        $screen->handleKey(CharKeyEvent::new('X'));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        $result = $screen->getResult();
        self::assertIsArray($result);
        self::assertSame('A', $result['code']);
        self::assertSame('X', $result['name']);
    }

    public function testBackspaceOnEmptyFieldDoesNothing(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Backspace));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        $result = $screen->getResult();
        self::assertIsArray($result);
        self::assertSame('', $result['code']);
    }

    public function testTabMovesToNextField(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CharKeyEvent::new('X'));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Tab));
        $screen->handleKey(CharKeyEvent::new('Y'));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        $result = $screen->getResult();
        self::assertIsArray($result);
        self::assertSame('X', $result['code']);
        self::assertSame('Y', $result['name']);
    }

    public function testTabWrapsToFirstField(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Tab)); // → field 1
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Tab)); // → field 0 (wrap)
        $screen->handleKey(CharKeyEvent::new('Z'));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        $result = $screen->getResult();
        self::assertSame('Z', $result['code']);
    }

    public function testEscCancels(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Esc));

        self::assertTrue($screen->isComplete());
        self::assertNull($screen->getResult());
    }

    public function testEnterOnFirstFieldMovesToSecond(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));
        self::assertFalse($screen->isComplete());
    }

    public function testSingleFieldFormCompletesOnEnter(): void
    {
        $screen = new FormScreen('Single', [
            ['name' => 'value', 'label' => 'Значение', 'placeholder' => '...'],
        ]);
        $screen->handleKey(CharKeyEvent::new('X'));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        self::assertTrue($screen->isComplete());
        self::assertSame(['value' => 'X'], $screen->getResult());
    }

    public function testGetLinesNotEmpty(): void
    {
        $screen = $this->makeScreen();
        self::assertNotEmpty($screen->getLines());
    }
}
