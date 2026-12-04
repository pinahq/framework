<?php

namespace Pina\Mcp;

use LogicException;
use Pina\TableDataGateway;

/**
 * Ищет первичный ключ по уникальному полю-ключу таблицы (например, task.key = TEAM-12)
 */
class KeyFieldIdResolver implements RecordIdResolverInterface
{
    private const NUMERIC_ID_PATTERN = '/^\d+$/';

    private string $gatewayClass;
    private string $keyField;

    public function __construct(string $gatewayClass, string $keyField)
    {
        if (!is_subclass_of($gatewayClass, TableDataGateway::class)) {
            throw new LogicException(sprintf('Class %s must extend %s.', $gatewayClass, TableDataGateway::class));
        }

        $this->gatewayClass = $gatewayClass;
        $this->keyField = $keyField;
    }

    public function resolve(string $value): string
    {
        if (preg_match(self::NUMERIC_ID_PATTERN, $value)) {
            return $value;
        }

        /** @var TableDataGateway $query */
        $query = call_user_func([$this->gatewayClass, 'instance']);

        return (string) $query
            ->whereBy($this->keyField, $value)
            ->value('id');
    }
}
