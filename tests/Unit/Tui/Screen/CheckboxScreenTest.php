<?php

declare(strict_types=1);

namespace YunaWeb\Tests\BxMigrations\Unit\Tui\Screen;

use PhpTui\Term\Event\CharKeyEvent;
use PhpTui\Term\Event\CodedKeyEvent;
use PhpTui\Term\KeyCode;
use PHPUnit\Framework\TestCase;
use YunaWeb\BxMigrations\Tui\Screen\CheckboxScreen;

final class CheckboxScreenTest extends TestCase
{
    private function makeScreen(bool $hasSortField = false): CheckboxScreen
    {
        return new CheckboxScreen('Опции', [
            ['label' => 'Множественное', 'key' => 'multiple', 'default' => false],
            ['label' => 'Обязательное', 'key' => 'required', 'default' => true],
        ], $hasSortField);
    }

    public function testInitialStateNotComplete(): void
    {
        self::assertFalse($this->makeScreen()->isComplete());
    }

    public function testDefaultValuesReflectedInResult(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        $result = $screen->getResult();
        self::assertIsArray($result);
        self::assertFalse($result['multiple']);
        self::assertTrue($result['required']);
    }

    public function testSpaceTogglesCurrentItem(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CharKeyEvent::new(' ')); // toggle 'multiple' → true
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        $result = $screen->getResult();
        self::assertIsArray($result);
        self::assertTrue($result['multiple']);
    }

    public function testSpaceTogglesOff(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CharKeyEvent::new(' ')); // → true
        $screen->handleKey(CharKeyEvent::new(' ')); // → false again
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        $result = $screen->getResult();
        self::assertFalse($result['multiple']);
    }

    public function testDownThenSpaceTogglesSecondItem(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Down));
        $screen->handleKey(CharKeyEvent::new(' ')); // toggle 'required' → false
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        $result = $screen->getResult();
        self::assertFalse($result['required']);
    }

    public function testEscCancels(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Esc));

        self::assertTrue($screen->isComplete());
        self::assertNull($screen->getResult());
    }

    public function testSortFieldDefaultIs500(): void
    {
        $screen = $this->makeScreen(hasSortField: true);
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        $result = $screen->getResult();
        self::assertIsArray($result);
        self::assertSame(500, $result['sort']);
    }

    public function testSortFieldTyping(): void
    {
        $screen = $this->makeScreen(hasSortField: true);
        // Navigate to sort field (index 2)
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Down));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Down));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter)); // enter sort editing
        $screen->handleKey(CharKeyEvent::new('1'));
        $screen->handleKey(CharKeyEvent::new('0'));
        $screen->handleKey(CharKeyEvent::new('0'));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter)); // finish editing + complete

        $result = $screen->getResult();
        self::assertIsArray($result);
        self::assertSame(100, $result['sort']);
    }

    public function testSortValueCappedAt7Chars(): void
    {
        $screen = $this->makeScreen(hasSortField: true);
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Down));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Down));
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter)); // enter editing
        foreach (range(1, 10) as $i) {
            $screen->handleKey(CharKeyEvent::new((string) ($i % 10)));
        }
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter)); // finish + complete

        $result = $screen->getResult();
        // sort value string max 7 chars → max 7-digit number
        self::assertLessThanOrEqual(9999999, $result['sort']);
    }

    public function testNavigationDoesNotGoAboveZero(): void
    {
        $screen = $this->makeScreen();
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Up));
        $screen->handleKey(CharKeyEvent::new(' ')); // should still toggle first item
        $screen->handleKey(CodedKeyEvent::new(KeyCode::Enter));

        $result = $screen->getResult();
        self::assertTrue($result['multiple']);
    }

    public function testGetLinesNotEmpty(): void
    {
        self::assertNotEmpty($this->makeScreen()->getLines());
    }
}
