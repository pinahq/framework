<?php

namespace Pina\Mcp\Tools;

use Pina\Log;
use Pina\Mcp\McpServer;
use Pina\Mcp\ToolArgumentException;
use Pina\Mcp\ToolResultDto;

use function Pina\__;

/**
 * Частичное изменение записи: валидируются и сохраняются только переданные поля
 */
class UpdateRecordTool extends AbstractCollectionTool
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
        $id = $this->resolveRecordId($arguments[self::ID_ARGUMENT] ?? null);
        unset($arguments[self::ID_ARGUMENT]);

        if (empty($arguments)) {
            throw new ToolArgumentException(__('Не переданы поля для изменения'));
        }

        $collection = $this->makeCollection();

        // запись должна быть доступна пользователю; текущие значения нужны как контекст валидации (например, команда)
        $current = $collection->getRecord($id);
        $id = $collection->update($id, array_merge($current->getData(), $arguments), [], array_keys($arguments));

        Log::info(McpServer::LOG_CHANNEL, sprintf('Tool %s updated record %s.', $this->getName(), $id), [
            'fields' => array_keys($arguments),
        ]);

        $record = $collection->getRecord($id);

        return ToolResultDto::success([
            'id' => $id,
            'record' => $this->serializeRecord($record),
        ]);
    }
}
