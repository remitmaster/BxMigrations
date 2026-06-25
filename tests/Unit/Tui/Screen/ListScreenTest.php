<?php

declare(strict_types=1);

namespace YunaWeb\Tests\BxMigrations\Unit\Tui\Screen;

use PhpTui\Term\Event\CharKeyEvent;
use PhpTui\Term\Event\CodedKeyEvent;
use PhpTui\Term\KeyCode;
use PHPUnit\Framework\TestCase;
use YunaWeb\BxMigrations\Tui\Screen\ListScreen;

final class ListScreenTest extends TestCase
{
    private function makeScreen(): ListScreen
    {
        return new ListScreen('Выберите тип', [
            ['label' => 'Строка', 'value' => 'string'],
            ['label' => 'Число', 'value' => 'integer'],
            ['label' => 'Файл', 'value' => 'file'],
        ]);
    }

    public function testInitialStateNotComplete(): void
    {
        $screen = $this->makeScreen();
        self::assertFalse($screen->isComplete());
    }

    public function testGetTitle(): void
    {
        $screen = $this->makeScreen();
        self::assertSame('Выберите тип', $screen->getTitle());
    }

    public function testEnterCompletesWithFirstItem(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        self::assertTrue($screen->isComplete());
        self::assertSame('string', $screen->getResult());
    }

    public function testDownThenEnterSelectsSecondItem(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Down));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        self::assertSame('integer', $screen->getResult());
    }

    public function testNavigationWrapsAtBottom(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Down));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Down));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Down)); // beyond last — stays at last
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        self::assertSame('file', $screen->getResult());
    }

    public function testUpAtTopStaysAtFirst(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Up)); // already at 0
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        self::assertSame('string', $screen->getResult());
    }

    public function testUpAfterDownGoesBack(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Down));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Up));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        self::assertSame('string', $screen->getResult());
    }

    public function testEscCancels(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Esc));

        self::assertTrue($screen->isComplete());
        self::assertNull($screen->getResult());
    }

    public function testGetLinesReturnsArray(): void
    {
        $screen = $this->makeScreen();
        $lines = $screen->getLines();
        self::assertNotEmpty($lines);
    }

    public function testCharKeyEventIgnored(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CharKeyEvent::new('a'));
        self::assertFalse($screen->isComplete());
    }
}
