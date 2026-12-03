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
- Триггеры: `getTriggers()` возвращает `[таблица, тип (AFTER INSERT ...), тело]`; по умолчанию это фрагменты типов полей схемы (`TypeInterface::getTriggers($table, $field)`). Переопределяя, возвращай `array_merge(parent::getTriggers(), [...])`, иначе `system.update` удалит триггеры полей.
- Зависимость поля от других полей — `dependsOn(SomeGateway::instance()->makeFieldReference('field'))`; смысл зависимости задает тип. Счетчик строк дочерней таблицы: `->add('comment_count', __('Комментарии'), CounterType::class)->setStatic()->dependsOn(TaskCommentGateway::instance()->makeFieldReference('task_id'))`; тип поля `task_id` должен ссылаться на таблицу счетчика (`getForeignKey()`: наследник `QueryDirectoryType` или тип-идентификатор с переопределенным `getForeignKey()`). Взвешенная сумма нескольких дочерних таблиц — `new WeightedCounterType([LikeGateway::class => 1, CommentGateway::class => 2])` с зависимостями на поля этих таблиц. Для мягкого удаления — `Pina\DB\SoftDeleteTrait`.
- Внешний ключ: тип знает цель (`getForeignKey()`), а поле включает его в БД: `->applyForeignKey($onUpdate, $onDelete)`, например `->applyForeignKey('', 'CASCADE')`. Свои ключи Gateway добавляет через `array_merge(parent::getForeignKeys(), [...])`.
- `EnumType` напрямую не используй: создавай наследника с вариантами в конструкторе.
- Проектируй таблицы в нормальных формах, со справочниками и типами-отношениями.

### Связи многие-ко-многим (Relation)
- Поле-связь — `Pina\Types\Relation`: `new Relation($linkTable, $linkField, $directoryField, $directoryTable)`, где `$linkField` ссылается на запись владельца, `$directoryField` — на запись справочника. Колонки в таблице владельца у поля нет: значения хранятся в таблице связей, читаются через `getData()` и пишутся через `setData()` после сохранения записи.
- Таблица связей — отдельный Gateway с составным первичным ключом (`setPrimaryKey([$linkField, $directoryField])`) и индексом по `$directoryField`. Поле `$directoryField` объявляй типом справочника (`MotoBrandType`), тогда `play()` выводит значения через этот тип.
- Справочник должен отдавать `title` (или переопредели `selectTitle()`), а первичный ключ владельца должен называться `id`: по нему работает фильтр в списке.
- Повторяющуюся связь оформляй наследником:
  - связь фиксирована — конструктор без аргументов, вызывающий `parent::__construct(...)`; тогда в схеме пиши класс: `->add('brands', __('Марки'), ServiceProviderBrandsType::class)`;
  - меняется только таблица связей — конструктор `($linkTable, $linkField)`, а справочник задается внутри (`ObserverRelation`); в схеме — `new ObserverRelation(TaskObserverGateway::instance(), 'task_id')`.
- В наследниках запросы строй через `makeDirectoryQuery()`/`makeRelationQuery()` (они клонируют Gateway), а не через `$this->directoryTable`. Кэш вариантов — `$this->cacheSeconds`.
- Ограничение видимости вариантов (права, команда) задавай в запросе справочника, переданном в конструктор: оно действует и на список вариантов, и на проверку в `normalize()`. Сортировку туда не добавляй — `getVariants()` сам сортирует по title.
- Свой вывод — переопредели `format()` (текст) и `draw()`/`play()` (HTML); значения из справочника экранируй через `Html::encode()`.
- `setData()` заменяет весь набор связей: если поля нет в данных, связи удаляются. При частичном обновлении передавай список полей в `DataCollection::update(..., $fields)`; поле, которое не редактируется, помечай `setStatic()`.
- Удаляй запись через `DataCollection::delete()`: в транзакции он сначала чистит данные полей через `deleteData()` типа (связи, дочерние строки), потом саму запись. Удаление в обход коллекции (`Gateway->delete()`) и удаление записи справочника его не вызывают. Полная целостность — `->applyForeignKey('', 'CASCADE')` на полях таблицы связей (их типы должны ссылаться на таблицы).
- Добавить или удалить одну связь без пересохранения записи: `POST`/`DELETE` на `{resource}/:id/relation` с `{поле: значение}` (`storeRelation`/`destroyRelation` в `DelegatedCollectionEndpoint`).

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
- `Html::tag`/`nest`/`zz`/`a` экранируют только атрибуты, содержимое — нет: данные пользователей и справочников оборачивай в `Html::encode()`.
- Меню: основное — `MainMenu::load()`, администрирование — `AdminMenu::load()` (`DefaultLayout` выводит его над шапкой, если в нем есть пункты). Раздел добавляется при регистрации роута: `$router->register('books', BookEndpoint::class)->permit('root')->addToMenu(AdminMenu::load())`; пункты без прав доступа не выводятся.
- Семантическая верстка (`nav`, `article`, `aside`, `main`). Классы — либо тип интерфейса (`.btn`, `.card`, `.nav`, `.tiles`), либо бизнес-сущность на контейнере (`.journals`); не склеивай их (`.author.card`, а не `.author-card`).
- Формы по полям таблиц: `RecordForm`/`FilterForm` + `DataRecord` из данных и `Schema`. Схемы: `getSchema()`, `addSchema()`/`merge()`, `fieldset([...])->makeSchema()`, `add()`.
- Типы данных: `format` — текст, `draw` — HTML, `play` — интерактивный HTML, `makeControl` — контрол редактирования.
- AJAX: формы с классом `pina-form`, кнопки `ActionButton` (`pina-action`, адрес в `data-resource`, редирект в `data-redirect` только если нужен); успех — `pn.done()`, ошибка — `pn.fail()`. Endpoint отвечает JSON с `errors: [[текст, поле], ...]`.
- Строки интерфейса на русском оборачивай в `__()`.
