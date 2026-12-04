<?php

namespace Pina\Mcp\Tools;

use LogicException;
use Pina\App;
use Pina\Data\DataCollection;
use Pina\Data\DataRecord;
use Pina\Mcp\CollectionResourceDto;
use Pina\Mcp\InputSchemaBuilder;
use Pina\Mcp\RecordSerializer;
use Pina\Mcp\ToolArgumentException;
use Pina\NotFoundException;

use function Pina\__;

/**
 * Базовый инструмент поверх DataCollection: переиспользует валидацию, ограничения видимости и события коллекций
 */
abstract class AbstractCollectionTool extends AbstractTool
{
    public const ID_ARGUMENT = 'id';

    private const NUMERIC_ID_PATTERN = '/^\d+$/';

    protected CollectionResourceDto $resource;

    public function __construct(
        string $name,
        string $title,
        string $description,
        CollectionResourceDto $resource,
        InputSchemaBuilder $input
    ) {
        parent::__construct($name, $title, $description, $resource->getPermissionResource(), $input);
        $this->resource = $resource;
    }

    protected function makeCollection(): DataCollection
    {
        return $this->makeDataCollection($this->resource->getCollectionClass());
    }

    protected function makeDataCollection(string $collectionClass): DataCollection
    {
        $collection = App::make($collectionClass);
        if (!$collection instanceof DataCollection) {
            throw new LogicException(sprintf('Class %s must extend %s.', $collectionClass, DataCollection::class));
        }

        return $collection;
    }

    /**
     * Преобразует переданный агентом идентификатор (числовой или человекочитаемый через RecordIdResolverInterface) в первичный ключ
     * @param mixed $value
     * @throws ToolArgumentException
     * @throws NotFoundException
     */
    protected function resolveRecordId($value): string
    {
        $raw = is_scalar($value) ? trim((string) $value) : '';
        if ('' === $raw) {
            throw new ToolArgumentException(__('Не указан идентификатор записи'));
        }

        $resolver = $this->resource->getIdResolver();
        $id = $resolver ? $resolver->resolve($raw) : $raw;
        if (!preg_match(self::NUMERIC_ID_PATTERN, $id)) {
            throw new NotFoundException();
        }

        return $id;
    }

    /**
     * @throws \Exception
     */
    protected function serializeRecord(DataRecord $record, bool $preview = false): array
    {
        return $this->serializer()->serialize($record, $this->resource->getUrlPattern(), $preview);
    }

    protected function serializer(): RecordSerializer
    {
        return App::load(RecordSerializer::class);
    }
}
