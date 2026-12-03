<?php

namespace Pina\Data;

use Pina\TableDataGateway;

/**
 * Ссылка на поле или набор полей таблицы, от которых зависит значение другого поля.
 * Схему таблицы не читает: ссылка создается внутри getSchema() того же Gateway
 */
class FieldReference
{
    /** @var TableDataGateway */
    private $gateway;

    /** @var string[] */
    private $fields;

    public function __construct(TableDataGateway $gateway, array $fields)
    {
        $this->gateway = clone $gateway;
        $this->fields = array_values($fields);
    }

    public function getGateway(): TableDataGateway
    {
        return clone $this->gateway;
    }

    /**
     * @return string[]
     */
    public function getFields(): array
    {
        return $this->fields;
    }
}
