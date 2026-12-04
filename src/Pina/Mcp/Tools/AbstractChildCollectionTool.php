<?php

namespace Pina\Mcp\Tools;

use Pina\Data\DataCollection;
use Pina\Mcp\CollectionResourceDto;
use Pina\Mcp\InputSchemaBuilder;

/**
 * Инструмент для вложенной коллекции (например, комментарии задачи): доступ проверяется через родительскую запись
 */
abstract class AbstractChildCollectionTool extends AbstractCollectionTool
{
    private string $childCollectionClass;
    private string $parentField;

    /**
     * @param CollectionResourceDto $parent родительский ресурс, через который проверяется доступ
     * @param string $childCollectionClass класс вложенной коллекции
     * @param string $parentField поле вложенной коллекции, ссылающееся на родителя
     */
    public function __construct(
        string $name,
        string $title,
        string $description,
        CollectionResourceDto $parent,
        string $childCollectionClass,
        string $parentField,
        InputSchemaBuilder $input
    ) {
        parent::__construct($name, $title, $description, $parent, $input);
        $this->childCollectionClass = $childCollectionClass;
        $this->parentField = $parentField;
    }

    /**
     * Проверяет доступ к родительской записи и возвращает контекст вложенной коллекции
     * @param mixed $parentId
     * @throws \Exception
     */
    protected function makeChildContext($parentId): array
    {
        $id = $this->resolveRecordId($parentId);
        $this->makeCollection()->getRecord($id);

        return [$this->parentField => $id];
    }

    protected function makeChildCollection(): DataCollection
    {
        return $this->makeDataCollection($this->childCollectionClass);
    }
}
