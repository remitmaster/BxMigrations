# yunaweb/bx-migrations — CLAUDE.md

## Что это

Переработка `arrilot/bitrix-migrations` под PHP 8.3+, D7 API и TUI wizard.  
Пакет для управления миграциями структуры БД в Битрикс-проектах.

## Ключевые файлы для понимания

- `SPEC.md` — полная спецификация: интерфейсы, команды, TUI, конструкторы
- `PLAN.md` — карта разработки с фазами и задачами
- `SESSION.md` — текущий прогресс сессии

## Контекст оригинала

Оригинал: `arrilot/bitrix-migrations` (заброшен).  
Полный анализ оригинала: `/Users/anastasiayunalieva/Work/RefacctoringBitrixLibs/bitrix-migrations/ANALYSIS.md`  
Ключевые отличия нового модуля от оригинала:
- D7 API вместо `global $DB`
- TUI wizard (php-tui/php-tui) для создания сущностей
- Добавлены `IBlockSection` и `IBlockElement` конструкторы
- Удалён Autocreate (события из админки)
- Logging через Symfony Console Output
- PHP >=8.3, типизированные возвращаемые значения

## Namespace

```
YunaWeb\BxMigrations\
```

## Стек

- PHP 8.3+
- symfony/console ^6.4||^7.0
- php-tui/php-tui ^0.11
- phpunit/phpunit ^11.0 (dev)

## Правила кода

### Что НЕЛЬЗЯ
- `global $DB` — только `Application::getConnection()`
- `global $APPLICATION` — перехватывать через `try/catch` или возврат false
- `fwrite(STDOUT)` — только `OutputInterface` из Symfony Console
- `mixed` как тип возврата в конструкторах — всегда точный тип (`int`, `void`)
- Любые методы без типизации параметров и возврата

### Что НУЖНО
- Все методы конструкторов возвращают `static` для fluent chaining
- `add()` всегда возвращает `int` (ID созданной сущности)
- `update()` всегда возвращает `void`
- `delete()` — `static`, всегда `void`
- Исключения только `MigrationException` (не `\Exception`)
- D7 запросы через `$connection->query()`, не `Db::query()`

### Helpers
- `getHlId($tableName)` — точечный запрос `WHERE TABLE_NAME = ?`, не `SELECT *`
- `getFieldId($entity, $fieldName)` — точечный запрос, не `SELECT *`

## TUI архитектура

```
src/Tui/
├── Application.php        ← event loop: Terminal + Display + Wizard
├── Screen/
│   ├── ScreenInterface.php
│   ├── ListScreen.php     ← ↑↓ Enter Esc
│   ├── FormScreen.php     ← CharKeyEvent → буфер, Tab между полями
│   ├── CheckboxScreen.php ← Space тоглит
│   └── ConfirmScreen.php  ← итог, Enter = генерация
└── Wizard/
    ├── WizardInterface.php
    ├── PropertyWizard.php  ← условные шаги по типу свойства
    ├── IBlockWizard.php
    ├── UserFieldWizard.php
    └── HLBlockWizard.php
```

Wizard вызывает `buildSteps(answers)` — возвращает массив Screen[] с учётом ранее выбранных значений (шаг 4 у PropertyWizard — условный).

## Тесты

Только unit. Запуск: `./vendor/bin/phpunit`  
Битрикс-классы мокать через Mockery. Не писать тесты, которые требуют реального Битрикса.

## Команды для запуска

```bash
composer install
./vendor/bin/phpunit
```

## Порядок разработки (см. PLAN.md)

1. Interfaces + Exceptions
2. Storages (D7)
3. Migrator core
4. Commands (базовые)
5. Constructors
6. TUI Screens
7. TUI Wizards
8. TUI Commands
9. Templates
10. Tests
