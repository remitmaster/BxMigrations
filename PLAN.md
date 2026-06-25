# Карта разработки yunaweb/bx-migrations

> Статус: [ ] не начато | [→] в работе | [✓] готово

---

## Фаза 1 — Фундамент (Interfaces + Exceptions + Storage)

### 1.1 Exceptions
- [✓] `src/Exceptions/MigrationException.php`
- [✓] `src/Exceptions/SkipHandlerException.php`
- [✓] `src/Exceptions/StopHandlerException.php`

### 1.2 Interfaces
- [✓] `src/Interfaces/MigrationInterface.php` — up(), down(), useTransaction()
- [✓] `src/Interfaces/DatabaseStorageInterface.php` — + startTransaction/commit/rollback
- [✓] `src/Interfaces/FileStorageInterface.php`

### 1.3 Storage
- [✓] `src/Storages/FileStorage.php` — getMigrationFiles, requireFile, getContent, putContent, exists, delete, move, createDir
- [✓] `src/Storages/BitrixDatabaseStorage.php` — D7: Application::getConnection(), без global $DB

### 1.4 Helpers + Logger
- [✓] `src/Helpers.php` — studly(), rGlob(), getHlId() (точечный), getFieldId() (точечный)
- [✓] Логирование убрать из Helpers — передавать OutputInterface через конструктор где нужно

---

## Фаза 2 — Ядро (Migrator + TemplatesCollection)

### 2.1 TemplatesCollection
- [✓] `src/TemplatesCollection.php` — registerTemplate, registerBasicTemplates, selectTemplate, getTemplatePath
- [✓] Убрать hardcode пути — принимать dir в конструкторе

### 2.2 Migrator
- [✓] `src/Migrator.php`
  - createMigration(name, template, replace, subDir): string
  - runMigrations(): array
  - runMigration(file): void
  - rollbackMigration(file): void
  - getMigrationsToRun(): array
  - getAllMigrations(): array
  - getRanMigrations(): array
  - doesMigrationFileExist(migration): bool
  - deleteMigrationFile(migration): bool
  - moveMigrationFiles(files, toDir): int
  - logSuccessfulMigration(migration): void
  - removeSuccessfulMigrationFromLog(migration): void
  - checkTransactionAndRun(migration, callback): void ← private
  - getMigrationFilePath(migration): string ← бросает MigrationException

---

## Фаза 3 — CLI-команды (базовые)

### 3.1 Базовая инфраструктура
- [✓] `src/Commands/AbstractCommand.php` — message(), info(), abort(), fire() abstract
- [✓] Внедрить OutputInterface — убрать fwrite(STDOUT) из всей базы

### 3.2 Команды
- [✓] `src/Commands/InstallCommand.php`
- [✓] `src/Commands/MakeCommand.php` — аргумент name, опции -t, -d
- [✓] `src/Commands/MigrateCommand.php` — + опция --dry-run
- [✓] `src/Commands/RollbackCommand.php` — --hard, --delete
- [✓] `src/Commands/StatusCommand.php` — показывает ran + new (убрать hardcode max=5 → из конфига)
- [✓] `src/Commands/ArchiveCommand.php` — -w N
- [✓] `src/Commands/TemplatesCommand.php`

### 3.3 Исполняемый файл
- [✓] `migrator` — bootstrap: autoload, Bitrix init, Application::getInstance(), команды

---

## Фаза 4 — BaseMigration

- [✓] `src/BaseMigrations/BitrixMigration.php`
  - $db = Application::getConnection() (D7)
  - getIblockIdByCode(code, type?): int
  - deleteIblockByCode(code): void
  - addIblockElementProperty(fields): int
  - deleteIblockElementPropertyByCode(iblockId, code): void
  - addUF(fields): int
  - getUFIdByCode(entity, code): int

---

## Фаза 5 — Конструкторы

### 5.1 Trait + базовые
- [✓] `src/Constructors/FieldConstructor.php` — trait: fields[], defaultFields[], getFieldsWithDefault()
- [✓] `src/Constructors/Constructor.php` — константы ENTITY_ID, objHLBlock(), objIBlock(), objIBlockSection()

### 5.2 Существующие (перенос + типизация)
- [✓] `src/Constructors/IBlock.php` — все setXxx(): static, add(): int, update(int): void, delete(int): void
- [✓] `src/Constructors/IBlockType.php`
- [✓] `src/Constructors/IBlockProperty.php` — все setXxx(): static, типизировать setIblockId(int)
- [✓] `src/Constructors/IBlockPropertyEnum.php`
- [✓] `src/Constructors/HighloadBlock.php` — getHlId через точечный запрос
- [✓] `src/Constructors/UserField.php` — убрать global $APPLICATION

### 5.3 Новые
- [✓] `src/Constructors/IBlockSection.php`
- [✓] `src/Constructors/IBlockElement.php`

---

## Фаза 6 — Шаблоны миграций

- [ ] `templates/default.template`
- [ ] `templates/add_iblock.template`
- [ ] `templates/add_iblock_type.template`
- [ ] `templates/add_iblock_element_property.template`
- [ ] `templates/add_iblock_section.template` ← НОВЫЙ
- [ ] `templates/add_uf.template`
- [ ] `templates/add_table.template`
- [ ] `templates/delete_table.template`
- [ ] `templates/query.template`

---

## Фаза 7 — TUI инфраструктура

### 7.1 Экраны (Screen)
- [ ] `src/Tui/Screen/ScreenInterface.php`
  - render(Area, Frame): void
  - handleKey(KeyEvent): void
  - isComplete(): bool
  - getResult(): mixed
  - getTitle(): string
- [ ] `src/Tui/Screen/ListScreen.php`
  - Конструктор: title, items[] (label + value)
  - ↑↓ меняют $selectedIndex
  - Enter → isComplete = true, getResult() = items[$selectedIndex]['value']
  - Esc → возвращает null (сигнал "назад")
- [ ] `src/Tui/Screen/FormScreen.php`
  - Конструктор: title, fields[] (name, label, placeholder)
  - CharKeyEvent → append в буфер активного поля
  - BackspaceKeyEvent → remove last char
  - Tab → next field (циклически)
  - Enter на последнем поле → isComplete = true
- [ ] `src/Tui/Screen/CheckboxScreen.php`
  - Конструктор: title, options[] (label, key, default)
  - Space → тоглит текущий пункт
  - Отдельное числовое поле для sort
  - Enter → isComplete = true, getResult() = ['multiple' => bool, ...]
- [ ] `src/Tui/Screen/ConfirmScreen.php`
  - Показывает итоговый summary
  - Enter → подтвердить, q/Esc → отмена

### 7.2 TUI Application
- [ ] `src/Tui/Application.php`
  - run(WizardInterface, Migrator, OutputInterface): void
  - Цикл: current screen → render → events → handleKey → if complete → next screen
  - После всех шагов: buildMigrationData → createMigration → logSuccess

---

## Фаза 8 — Wizards

- [ ] `src/Tui/Wizard/WizardInterface.php`
  - buildSteps(answers): ScreenInterface[]
  - buildMigrationData(answers): array
  - getMigrationName(answers): string
  - getTemplateName(): string

- [ ] `src/Tui/Wizard/PropertyWizard.php`
  - Шаг 1: ListScreen — инфоблоки из CIBlock::GetList()
  - Шаг 2: FormScreen — code + name
  - Шаг 3: ListScreen — тип [S, N, F, L, E, G, directory]
  - Шаг 4*: условно — ListScreen с данными из БД
  - Шаг 5: CheckboxScreen — multiple, required, sort
  - Шаг 6: ConfirmScreen
  - buildMigrationData → массив для шаблона add_iblock_element_property

- [ ] `src/Tui/Wizard/IBlockWizard.php`
  - Шаг 1: ListScreen — типы инфоблоков
  - Шаг 2: FormScreen — code + name
  - Шаг 3: CheckboxScreen — active, indexElement, workflow
  - Шаг 4: ConfirmScreen

- [ ] `src/Tui/Wizard/UserFieldWizard.php`
  - Шаг 1: ListScreen — entity (USER, IBLOCK_N_SECTION, HLBLOCK_N...)
  - Шаг 2: FormScreen — field_name + label
  - Шаг 3: ListScreen — user_type (string, integer, datetime, hlblock...)
  - Шаг 4: ConfirmScreen

- [ ] `src/Tui/Wizard/HLBlockWizard.php`
  - Шаг 1: FormScreen — name + table_name
  - Шаг 2: FormScreen — локализация (ru + en)
  - Шаг 3: ConfirmScreen

---

## Фаза 9 — TUI команды

- [ ] `src/Commands/MakePropertyCommand.php` — запускает TUI Application с PropertyWizard
- [ ] `src/Commands/MakeIBlockCommand.php`
- [ ] `src/Commands/MakeUFCommand.php`
- [ ] `src/Commands/MakeHLBlockCommand.php`

---

## Фаза 10 — Тесты (unit)

- [ ] `tests/Unit/MigratorTest.php` — createMigration, runMigration, rollback, getMigrationsToRun
- [ ] `tests/Unit/TemplatesCollectionTest.php` — register, selectTemplate, aliases
- [ ] `tests/Unit/HelpersTest.php` — studly, rGlob
- [ ] `tests/Unit/Storages/FileStorageTest.php`
- [ ] `tests/Unit/Constructors/IBlockTest.php` — getFieldsWithDefault, defaultFields
- [ ] `tests/Unit/Constructors/IBlockPropertyTest.php`
- [ ] `tests/Unit/Constructors/UserFieldTest.php`
- [ ] `tests/Unit/Tui/ListScreenTest.php` — navigation, selection, back
- [ ] `tests/Unit/Tui/FormScreenTest.php` — input buffer, tab, complete
- [ ] `tests/Unit/Tui/PropertyWizardTest.php` — buildSteps conditional logic

---

## Порядок реализации в сессии

```
1 → 2 → 3 → 4 → 5 → 6 → 7 → 8 → 9 → 10
```

Минимально рабочая версия (MVP без TUI): фазы 1–4 + 6.  
Полная версия: все фазы 1–10.

---

## Известные решения из анализа

- `getMigrationFilePath` — `rGlob` ищет рекурсивно; если `count != 1` → `MigrationException`
- Именование классов: `studly(name_part + '_' + date_part)` где date_part = первые 5 сегментов
- `use_transaction` на уровне класса миграции перекрывает глобальный конфиг
- `getHlId` — кешировать в статическом свойстве, но запрос точечный: `WHERE TABLE_NAME = :table`
