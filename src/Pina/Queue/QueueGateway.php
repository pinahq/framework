<?php

namespace Pina\Queue;

use Pina\Data\Schema;
use Pina\TableDataGateway;
use Pina\Types\BlobType;
use Pina\Types\IntegerType;
use Pina\Types\LongStringType;
use Pina\Types\StringType;
use Pina\Types\TimestampType;
use Pina\Types\UUIDType;

class QueueGateway extends TableDataGateway
{

    public function getTable(): string
    {
        return "queue";
    }

    /**
     * @return Schema
     * @throws \Exception
     */
    public function getSchema(): Schema
    {
        $schema = parent::getSchema();
        $schema->add('id', 'ID', UUIDType::class)->setMandatory()->setImmutable()->setStatic();
        $schema->setPrimaryKey('id');
        $schema->add('handler', 'Handler', StringType::class)->setMandatory()->setImmutable();
        $schema->add('payload', 'Payload', BlobType::class)->setImmutable();
        $schema->add('priority', 'Priority', IntegerType::class)->setImmutable();
        $schema->add('delay', 'Delay', IntegerType::class)->setStatic();
        $schema->add('error', 'Error', LongStringType::class)->setDetailed()->setStatic();
        $schema->add('worker_id', 'Worker ID', IntegerType::class)->setNullable()->setStatic();
        $schema->addCreatedAt('Created at');
        $schema->add('scheduled_at', 'Scheduled at', TimestampType::class)->setNullable()->setStatic();
        $schema->add('started_at', 'Started at', TimestampType::class)->setNullable()->setStatic();
        $schema->addKey(['priority', 'scheduled_at']);
        return $schema;
    }

    public function getTriggers()
    {
        return array_merge(parent::getTriggers(), [
            [
                $this->getTable(),
                'before insert',
                "SET NEW.id=UUID(), NEW.scheduled_at=NEW.created_at+NEW.delay;"
            ],
        ]);
    }

    public function whereScheduled()
    {
        return $this->where($this->getAlias() . '.scheduled_at < NOW()');
    }

    public function start()
    {
        return $this->updateOperation($this->getAlias() . '.started_at=NOW()');
    }

    public function pushOff($delay, $message)
    {
        $delay = intval($delay);
        $message = substr($message,0, 1000);
        $alias = $this->getAlias();
        return $this->updateOperation(
            "$alias.worker_id=NULL,"
            . "$alias.scheduled_at=NOW() + INTERVAL $alias.delay SECOND + INTERVAL $delay SECOND,"
            . "$alias.delay=$alias.delay * 2 + $delay,"
            . "$alias.error='" . $this->db->escape($message) . "'"
        );
    }

    public function pullToHead()
    {
        $alias = $this->getAlias();
        return $this->updateOperation($alias . '.scheduled_at=NOW(), ' . $alias . '.delay=0');
    }

}
