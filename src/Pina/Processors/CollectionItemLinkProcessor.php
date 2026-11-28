<?php


namespace Pina\Processors;


use Pina\Data\Schema;
use Pina\Html;
use Pina\Http\Location;

/**
 * Преобразует элементы списка в ссылки на странички элементов, ориентируясь на поле id
 */
class CollectionItemLinkProcessor
{
    /** @var Schema */
    private $schema;

    /** @var Location */
    private $location;

    /** @var string[] */
    private $fields;

    /** @var string[] */
    private $context;

    /** @var array */
    private $params;

    /**
     * @param Schema $schema Задает схему данных
     * @param Location $location Ссылка на коллекцию, относительно нее будут строиться вложенные ссылки на элементы
     * @param string[] $fields Перечень полей, которые нужно преобразовать в ссылки. Если не указан, преобразуются все
     * @param array $params Дополнительные параметры ссылки на элемент (попадут в query string), например ['display' => 'edit']
     */
    public function __construct(Schema $schema, Location $location, $fields = [], $context = [], array $params = [])
    {
        $this->params = $params;
        $this->schema = $schema;
        $this->location = $location;
        $this->fields = $fields;
        $this->context = $context;
    }

    public function __invoke($processed, $raw)
    {
        //собираемся преобразовать все поля схемы
        $linedKeys = $this->schema->getFieldNames();
        $primaryKey = $this->schema->getPrimaryKey();
        foreach ($primaryKey as $k => $pkElement) {
            if (isset($this->context[$pkElement])) {
                unset($primaryKey[$k]);
            }
        }
        $pk = array_shift($primaryKey);
        if (empty($pk)) {
            $pk = 'id';
        }
        if ($this->fields) {
            //но, если указан конкретный перечень полей, то преобразуем только его
            $linedKeys = array_intersect($linedKeys, $this->fields);
        }
        foreach ($linedKeys as $key) {
            if (!isset($processed[$key])) {
                continue;
            }
            if (strpos($processed[$key], '<a ')) {
                continue;
            }
            $processed[$key] = Html::a($processed[$key], $this->location->link('@/:id', ['id' => $raw[$pk]] + $this->params));
        }
        return $processed;
    }
}