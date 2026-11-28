<?php

namespace Pina\DB;

use Exception;
use Pina\Data\Schema;
use Pina\Types\CheckedEnabledType;

use function Pina\__;

/**
 * Мягкое удаление для наследников TableDataGateway: запись не стирается,
 * а помечается флагом deleted = 'Y' и исключается из выборок через whereNotDeleted()
 */
trait SoftDeleteTrait
{

    /**
     * Добавляет в схему таблицы скрытый флаг удаления с индексом
     */
    protected function addDeletedField(Schema $schema): Schema
    {
        $schema->add('deleted', __('Удален'), CheckedEnabledType::class)
            ->setDefault('N')
            ->setStatic()
            ->setHidden();
        $schema->addKey(['deleted']);

        return $schema;
    }

    /**
     * @return $this
     */
    public function whereNotDeleted()
    {
        return $this->whereBy('deleted', 'N');
    }

    /**
     * @param int|string $id
     * @return int
     * @throws Exception
     */
    public function markDeleted($id)
    {
        return $this->whereId($id)->update(['deleted' => 'Y']);
    }

}
