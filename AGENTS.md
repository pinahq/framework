# AGENTS.md — Pina Framework

## Обзор
`pinahq/framework` — PHP-фреймворк для REST-приложений: модули, роутинг «коллекция/элемент», автоматическая структура БД из Gateway-классов, типы данных, контролы, очереди.

- Namespace: `Pina\` → `src/Pina/`

## Команды
```bash
composer install
vendor/bin/phpunit                          # все тесты
vendor/bin/phpunit --filter TypesTest       # один класс или тест
php -l path/to/File.php                     # проверка синтаксиса
```
- Тесты инициализируют приложение через `App::init(__DIR__ . '/config')`, конфиг лежит в `tests/config/`.

## Не редактировать
- `vendor/`, `composer.lock` — только через composer
- `tests/var/` — кэш и логи тестов

## Правила изменений
- Код, комментарии и сообщения в коде: строки в одинарных кавычках, кавычки только прямые. Комментарии на русском, коммиты на английском в повелительном наклонении («Add ...», «Fix ...»).
- Контролы заменяются приложениями через контейнер (`App::container()->set(Base::class, Custom::class)`), поэтому создавай зависимые контролы через `App::make()`, а не `new`.

## Архитектура
- **Module** (`ModuleInterface`) — регистрирует роуты, команды, привязки контейнера. Порядок загрузки модулей важен: последняя привязка в контейнере побеждает.
- **Installation** (`InstallationInterface`) — установка модуля.
- **Router** — ресурсы «коллекция/элемент» (`books/:book_id/pages/:page_id`) отображаются на Endpoint без таблиц маршрутов.
- **TableDataGateway** — строитель запросов и источник структуры таблицы; `php pinacli.php system.update` приводит БД к схемам Gateway.
- **Data**: `Schema`/`Field` (поля и их типы), `DataRecord`, `DataTable`, `DataCollection`/`QueryDataCollection` (CRUD поверх запроса).
- **Types** (`TypeInterface`) — нормализация, валидация, отрисовка и контрол редактирования значения.
- **Controls** — HTML-компоненты; базовая разметка рассчитана на simple-css-styles (см. README, раздел «Интерфейс и фронтенд-ассеты»).
- **Http**: `Endpoint`, `RichEndpoint`, `DelegatedCollectionEndpoint`, `Location`, `Request`.
- **Events/Queue/Scheduler** — события, очереди, крон.

## Как писать приложение на Pina

### Структура модуля
Модуль — папка в `src/` или `App/` с `Module.php` и `Installation.php`. Типовые подпапки:
`Collections/` (DataCollection), `Commands/` (Command), `Controls/` (Control), `Endpoints/`, `Exceptions/`, `Menu/`, `DTO/`, `Model/` (бизнес-логика), `SQL/` (TableDataGateway), `Types/` (TypeInterface), `Widgets/` (контролы с доступом к данным).
Вместо ассоциативных массивов передавай DTO.

### Gateway
- Структура таблицы задается схемой в `getSchema()`/`addSchema()`; БД руками не меняй.
- Разделяй построение запроса и выполнение: метод Gateway строит запрос, выборку делает вызывающий код. Для запроса по DTO заводи метод Gateway, принимающий DTO.
- Каждый вызов строителя — на отдельной строке.
- `whereBy([$f1, $f2], $value)` — OR по нескольким полям; `value($field)` — одна ячейка вместо `first()[$field]`.
- `select`/`selectAs` берут поле только из таблицы, у которой вызваны; поля присоединенной таблицы выбирай ее `select`/`selectAs`, не `calculate`.
- `innerJoin`/`leftJoin` вызывай у таблицы, по ключам которой идет соединение; в присоединяемой таблице используй `onBy` вместо `whereBy`. `on($joinedField, $callerField)`; вызов `->on()` держи в месте соединения.
- Нет поля `title` — переопредели `selectTitle()`. Фильтры по связанным таблицам — `whereFilters()`. `getAlias()` возвращает уже экранированный alias.
- Триггеры: `getTriggers()` возвращает `[таблица, тип (AFTER INSERT ...), тело]`. Для счетчиков есть `Pina\DB\CounterTriggerTrait`, для мягкого удаления — `Pina\DB\SoftDeleteTrait`.
- `EnumType` напрямую не используй: создавай наследника с вариантами в конструкторе.
- Проектируй таблицы в нормальных формах, со справочниками и типами-отношениями.

### Endpoints
- HTML в Endpoint не рисуй: каждый элемент интерфейса — Control.
- Ссылки: `$this->location()->link('@/:id', ['id' => $id])` (`@` — текущий ресурс, неиспользованные ключи уходят в query string) или `App::link()`.
- Типовой CRUD: `DelegatedCollectionEndpoint` + `QueryDataCollection` с подготовленным, но не выполненным запросом; сортировка по умолчанию — новые записи первыми.
- В нетиповом Endpoint определяй `makeConfiguredCollectionComposer()` и выводи через него название раздела; заголовок страницы сам не генерируй.
- Ошибки: `Response::badRequest($message, $field)` или `BadRequestException` с `addError($message, $field)`.
- Форма поиска: по умолчанию `FilterForm`; popup — `PopupFilterForm` через контейнер или переопределение `createFilterForm()`.
- Роуты регистрируй в `Module.php`:
  ```php
  App::onLoad(Router::class, function (Router $router) {
      $router->register('books', Endpoints\BookEndpoint::class);
  });
  ```
  Элемент коллекции в пути пропускать нельзя. Подмаршруты задаются именами методов: `showSection($id, $sectionId)`, `storeSection($id, $sectionId)`, `updateSection($id, $sectionId)`, `destroySection($id, $sectionId)`, `indexSection($sectionId)` → `books/:id/section[/:sectionId]`.

### Controls
- В `draw()` корневой тег рисуй через `Html::tag($tag, $content, $this->makeAttributes([...]))`; вложенные теги — без `makeAttributes`.
- Семантическая верстка (`nav`, `article`, `aside`, `main`). Классы — либо тип интерфейса (`.btn`, `.card`, `.nav`, `.tiles`), либо бизнес-сущность на контейнере (`.journals`); не склеивай их (`.author.card`, а не `.author-card`).
- Формы по полям таблиц: `RecordForm`/`FilterForm` + `DataRecord` из данных и `Schema`. Схемы: `getSchema()`, `addSchema()`/`merge()`, `fieldset([...])->makeSchema()`, `add()`.
- Типы данных: `format` — текст, `draw` — HTML, `play` — интерактивный HTML, `makeControl` — контрол редактирования.
- AJAX: формы с классом `pina-form`, кнопки `ActionButton` (`pina-action`, адрес в `data-resource`, редирект в `data-redirect` только если нужен); успех — `pn.done()`, ошибка — `pn.fail()`. Endpoint отвечает JSON с `errors: [[текст, поле], ...]`.
- Строки интерфейса на русском оборачивай в `__()`.
