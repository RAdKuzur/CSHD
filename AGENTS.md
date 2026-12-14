# AGENTS.md — CSHD

Система учёта образовательной и мероприятийной деятельности на **Yii 2 Advanced Project Template** (PHP ~8.5.0, Yii ~2.0.55). Веб-приложение для управления учебными группами, мероприятиями, документооборотом, сертификатами и отчётностью. `README.md` — стандартный шаблонный readme Yii, реальная структура описана ниже.

## Структура (три приложения + общий слой)

- `frontend/` — основное пользовательское приложение: контроллеры (`controllers/`, разбиты по доменам: `educational/`, `event/`, `order/`, `document/`, `dictionaries/` и др.), формы (`forms/`), views, фасады (`facades/`), сервисы (`services/`), события (`events/`), инвокаблы (`invokables/`), доменная логика в `models/work/`
- `backend/` — админка: контроллеры, билдеры отчётов (`builders/`: `TrainingGroupReportBuilder`, `ParticipantReportBuilder` и др.), демоны (`DaemonController`), отчёты (`controllers/report/`)
- `console/` — CLI: миграции (`migrations/`, ~51 шт., стиль `mYYMMDD_HHMMSS_description`), сидеры (`controllers/seeders/`), мониторинг и RabbitMQ-консьюмеры (`controllers/`)
- `common/` — разделяемый слой, к нему обращаются frontend и backend:
  - `models/scaffold/` — AR-модели (≈63 класса), `models/work/` — общая доменная логика
  - `repositories/` — доступ к данным (≈85 классов), разбит по предметным пакетам: `educational/`, `document_in_out/`, `order/`, `event/`, `dictionaries/`, `rubac/` и др.
  - `components/access/` — три механизма доступа: `pbac/` (доступ к конкретным группам/занятиям/событиям), RBAC (`PermissionTemplate*`), `RubacComponent` + `AuthDataCache`
  - `components/files/` — файловое хранилище (локально и Yandex Disk), `components/dictionaries/` — справочники, зарегистрированные как компоненты приложения
- `tests/` + `*/tests/` — Codeception (unit, functional; в `frontend/tests/` есть и пример acceptance-сьюта)
- `frontend/web/js/src/index.js` → Webpack → `dist/main.js` — React 18 (`package.json`, `.babelrc`, `webpack.config.js` в корне; на момент проверки конфиги webpack/babel пустые — сборку проверять перед правками JS)

## Архитектурные конвенции

Для каждой сущности повторяется одна цепочка — **не нарушать её направление** (зависимости строго ацикличны):

```
Controller (frontend|backend)
  → XxxWork          доменная логика (frontend/models/work/..., common/models/work/...)
  → XxxRepository    доступ к данным (common/repositories/...)
  → Xxx*Event        побочные эффекты: CreateEvent / DeleteEvent / UpdateEvent (*/events/)
```

- **Билдеры отчётов** живут в `backend/builders/`, формы отчётов — в `backend/controllers/report/`
- **Провайдеры и моки** (`*ProviderInterface`, `*MockProvider`) — источники данных для форм и тестов
- Файловые загрузчики: `FileUploadServer` / `FileUploadYandexDisk`, загрузка — `FileDownload*`
- Фоновые задачи: RabbitMQ (`common/components/RabbitMQ.php`, компонент `rabbitmq`), демоны в `backend/controllers/DaemonController.php`, мониторинг в `console/controllers/`
- Конфигурация — стандартная для Yii2 Advanced: `*/config/main.php` + `main-local.php`, переопределения окружений в `environments/dev` и `environments/prod`, инициализация скриптом `init` / `init.bat`

### Правила доступа

Три системы прав сосуществуют; перед изменением логики доступа определить, какая применяется:

1. **RBAC** — роли и шаблоны прав (`PermissionTemplate`, `FillController`)
2. **PBAC** — доступ к конкретным сущностям: `PbacGroupAccess`, `PbacLessonAccess`, `PbacEventAccess`, `PbacOrderAccess` (интерфейс — `PbacComponentInterface`)
3. **RuBAC** — `RubacComponent` + `AuthDataCache`

Контроллеры часто миксят трейт `common/components/traits/AccessControl.php`.

## Ключевые точки внимания (горячие узлы)

Эти классы — самые связанные в системе; изменения в них затрагивают десятки модулей, править с осторожностью:

- `TrainingGroupWork` — главный кросс-доменный хаб (отчёты, сертификаты, PBAC, файлы)
- `TrainingGroupParticipantRepository`, `TrainingGroupRepository`, `TrainingGroupParticipantWork`
- `EventInterface` (`common/events/`), `HtmlBuilder`, `DateFormatter`

Известный антипаттерн, который нельзя расширять: слой доступа не должен ссылаться напрямую на билдеры/Work-классы (`PbacGroupAccess → TrainingGroupReportBuilder` — плохой пример).

## Команды

```bash
# Консоль Yii (миграции, cron, сидеры) — скрипт yii появляется после init
php yii migrate                 # применить миграции
php yii migrate/create <name>   # новая миграция

# Тесты (Codeception 5; корневой codeception.yml включает common, frontend, backend)
vendor/bin/codecept run                     # все сьюты из корня
vendor/bin/codecept run -c common unit      # unit common
vendor/bin/codecept run -c frontend unit    # unit frontend
vendor/bin/codecept run -c backend unit     # unit backend
vendor/bin/codecept run -c frontend functional
vendor/bin/codecept run -c backend functional

# JS-сборка (React 18 + Webpack 5 + Babel → dist/main.js)
npm install && npm run build
```

Окружение инициализируется скриптом `init` (или `init.bat`) из `environments/dev|prod`. БД — MySQL 5.7, кеш/сессии — Redis (`RedisComponent`), очереди — RabbitMQ (см. `docker-compose.yml`; также есть `Vagrantfile` и `vagrant/`). Зависимости PHP — composer (`composer.json`, PHP ~8.5.0).

## Тестирование

- Codeception, сьюты `unit` и `functional` в `common/tests/`, `frontend/tests/`, `backend/tests/`; namespace'ы автолоада тестов прописаны в `composer.json` (`autoload-dev`)
- Запуск — из корня через корневой `codeception.yml`, либо точечно: `vendor/bin/codecept run -c frontend unit tests/unit/models/visit/VisitCreateTest.php`
- Покрытие неравномерное: тесты есть в основном для моделей и билдеров отчётов; новые тесты добавлять по аналогии с соседними

## Стиль кода

- PHP в стиле Yii 2: классы `XxxWork` / `XxxRepository` / `XxxService` / `XxxForm`, именование файлов = имени класса
- Комментарии и сообщения коммитов — на русском (команда русскоязычная)
- Не вводить новые зависимости без необходимости: composer.json уже содержит kartik-v-виджеты, PhpSpreadsheet, PhpWord, mpdf, morphos, predis, php-amqplib и др.
- Миграции именуются `mYYMMDD_HHMMSS_description`
- Секреты и ключи (например, `yandexApiKey` в `common/config/main.php`) сейчас лежат в репозитории — не копировать их в новые файлы и не публиковать; локальные настройки — через `*-local.php` (в `.gitignore`)

## Анализ архитектуры

Граф кодовой базы построен инструментом **graphifyy** (результат в `graphify-out/`):

- `GRAPH_REPORT.md` — отчёт: сообщества, god-узлы, сюрпризные связи
- `graph.html` — интерактивный граф (открывать в браузере)
- `graph.json` — сырые данные графа; запросы — через `graphify query`

При больших рефакторингах обновлять граф через graphifyy и сверять, что не появились новые кросс-слойные связи (в графе их видно как «Surprising Connections»).

#Схема базы данных

В файле "DATABASE.md" в кратком виде представлены все связи базы данных проект для дополнительной ориентации 