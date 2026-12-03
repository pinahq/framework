<?php

namespace Pina\Types;

use Exception;
use Pina\App;
use Pina\Data\Field;
use Pina\Data\FieldReference;

/**
 * Счетчик строк другой таблицы, ссылающихся на запись: значение поддерживает БД триггерами.
 * Зависимость - поле дочерней таблицы, тип которого ссылается на таблицу счетчика (getForeignKey):
 * $schema->add('comment_count', __('Комментарии'), CounterType::class)
 *     ->dependsOn(TaskCommentGateway::instance()->makeFieldReference('task_id'));
 * Пользователь счетчик не редактирует: помечай поле setStatic()
 */
class CounterType extends IntegerType
{

    /**
     * @throws Exception
     */
    public function getTriggers(string $table, Field $field): array
    {
        $dependencies = $field->getDependencies();
        if (count($dependencies) != 1) {
            throw new Exception('Counter ' . $table . '.' . $field->getName() . ' must depend on exactly one field of a child table');
        }

        return $this->makeCounterTriggers($table, $field, $dependencies[0], 1);
    }

    /**
     * Триггеры дочерней таблицы зависимости, сдвигающие счетчик на $weight
     * @throws Exception
     */
    protected function makeCounterTriggers(string $table, Field $field, FieldReference $dependency, int $weight): array
    {
        if (count($dependency->getFields()) != 1) {
            throw new Exception('Counter ' . $table . '.' . $field->getName() . ' must depend on exactly one field of a child table');
        }

        $child = $dependency->getGateway();
        $childTable = $child->getTable();
        $foreignKeyField = $dependency->getFields()[0];
        if ($childTable == $table) {
            throw new Exception('Counter ' . $table . '.' . $field->getName() . ' must depend on a field of another table');
        }

        $primaryKey = $this->resolveReferencedKey($child->getSchema()->fieldset([$foreignKeyField])->makeSchema(), $table, $childTable . '.' . $foreignKeyField);

        $counter = '`' . $table . '`.`' . $field->getName() . '`';
        $shift = function (string $row, string $sign) use ($table, $counter, $primaryKey, $foreignKeyField, $weight) {
            return 'UPDATE `' . $table . '`'
                . ' SET ' . $counter . ' = ' . $counter . ' ' . $sign . ' ' . $weight
                . ' WHERE `' . $table . '`.`' . $primaryKey . '` = ' . $row . '.`' . $foreignKeyField . '`';
        };

        return [
            [$childTable, 'after insert', $shift('NEW', '+')],
            [$childTable, 'after delete', $shift('OLD', '-')],
            [
                $childTable,
                'after update',
                'IF NOT (NEW.`' . $foreignKeyField . '` <=> OLD.`' . $foreignKeyField . '`) THEN '
                . $shift('OLD', '-') . '; ' . $shift('NEW', '+') . '; END IF',
            ],
        ];
    }

    /**
     * Первичный ключ таблицы счетчика берется из ссылки, которую описывает тип поля зависимости
     * @throws Exception
     */
    private function resolveReferencedKey(iterable $fields, string $table, string $dependencyName): string
    {
        foreach ($fields as $f) {
            $foreignKey = App::type($f->getType())->getForeignKey($f->getName());
            if (is_null($foreignKey) || $foreignKey->getReferencedTable() != $table) {
                break;
            }
            $keys = $foreignKey->getReferencedKeys();
            $keys = is_array($keys) ? $keys : [$keys];
            if (count($keys) == 1) {
                return $keys[0];
            }
        }

        throw new Exception('Type of ' . $dependencyName . ' must reference the single primary key of ' . $table);
    }
}
