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
     * Проверяет обязательные аргументы и возвращает только объявленные в схеме
     * @throws ToolArgumentException
     */
    public function extract(array $arguments): array
    {
        foreach ($this->required as $name) {
            if (!isset($arguments[$name]) || '' === $arguments[$name] || [] === $arguments[$name]) {
                throw new ToolArgumentException(sprintf(__('Не указан обязательный аргумент %s'), $name));
            }
        }

        return array_intersect_key($arguments, $this->properties);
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
