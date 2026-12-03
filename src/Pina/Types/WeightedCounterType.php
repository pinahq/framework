<?php

namespace Pina\Types;

use Exception;
use Pina\Data\Field;
use Pina\TableDataGateway;

/**
 * Взвешенная сумма строк нескольких дочерних таблиц: каждая строка сдвигает значение на вес своей таблицы.
 * Тип создается объектом с весами по классам Gateway, зависимости - поля дочерних таблиц:
 * $schema->add('popularity', __('Популярность'), new WeightedCounterType([
 *     PostLikeGateway::class => 1,
 *     PostCommentGateway::class => 2,
 * ]))->dependsOn(
 *     PostLikeGateway::instance()->makeFieldReference('post_id'),
 *     PostCommentGateway::instance()->makeFieldReference('post_id')
 * );
 */
class WeightedCounterType extends CounterType
{
    /** @var int[] вес строки по классу Gateway дочерней таблицы */
    protected $weights = [];

    /**
     * @param int[] $weights [класс Gateway => вес строки]
     */
    public function __construct(array $weights)
    {
        $this->weights = $weights;
    }

    /**
     * @throws Exception
     */
    public function getTriggers(string $table, Field $field): array
    {
        $dependencies = $field->getDependencies();
        if (empty($dependencies)) {
            throw new Exception('Weighted counter ' . $table . '.' . $field->getName() . ' must depend on fields of child tables');
        }

        $triggers = [];
        foreach ($dependencies as $dependency) {
            $weight = $this->resolveWeight($dependency->getGateway());
            if (is_null($weight)) {
                throw new Exception('Weighted counter ' . $table . '.' . $field->getName() . ' has no weight for ' . get_class($dependency->getGateway()));
            }
            $triggers = array_merge($triggers, $this->makeCounterTriggers($table, $field, $dependency, $weight));
        }

        return $triggers;
    }

    /**
     * Вес ищется через instanceof: Gateway может быть подменен наследником через контейнер
     */
    private function resolveWeight(TableDataGateway $gateway): ?int
    {
        foreach ($this->weights as $gatewayClass => $weight) {
            if ($gateway instanceof $gatewayClass) {
                return $weight;
            }
        }
        return null;
    }
}
