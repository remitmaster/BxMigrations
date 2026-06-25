# bx-migrations

Пакет миграций структуры БД для Битрикс-проектов. Современная переработка [`arrilot/bitrix-migrations`](https://github.com/arrilot/bitrix-migrations) под PHP 8.3+, Bitrix D7 API и интерактивный TUI-визард.

---

## Отличия от оригинала

| | arrilot/bitrix-migrations | yunaweb/bx-migrations |
|---|---|---|
| Bitrix API | `global $DB` | `Application::getConnection()` |
| PHP | 5.x / 7.x | **8.3+** |
| Создание миграций | Текстовые шаблоны | **TUI-визард** (интерактивный) |
| Конструкторы | IBlock, HighloadBlock, UserField | + **IBlockSection**, **IBlockElement** |
| Autocreate | Есть (события из админки) | Удалён |
| Типизация | Отсутствует | Строгая (`declare(strict_types=1)`) |

---

## Установка

```bash
composer require yunaweb/bx-migrations
```

Зарегистрируйте `migrator` в корне проекта:

```php
#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Console\Application;
use YunaWeb\BxMigrations\Migrator;
use YunaWeb\BxMigrations\TemplatesCollection;
use YunaWeb\BxMigrations\Storages\BitrixDatabaseStorage;
use YunaWeb\BxMigrations\Storages\FileStorage;

$config = [
    'dir'             => __DIR__ . '/migrations',
    'table'           => 'bx_migrations',
    'use_transaction' => true,
];

$templates = new TemplatesCollection(__DIR__ . '/vendor/yunaweb/bx-migrations/templates');
$templates->registerBasicTemplates();

$migrator = new Migrator(
    config: $config,
    dbStorage: new BitrixDatabaseStorage($config['table']),
    fileStorage: new FileStorage(),
    templates: $templates,
);

$app = new Application('bx-migrations', '1.0.0');
// ... регистрация команд
$app->run();
```

---

## Команды

### Базовые

```bash
# Создать таблицу миграций
./migrator migrate:install

# Запустить все ожидающие миграции
./migrator migrate

# Откатить последнюю миграцию
./migrator migrate:rollback

# Статус миграций
./migrator migrate:status

# Создать пустую миграцию
./migrator make migration_name

# Создать миграцию в подпапке
./migrator make migration_name --sub-dir=catalog

# Архивировать выполненные миграции
./migrator migrate:archive
```

### TUI-визард (интерактивный)

```bash
# Создать свойство инфоблока через визард
./migrator make:property

# Создать инфоблок через визард
./migrator make:iblock

# Создать пользовательское поле через визард
./migrator make:uf

# Создать HL-блок через визард
./migrator make:hlblock
```

Визард проведёт через все шаги и сгенерирует готовый файл миграции.

---

## Структура миграции

```php
<?php

declare(strict_types=1);

use YunaWeb\BxMigrations\BaseMigrations\BitrixMigration;

class AddCatalogProperty20260625143022123456 extends BitrixMigration
{
    public function up(): void
    {
        // применить
    }

    public function down(): void
    {
        // откатить
    }
}
```

---

## Конструкторы

### IBlock

```php
use YunaWeb\BxMigrations\Constructors\IBlock;

(new IBlock())
    ->constructDefault('Каталог', 'content')
    ->setCode('catalog')
    ->setSort(100)
    ->setActive('Y')
    ->add();
```

### IBlockProperty

```php
use YunaWeb\BxMigrations\Constructors\IBlockProperty;

(new IBlockProperty())
    ->setIblockId(1)
    ->setCode('PRICE')
    ->setName('Цена')
    ->setPropertyTypeN()
    ->setIsRequired('Y')
    ->add();

// Привязка к HL-блоку
(new IBlockProperty())
    ->setIblockId(1)
    ->setCode('BRAND')
    ->setName('Бренд')
    ->setPropertyTypeHl('brands_table')
    ->add();
```

### IBlockSection

```php
use YunaWeb\BxMigrations\Constructors\IBlockSection;

IBlockSection::constructDefault('Новинки', 1)
    ->setCode('new')
    ->setSort(100)
    ->add();
```

### IBlockElement

```php
use YunaWeb\BxMigrations\Constructors\IBlockElement;

IBlockElement::constructDefault('Товар', 1)
    ->setCode('product-001')
    ->setProperty('PRICE', 1990)
    ->add();
```

### HighloadBlock

```php
use YunaWeb\BxMigrations\Constructors\HighloadBlock;

(new HighloadBlock())
    ->setName('Brands')
    ->setTableName('brands_table')
    ->setLang('ru', 'Бренды')
    ->setLang('en', 'Brands')
    ->add();

// Удаление
HighloadBlock::deleteByTableName('brands_table');
```

### UserField

```php
use YunaWeb\BxMigrations\Constructors\UserField;

(new UserField())
    ->setEntityId('USER')
    ->setFieldName('UF_DEPARTMENT')
    ->setUserType('string')
    ->setLangDefault('ru', 'Отдел')
    ->setMandatory('N')
    ->add();

// Поле с привязкой к HL-блоку
(new UserField())
    ->setEntityId('IBLOCK_3_ELEMENT')
    ->setFieldName('UF_BRAND')
    ->setUserTypeHL('brands_table', 'UF_NAME')
    ->add();
```

### IBlockType

```php
use YunaWeb\BxMigrations\Constructors\IBlockType;

IBlockType::constructDefault('catalog', 'Каталог')
    ->setSort(100)
    ->add();
```

---

## Шаблоны миграций

| Шаблон | Описание |
|---|---|
| `default` | Пустая миграция |
| `add_iblock` | Создание инфоблока |
| `add_iblock_type` | Создание типа инфоблока |
| `add_iblock_element_property` | Создание свойства |
| `add_iblock_section` | Создание раздела |
| `add_uf` | Создание пользовательского поля |
| `add_table` | Создание таблицы |
| `delete_table` | Удаление таблицы |
| `query` | Произвольный SQL-запрос |

---

## Разработка

```bash
composer install

# Тесты
make test

# Статический анализ
make phpstan

# Проверка стиля
make cs

# Автоисправление стиля
make cs-fix

# Всё вместе
make check
```

---

## Требования

- PHP 8.3+
- Bitrix CMS 18.0+ (D7 API)
- `symfony/console` ^6.4 || ^7.0
- `php-tui/php-tui` ^0.2

---

## Лицензия

MIT
