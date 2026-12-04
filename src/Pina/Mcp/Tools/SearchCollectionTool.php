<?php

namespace Pina\Mcp\Tools;

use Pina\Mcp\CollectionResourceDto;
use Pina\Mcp\InputSchemaBuilder;
use Pina\Mcp\ToolResultDto;

use function Pina\__;

/**
 * Поиск записей коллекции с фильтрами и постраничной навигацией
 */
class SearchCollectionTool extends AbstractCollectionTool
{
    public const PAGE_ARGUMENT = 'page';
    public const PER_PAGE_ARGUMENT = 'per_page';

    private const DEFAULT_PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;
    private const FIRST_PAGE = 1;

    /**
     * @param InputSchemaBuilder $filters фильтры коллекции; аргументы постраничной навигации добавляются автоматически
     */
    public function __construct(
        string $name,
        string $title,
        string $description,
        CollectionResourceDto $resource,
        InputSchemaBuilder $filters
    ) {
        $filters
            ->integer(self::PAGE_ARGUMENT, __('Номер страницы, начиная с 1'))
            ->integer(
                self::PER_PAGE_ARGUMENT,
                sprintf(__('Количество записей на странице (по умолчанию %d, максимум %d)'), self::DEFAULT_PER_PAGE, self::MAX_PER_PAGE)
            );

        parent::__construct($name, $title, $description, $resource, $filters);
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    /**
     * @throws \Exception
     */
    protected function execute(array $arguments): ToolResultDto
    {
        $page = max(self::FIRST_PAGE, (int) ($arguments[self::PAGE_ARGUMENT] ?? self::FIRST_PAGE));
        $perPage = (int) ($arguments[self::PER_PAGE_ARGUMENT] ?? self::DEFAULT_PER_PAGE);
        $perPage = min(self::MAX_PER_PAGE, max(1, $perPage));
        unset($arguments[self::PAGE_ARGUMENT], $arguments[self::PER_PAGE_ARGUMENT]);

        $collection = $this->makeCollection();

        // нормализуем фильтры так же, как это делает интерфейс: все ключи схемы фильтров будут проинициализированы
        $filterSchema = $collection->getFilterSchema()->setNullable()->setMandatory(false);
        $filters = $filterSchema->normalize($arguments);

        $table = $collection->getList($filters, $page, $perPage);

        $items = [];
        foreach ($table as $record) {
            $items[] = $this->serializeRecord($record, true);
        }

        $paging = $table->getPaging();

        return ToolResultDto::success([
            'items' => $items,
            'page' => $page,
            'per_page' => $perPage,
            'total_items' => (int) $paging->getTotal(),
            'total_pages' => (int) $paging->getPagesCount(),
        ]);
    }
}
