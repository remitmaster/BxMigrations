# Промт для запуска новой сессии разработки

Скопировать в Claude Code при открытии проекта `yunawewb_bx_migration`:

---

Мы пишем новый PHP-пакет `yunaweb/bx-migrations` — систему миграций для Битрикса.
Это переработка заброшенной библиотеки `arrilot/bitrix-migrations`.

**Рабочая директория:** `/Users/anastasiayunalieva/Work/RefacctoringBitrixLibs/yunawewb_bx_migration`

**Обязательно прочитай перед началом:**
1. `CLAUDE.md` — правила кода, запреты, архитектура
2. `SPEC.md` — полная спецификация: интерфейсы, команды, TUI
3. `PLAN.md` — карта разработки по фазам (где [ ] — не сделано)
4. `SESSION.md` — текущий статус

**Контекст оригинала для справки:**
`/Users/anastasiayunalieva/Work/RefacctoringBitrixLibs/bitrix-migrations/ANALYSIS.md`
(там исходный код разобран полностью: архитектура, все методы, проблемы)

**Текущий статус:** код не написан, вся документация готова.

**Задача на эту сессию:** реализовать Фазы 1–4 из PLAN.md:
- Фаза 1: Exceptions + Interfaces + Storage (D7)
- Фаза 2: TemplatesCollection + Migrator
- Фаза 3: CLI-команды (install, make, migrate, rollback, status, archive, templates)
- Фаза 4: BaseMigrations/BitrixMigration

Пиши код строго по SPEC.md. При любых вопросах — сначала смотри в SPEC.md, потом в ANALYSIS.md оригинала.

Начни с чтения CLAUDE.md, SPEC.md, PLAN.md — потом сразу в код.
