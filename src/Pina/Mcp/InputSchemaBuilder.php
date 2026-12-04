<?php

namespace Pina\Mcp;

use Pina\App;
use stdClass;

use function Pina\__;

/**
 * Строит JSON Schema входных аргументов инструмента и отбирает из запроса только объявленные аргументы
 */
class InputSchemaBuilder
{
    private const TYPE_OBJECT = 'object';
    private const TYPE_STRING = 'string';
    private const TYPE_INTEGER = 'integer';
    private const TYPE_ARRAY = 'array';
    private const VARIANT_SEPARATOR = '; ';

    private array $properties = [];
    private array $required = [];
    /** @var InputSchemaBuilder[] */
    private array $objects = [];
    /** @var InputSchemaBuilder[] */
    private array $objectLists = [];

    public function string(string $name, string $description, bool $required = false): self
    {
        return $this->addProperty($name, ['type' => self::TYPE_STRING, 'description' => $description], $required);
    }

    public function integer(string $name, string $description, bool $required = false): self
    {
        return $this->addProperty($name, ['type' => self::TYPE_INTEGER, 'description' => $description], $required);
    }

    public function integerList(string $name, string $description, bool $required = false): self
    {
        return $this->addProperty(
            $name,
            ['type' => self::TYPE_ARRAY, 'items' => ['type' => self::TYPE_INTEGER], 'description' => $description],
            $required
        );
    }

    /**
     * Вложенный объект, поля которого описаны вложенным строителем
     */
    public function object(string $name, InputSchemaBuilder $properties, string $description, bool $required = false): self
    {
        $this->objects[$name] = $properties;

        return $this->addProperty($name, ['description' => $description] + $properties->build(), $required);
    }

    /**
     * Список объектов одной структуры
     */
    public function objectList(string $name, InputSchemaBuilder $item, string $description, bool $required = false): self
    {
        $this->objectLists[$name] = $item;

        return $this->addProperty(
            $name,
            ['type' => self::TYPE_ARRAY, 'items' => $item->build(), 'description' => $description],
            $required
        );
    }

    /**
     * Строковое поле с фиксированным набором значений
     */
    public function choice(string $name, array $values, string $description, bool $required = false): self
    {
        return $this->addProperty(
            $name,
            ['type' => self::TYPE_STRING, 'enum' => array_values($values), 'description' => $description],
            $required
        );
    }

    /**
     * Поле, значения которого берутся из перечисления типа данных (наследника EnumType)
     */
    public function enum(string $name, string $enumTypeClass, string $description, bool $required = false): self
    {
        $values = [];
        $hints = [];
        foreach (App::type($enumTypeClass)->getVariants() as $variant) {
            $id = (string) ($variant['id'] ?? '');
            if ('' === $id) {
                continue;
            }
            $values[] = $id;
            $hints[] = sprintf('%s: %s', $id, $variant['title'] ?? $id);
        }

        return $this->choice($name, $values, $description . ' (' . implode(self::VARIANT_SEPARATOR, $hints) . ')', $required);
    }

    public function build(): array
    {
        $schema = [
            'type' => self::TYPE_OBJECT,
            'properties' => empty($this->properties) ? new stdClass() : $this->properties,
            'additionalProperties' => false,
        ];

        if (!empty($this->required)) {
            $schema['required'] = $this->required;
        }

        return $schema;
    }

    /**
     * Проверяет обязательные аргументы и возвращает только объявленные в схеме, включая вложенные объекты
     * @param string $path путь к текущему объекту для сообщений об ошибках
     * @throws ToolArgumentException
     */
    public function extract(array $arguments, string $path = ''): array
    {
        foreach ($this->required as $name) {
            if (!isset($arguments[$name]) || '' === $arguments[$name] || [] === $arguments[$name]) {
                throw new ToolArgumentException(sprintf(__('Не указан обязательный аргумент %s'), $path . $name));
            }
        }

        $result = array_intersect_key($arguments, $this->properties);

        foreach ($this->objects as $name => $builder) {
            if (isset($result[$name])) {
                $result[$name] = $builder->extract($this->requireObject($result[$name], $path . $name), $path . $name . '.');
            }
        }

        foreach ($this->objectLists as $name => $builder) {
            if (!isset($result[$name])) {
                continue;
            }

            if (!is_array($result[$name]) || !$this->isList($result[$name])) {
                throw new ToolArgumentException(sprintf(__('Аргумент %s должен быть списком'), $path . $name));
            }

            $items = [];
            foreach ($result[$name] as $index => $item) {
                $itemPath = sprintf('%s%s[%d]', $path, $name, $index);
                $items[] = $builder->extract($this->requireObject($item, $itemPath), $itemPath . '.');
            }
            $result[$name] = $items;
        }

        return $result;
    }

    /**
     * @param mixed $value
     * @throws ToolArgumentException
     */
    private function requireObject($value, string $path): array
    {
        // пустой объект JSON декодируется в пустой массив
        if (!is_array($value) || (!empty($value) && $this->isList($value))) {
            throw new ToolArgumentException(sprintf(__('Аргумент %s должен быть объектом'), $path));
        }

        return $value;
    }

    private function isList(array $value): bool
    {
        return array_keys($value) === range(0, count($value) - 1) || empty($value);
    }

    private function addProperty(string $name, array $definition, bool $required): self
    {
        $this->properties[$name] = $definition;
        if ($required) {
            $this->required[] = $name;
        }

        return $this;
    }
}
