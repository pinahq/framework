<?php

namespace Pina\Mcp\Tools;

use Pina\Mcp\ToolResultDto;

/**
 * Все записи вложенной коллекции родительской записи (например, комментарии задачи) в порядке коллекции
 */
class ListChildRecordsTool extends AbstractChildCollectionTool
{
    public function isReadOnly(): bool
    {
        return true;
    }

    /**
     * @throws \Exception
     */
    protected function execute(array $arguments): ToolResultDto
    {
        $context = $this->makeChildContext($arguments[self::ID_ARGUMENT]);
        $table = $this->makeChildCollection()->getList([], 0, 0, $context);

        $items = [];
        foreach ($table as $record) {
            $items[] = $this->serializer()->serialize($record);
        }

        return ToolResultDto::success(['items' => $items]);
    }
}
