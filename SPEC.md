# Спецификация yunaweb/bx-migrations

> PHP 8.3+ | Namespace: `YunaWeb\BxMigrations` | Package: `yunaweb/bx-migrations`

---

## 1. Назначение

Система версионирования структурных изменений Битрикс-БД через PHP-файлы миграций.  
Переработка `arrilot/bitrix-migrations` с D7 API, TUI wizard-интерфейсом и чистой архитектурой.

---

## 2. Зависимости

| Пакет | Версия | Зачем |
|-------|--------|-------|
| `symfony/console` | `^6.4\|\|^7.0` | CLI-команды |
| `php-tui/php-tui` | `^0.11` | TUI wizard (интерактивное создание миграций) |
| `phpunit/phpunit` | `^11.0` | Тесты (dev) |
| `mockery/mockery` | `^1.6` | Моки (dev) |

**Убрано** по сравнению с оригиналом: `tightenco/collect`, `arrilot/bitrix-iblock-helper`

---

## 3. Структура файлов

```
yunawewb_bx_migration/
├── composer.json
├── migrator                        ← исполняемый CLI-файл
├── src/
│   ├── Migrator.php                ← ядро системы
│   ├── Helpers.php                 ← rGlob, studly, getHlId (точечные запросы)
│   ├── TemplatesCollection.php     ← реестр шаблонов
│   │
│   ├── Interfaces/
│   │   ├── MigrationInterface.php
│   │   ├── DatabaseStorageInterface.php  ← включает методы транзакций
│   │   └── FileStorageInterface.php
│   │
│   ├── Storages/
│   │   ├── BitrixDatabaseStorage.php    ← D7: Application::getConnection()
│   │   └── FileStorage.php
│   │
│   ├── BaseMigrations/
│   │   └── BitrixMigration.php          ← базовый класс миграций пользователя
│   │
│   ├── Constructors/
│   │   ├── FieldConstructor.php         ← trait: fields[] + defaultFields[]
│   │   ├── Constructor.php              ← константы ENTITY_ID
│   │   ├── IBlock.php
│   │   ├── IBlockProperty.php
│   │   ├── IBlockPropertyEnum.php
│   │   ├── IBlockType.php
│   │   ├── IBlockSection.php            ← НОВЫЙ
│   │   ├── IBlockElement.php            ← НОВЫЙ
│   │   ├── HighloadBlock.php
│   │   └── UserField.php
│   │
│   ├── Commands/
│   │   ├── AbstractCommand.php
│   │   ├── InstallCommand.php
│   │   ├── MakeCommand.php
│   │   ├── MigrateCommand.php           ← + опция --dry-run
│   │   ├── RollbackCommand.php
│   │   ├── StatusCommand.php
│   │   ├── ArchiveCommand.php
│   │   ├── TemplatesCommand.php
│   │   ├── MakePropertyCommand.php      ← TUI wizard
│   │   ├── MakeIBlockCommand.php        ← TUI wizard
│   │   ├── MakeUFCommand.php            ← TUI wizard
│   │   └── MakeHLBlockCommand.php       ← TUI wizard
│   │
│   ├── Tui/
│   │   ├── Application.php             ← event loop обёртка
│   │   ├── Screen/
│   │   │   ├── ScreenInterface.php
│   │   │   ├── ListScreen.php
│   │   │   ├── FormScreen.php
│   │   │   ├── CheckboxScreen.php
│   │   │   └── ConfirmScreen.php
│   │   └── Wizard/
│   │       ├── WizardInterface.php
│   │       ├── PropertyWizard.php
│   │       ├── IBlockWizard.php
│   │       ├── UserFieldWizard.php
│   │       └── HLBlockWizard.php
│   │
│   └── Exceptions/
│       ├── MigrationException.php
│       ├── SkipHandlerException.php
│       └── StopHandlerException.php
│
├── templates/
│   ├── default.template
│   ├── add_iblock.template
│   ├── add_iblock_type.template
│   ├── add_iblock_element_property.template
│   ├── add_iblock_section.template     ← НОВЫЙ
│   ├── add_uf.template
│   ├── add_table.template
│   ├── delete_table.template
│   └── query.template
│
└── tests/
    └── Unit/
        ├── MigratorTest.php
        ├── TemplatesCollectionTest.php
        ├── Storages/
        │   └── BitrixDatabaseStorageTest.php
        └── Constructors/
            ├── IBlockTest.php
            ├── IBlockPropertyTest.php
            └── UserFieldTest.php
```

---

## 4. Интерфейсы

### MigrationInterface
```php
interface MigrationInterface
{
    public function up(): void;
    public function down(): void;
    public function useTransaction(bool $default = false): bool;
}
```

### DatabaseStorageInterface
```php
interface DatabaseStorageInterface
{
    public function checkMigrationTableExistence(): bool;
    public function createMigrationTable(): void;
    public function getRanMigrations(): array;
    public function logSuccessfulMigration(string $name): void;
    public function removeSuccessfulMigrationFromLog(string $name): void;
    // транзакции — теперь в интерфейсе:
    public function startTransaction(): void;
    public function commitTransaction(): void;
    public function rollbackTransaction(): void;
}
```

### FileStorageInterface
```php
interface FileStorageInterface
{
    public function getMigrationFiles(string $dir): array;
    public function requireFile(string $path): void;
    public function getContent(string $path): string;
    public function putContent(string $path, string $content): void;
    public function exists(string $path): bool;
    public function delete(string $path): bool;
    public function move(string $from, string $to): bool;
    public function createDirIfItDoesNotExist(string $dir): void;
}
```

### ScreenInterface (TUI)
```php
interface ScreenInterface
{
    public function render(Area $area, Frame $frame): void;
    public function handleKey(KeyEvent $event): void;
    public function isComplete(): bool;
    public function getResult(): mixed;
    public function getTitle(): string;
}
```

### WizardInterface (TUI)
```php
interface WizardInterface
{
    /** @return ScreenInterface[] */
    public function buildSteps(array $answers): array;
    public function buildMigrationData(array $answers): array;
    public function getMigrationName(array $answers): string;
    public function getTemplateName(): string;
}
```

---

## 5. CLI-команды

### Стандартные
| Команда | Опции | Поведение |
|---------|-------|-----------|
| `install` | — | Создаёт таблицу migrations в БД |
| `make <name>` | `-t <template>`, `-d <subdir>` | Создаёт файл миграции из шаблона |
| `migrate` | `--dry-run` | Запускает непримененные; с --dry-run только показывает список |
| `rollback` | `--hard`, `--delete` | Откатывает последнюю миграцию |
| `status` | — | Последние N выполненных + новые |
| `archive` | `-w <N>` | Перемещает файлы в архив |
| `templates` | — | Таблица зарегистрированных шаблонов |

### TUI wizard-команды
| Команда | Wizard | Шагов |
|---------|--------|-------|
| `make:property` | PropertyWizard | 5–6 (зависит от типа) |
| `make:iblock` | IBlockWizard | 4 |
| `make:uf` | UserFieldWizard | 4 |
| `make:hlblock` | HLBlockWizard | 3 |

---

## 6. TUI — PropertyWizard (подробно)

### Шаги
| # | Экран | Тип | Источник данных |
|---|-------|-----|-----------------|
| 1 | Выбор инфоблока | ListScreen | `CIBlock::GetList()` из БД |
| 2 | Код и название | FormScreen | ввод пользователя |
| 3 | Тип свойства | ListScreen | статический список |
| 4* | Доп. настройки типа | ListScreen | зависит от выбора шага 3 |
| 5 | Флаги | CheckboxScreen | Множественное, Обязательное + Сортировка |
| 6 | Подтверждение | ConfirmScreen | итог + Enter = генерация файла |

*Шаг 4 только для типов: `L` (список значений), `E`/`G` (выбор ИБ-источника), `directory` (выбор HL-таблицы)

### Управление
| Клавиша | Действие |
|---------|---------|
| `↑` / `↓` | Навигация по списку |
| `Enter` | Подтвердить шаг / выбрать |
| `Esc` | Вернуться на шаг назад |
| `Tab` | Следующее поле (FormScreen) |
| `Space` | Тоглить чекбокс (CheckboxScreen) |
| `q` | Выход без сохранения |

### Внешний вид (схема)
```
╔═ yunaweb/bx-migrations ═══════════════════════════════════╗
║  make:property  Шаг 2/6                                   ║
╠═══════════════════════════════════════════════════════════╣
║                                                           ║
║  Инфоблок: Каталог (catalog)                              ║
║                                                           ║
║  Код свойства:   [MATERIAL___________________]            ║
║  Название:       [Материал___________________]            ║
║                                                           ║
║  Tab: след. поле  Enter: продолжить  Esc: назад           ║
╚═══════════════════════════════════════════════════════════╝
```

---

## 7. Конструкторы — новые классы

### IBlockSection
CRUD разделов инфоблока через `CIBlockSection`.  
Методы: `constructDefault(name, iblockId)`, `setName`, `setCode`, `setIblockId`, `setActive`, `setSort`, `setDescription`, `setDetailPageUrl`, `setPicture`, `setDepthLevel`, `setSearchable`  
CRUD: `add(): int`, `update(int $id): void`, `static delete(int $id): void`

### IBlockElement
CRUD элементов инфоблока через `CIBlockElement`.  
Методы: `constructDefault(name, iblockId)`, `setName`, `setCode`, `setIblockId`, `setActive`, `setSort`, `setPreviewText`, `setDetailText`, `setPreviewPicture`, `setDetailPicture`, `setSectionId`, `setXmlId`, `setDateActiveFrom`, `setDateActiveTo`, `setProperty(code, value)`, `setProperties(array)`  
CRUD: `add(): int`, `update(int $id): void`, `static delete(int $id): void`

---

## 8. Хранилище (D7)

### Таблица
```sql
CREATE TABLE migrations (
    ID INT NOT NULL AUTO_INCREMENT,
    MIGRATION VARCHAR(255) NOT NULL,
    PRIMARY KEY (ID)
)
```

### BitrixDatabaseStorage — D7 реализация
```php
// Вместо global $DB — только:
$connection = Application::getConnection();
$connection->query(...);
$connection->startTransaction();
$connection->commitTransaction();
$connection->rollbackTransaction();
```

---

## 9. Конфигурация (файл `migrator`)

```php
$config = [
    'dir'             => './migrations',
    'dir_archive'     => 'archive',
    'table'           => 'migrations',
    'use_transaction' => false,
    'default_fields'  => [
        \YunaWeb\BxMigrations\Constructors\IBlock::class => [
            'SITE_ID' => ['s1'],
        ],
    ],
];
```

---

## 10. Именование файлов миграций

Формат: `YYYY_MM_DD_HHiiss_microseconds_name.php`  
Пример: `2026_06_25_143022_123456_add_catalog_property.php`  
Класс: `AddCatalogProperty20260625143022123456`  
Алгоритм: `studlyCase(name_part + '_' + date_part)`

---

## 11. Что НЕ реализуем (осознанно)

- ~~Autocreate~~ — удалено полностью
- ~~`rollback --step=N`~~ — оставляем только последнюю миграцию
- ~~`fresh`~~ — не нужно
- ~~Поддержка других хранилищ (Redis, файл)~~ — только MySQL D7
- ~~Интеграционные тесты~~ — только unit, интеграционные потом
