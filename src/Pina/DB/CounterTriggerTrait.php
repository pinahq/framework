<?php

namespace Pina\DB;

use Exception;
use Pina\TableDataGateway;

/**
 * Денормализованный счетчик для наследников TableDataGateway: триггеры на вставку и удаление
 * строки сдвигают поле-счетчик родительской записи на вес строки
 */
trait CounterTriggerTrait
{

    /**
     * Строит триггеры в формате getTriggers()
     * @param TableDataGateway $parent таблица со счетчиком
     * @param string $foreignKey поле текущей таблицы, ссылающееся на первичный ключ родителя
     * @param string $counterField поле-счетчик в таблице родителя
     * @param int $weight на сколько меняется счетчик при добавлении одной строки
     * @return array[]
     * @throws Exception
     */
    protected function makeCounterTriggers(TableDataGateway $parent, string $foreignKey, string $counterField, int $weight = 1): array
    {
        return [
            [$this->getTable(), 'after insert', $this->makeCounterShift($parent, $foreignKey, $counterField, 'NEW', '+ ' . $weight)],
            [$this->getTable(), 'after delete', $this->makeCounterShift($parent, $foreignKey, $counterField, 'OLD', '- ' . $weight)],
        ];
    }

    /**
     * @throws Exception
     */
    private function makeCounterShift(TableDataGateway $parent, string $foreignKey, string $counterField, string $row, string $shift): string
    {
        $table = $parent->getSource();
        $counter = $table . '.`' . $counterField . '`';

        return 'UPDATE ' . $table
            . ' SET ' . $counter . ' = ' . $counter . ' ' . $shift
            . ' WHERE ' . $table . '.`' . $parent->singlePrimaryKeyField() . '` = ' . $row . '.`' . $foreignKey . '`';
    }

}
