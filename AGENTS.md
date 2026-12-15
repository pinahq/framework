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
- Контролы заменяются приложениями через контейнер (`App::container()->set(Base::class, Custom::class)`), поэтому создавай контролы через статический метод базового класса `Base::make()`, а не `new`.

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
- **Mcp** (`Pina\Mcp`) — MCP-сервер (JSON-RPC поверх Streamable HTTP без SSE и сессий), реестр инструментов и типовые инструменты поверх `DataCollection`.

## Как писать приложение на Pina

### Структура модуля
Модуль — папка в `src/` или `App/` с `Module.php` и `Installation.php`. Типовые подпапки:
`Collections/` (DataCollection), `Commands/` (Command), `Controls/` (Control), `Endpoints/`, `Exceptions/`, `Menu/`, `DTO/`, `Model/` (бизнес-логика), `SQL/` (TableDataGateway), `Types/` (TypeInterface), `Widgets/` (контролы с доступом к данным).
Вместо ассоциативных массивов передавай DTO.
Имя класса заканчивается суффиксом его типа: `*Endpoint`, `*Collection`, `*Gateway`, `*Type`, `*Menu`, `*Dto`, `*Exception`, `*Interface`, `*Trait`.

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

### MCP-сервер
Инструменты для ИИ-агентов работают поверх тех же `DataCollection` и прав роутера, что и интерфейс: валидация, ограничения видимости и события не дублируй.

Модуль `Mcp` в проекте:
```
Mcp/
  Module.php              роут, привязка сервера, регистрация набора инструментов
  Endpoints/McpEndpoint   наследник Pina\Mcp\McpEndpoint с авторизацией в store()
  Model/AppMcpServer      наследник Pina\Mcp\McpServer: getServerInfo(), getInstructions()
  Model/DefaultToolset    весь список инструментов проекта, register(ToolRegistry)
  Tools/                  только нетиповые инструменты проекта
```

Подключение в `Module.php`:
```php
App::singletons()->set(McpServer::class, Model\AppMcpServer::class);
App::onLoad(Router::class, function (Router $router) {
    $router->register('mcp', Endpoints\McpEndpoint::class)->permit('public')->ignoreCSRF();
});
App::onLoad(ToolRegistry::class, function (ToolRegistry $registry) {
    App::load(Model\DefaultToolset::class)->register($registry);
});
```
- Авторизация: базовый `McpEndpoint` ее не делает. В наследнике переопредели `store()`: нет пользователя — `makeUnauthorizedResponse($this->makeUnauthorizedError($message))`, иначе `makeResponse($this->handle($this->getBody()))`. Пользователя на ресурсе MCP определяй только по Bearer API-ключу, не по cookie (в pina-users: `BearerAuthResources::load()->add('mcp')`), иначе открыт CSRF. Там же делается лог запросов (`$this->failure` — непредвиденная ошибка сервера).
- Инструмент доступен, если пользователю разрешен ресурс роутера (`permissionResource` или ресурс `CollectionResourceDto`). Недоступные инструменты не попадают в `tools/list`. Пустой ресурс — доступно всем, кто прошел авторизацию endpoint.

Заведение инструментов:
1. Опиши сущность как ресурс: `new CollectionResourceDto(TaskCollection::class, 'tasks', 'tasks/:id', $idResolver)` — коллекция, ресурс для проверки прав, шаблон ссылки на карточку (`_url` в ответе). Человекочитаемые ID: `KeyFieldIdResolver(TaskGateway::class, 'key')` (TEAM-12), `PrefixedIdResolver('UC-')`.
2. Входные аргументы — `InputSchemaBuilder`: `string`/`integer`/`integerList`/`choice`/`enum(имя, EnumType-наследник)`. Инструмент получает только объявленные аргументы, обязательные проверены. Имена аргументов совпадают с полями схемы коллекции или фильтра. Общие наборы полей выноси в методы `DefaultToolset` (`makeTaskFields($input, $required)`).
3. Выбери типовой инструмент `Pina\Mcp\Tools`:
   - `SearchCollectionTool` — список по фильтрам `getFilterSchema()`, аргументы `page`/`per_page` добавляются сами, длинные поля сокращаются;
   - `GetRecordTool` — карточка по `id`;
   - `CreateRecordTool` — создание с умолчаниями из `getNewRecord()`;
   - `UpdateRecordTool` — частичное изменение, вход начинай с `string(AbstractCollectionTool::ID_ARGUMENT, ..., true)`; узкие действия (`change_task_status`) — тот же класс с одним полем;
   - `ListChildRecordsTool`/`AddChildRecordTool` — вложенная коллекция (комментарии), доступ проверяется через родительскую запись;
   - `LookupTool` — варианты справочного типа (`DirectoryType`), аргументы из переданной схемы уходят типу как контекст.
4. Нетиповое поведение — наследник в `Tools/` проекта. Дополнительная проверка перед типовой операцией — наследуй типовой инструмент и вызови `parent::execute()`. Новая операция — наследуй `AbstractCollectionTool`/`AbstractChildCollectionTool` (есть `makeCollection()`, `resolveRecordId()`, `serializeRecord()`). Инструмент не от коллекции — наследуй `AbstractTool`. Обязательно реализуй `isReadOnly()` и `execute(array $arguments): ToolResultDto`.
5. Зарегистрируй инструмент в `DefaultToolset::register()`, группируя по сущностям (`registerTasks()`, `registerLookups()`). Инструменты других модулей регистрируются их `App::onLoad(ToolRegistry::class, ...)`. Повторное имя — `LogicException`.

Правила:
- Имена — `snake_case` «глагол_сущность»: `search_tasks`, `get_task`, `create_task`, `update_task`, `list_task_comments`, `add_task_comment`, справочники — `list_*`. Заголовок и описания — в `__()`.
- Описание инструмента и аргументов — единственная документация для агента. Пиши в них, откуда брать ID (`ID статуса (см. list_task_statuses)`), форматы (`ДД.ММ.ГГГГ`), умолчания и побочные эффекты (уведомления). Как начинать работу — в `getInstructions()` сервера.
- Ошибки: некорректные аргументы — `ToolArgumentException`, валидация — `BadRequestException`/`ValidateException`, нет записи — `NotFoundException`. Сервер вернет их агенту как результат с `isError`, чтобы он исправил запрос. Прочие исключения логируются в канал `McpServer::LOG_CHANNEL` и скрываются от агента. Исключения сам не лови.
- Результат — `ToolResultDto::success($data)`. Записи сериализуй через `RecordSerializer`: сырые значения, подписи справочников в `_titles`, ссылка `_url`. Файлы — `withImage()`/`withTextResource()`/`withBlobResource()`.
- Изменения данных делай только через коллекцию (`add`/`update`), не через Gateway: иначе пропустишь валидацию, права и события.
