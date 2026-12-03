<?php


namespace Pina\Types;


use Pina\DB\ForeignKey;
use Pina\TableDataGateway;

use function Pina\__;

abstract class QueryDirectoryType extends DirectoryType
{
    protected $cacheSeconds = 0;

    abstract protected function makeQuery(): TableDataGateway;

    /**
     * @return array
     * @throws \Exception
     */
    public function getVariants()
    {
        return $this->makeQuery()->selectId()->selectTitle()->cacheStatic($this->cacheSeconds)->get();
    }

    /**
     * @param mixed $value
     * @return string
     * @throws \Exception
     */
    public function format($value): string
    {
        if (empty($value)) {
            return '';
        }
        return implode(', ', $this->makeQuery()->whereId($value)->selectTitle()->cacheStatic($this->cacheSeconds)->column('title'));
    }

    /**
     * @param mixed $value
     * @param bool $isMandatory
     * @return mixed
     * @throws \Exception
     */
    public function normalize($value, $isMandatory)
    {
        if ($this->isNullable() && !$isMandatory && ('' === $value || is_null($value))) {
            return null;
        }

        if (!$this->makeQuery()->whereId($value)->exists()) {
            throw new ValidateException(__("Выберите значение"));
        }

        return $value;
    }

    /**
     * Ссылка на первичный ключ справочника без действий: их задает поле через Field::applyForeignKey
     * @throws \Exception
     */
    public function getForeignKey(string $field): ?ForeignKey
    {
        $query = $this->makeQuery();
        return (new ForeignKey($field))->references($query->getTable(), $query->getSinglePrimaryKey());
    }

    public function getSize(): int
    {
        return 11;
    }

    public function getSQLType(): string
    {
        return "int(" . $this->getSize() . ")";
    }
}