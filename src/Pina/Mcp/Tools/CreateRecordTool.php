<?php

namespace Pina\Mcp\Tools;

use Pina\Log;
use Pina\Mcp\McpServer;
use Pina\Mcp\ToolResultDto;

/**
 * Создание записи в коллекции: значения по умолчанию берутся так же, как в форме создания интерфейса
 */
class CreateRecordTool extends AbstractCollectionTool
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
        $collection = $this->makeCollection();

        $data = array_merge($collection->getNewRecord([], [])->getData(), $arguments);
        // форма создания предзаполняет незаданные поля умолчаниями типов; агент передает только нужные поля
        $collection->getCreationSchema()->fillDefaults($data);
        $id = $collection->add($data);

        Log::info(McpServer::LOG_CHANNEL, sprintf('Tool %s created record %s.', $this->getName(), $id), [
            'fields' => array_keys($arguments),
        ]);

        $record = $collection->getRecord($id);

        return ToolResultDto::success([
            'id' => $id,
            'record' => $this->serializeRecord($record),
        ]);
    }
}
