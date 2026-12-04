<?php

namespace Pina\Mcp\Tools;

use Pina\Mcp\CollectionResourceDto;
use Pina\Mcp\InputSchemaBuilder;
use Pina\Mcp\ToolResultDto;

/**
 * Получение карточки записи коллекции по идентификатору
 */
class GetRecordTool extends AbstractCollectionTool
{
    public function __construct(
        string $name,
        string $title,
        string $description,
        CollectionResourceDto $resource,
        string $idDescription
    ) {
        $input = (new InputSchemaBuilder())->string(self::ID_ARGUMENT, $idDescription, true);

        parent::__construct($name, $title, $description, $resource, $input);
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
        $id = $this->resolveRecordId($arguments[self::ID_ARGUMENT]);
        $record = $this->makeCollection()->getRecord($id);

        return ToolResultDto::success($this->serializeRecord($record));
    }
}
