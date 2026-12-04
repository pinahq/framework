<?php

namespace Pina\Mcp\Tools;

use Pina\Log;
use Pina\Mcp\McpServer;
use Pina\Mcp\ToolResultDto;

/**
 * Добавление записи во вложенную коллекцию (например, комментария к задаче); срабатывают штатные события коллекции
 */
class AddChildRecordTool extends AbstractChildCollectionTool
{
    public function isReadOnly(): bool
    {
        return false;
    }

    /**
     * @throws \Exception
     */
    protected function execute(array $arguments): ToolResultDto
    {
        $context = $this->makeChildContext($arguments[self::ID_ARGUMENT]);
        unset($arguments[self::ID_ARGUMENT]);

        $children = $this->makeChildCollection();
        $id = $children->add($arguments, $context);

        Log::info(McpServer::LOG_CHANNEL, sprintf('Tool %s added record %s.', $this->getName(), $id), [
            'context' => $context,
        ]);

        $record = $children->getRecord($id);

        return ToolResultDto::success([
            'id' => $id,
            'record' => $this->serializer()->serialize($record),
        ]);
    }
}
