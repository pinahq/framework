<?php

namespace Pina\Mcp\Tools;

use LogicException;
use Pina\App;
use Pina\Mcp\InputSchemaBuilder;
use Pina\Mcp\ToolResultDto;
use Pina\Types\DirectoryType;

/**
 * Справочник допустимых значений поля: те же варианты, что пользователь видит в выпадающих списках форм
 */
class LookupTool extends AbstractTool
{
    private string $typeClass;

    /**
     * @param string $typeClass наследник DirectoryType, варианты которого возвращает инструмент
     * @param InputSchemaBuilder|null $context аргументы, которые передаются типу как контекст (например, team_id)
     */
    public function __construct(
        string $name,
        string $title,
        string $description,
        string $permissionResource,
        string $typeClass,
        ?InputSchemaBuilder $context = null
    ) {
        if (!is_subclass_of($typeClass, DirectoryType::class)) {
            throw new LogicException(sprintf('Class %s must extend %s.', $typeClass, DirectoryType::class));
        }

        parent::__construct($name, $title, $description, $permissionResource, $context ?? new InputSchemaBuilder());
        $this->typeClass = $typeClass;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    protected function execute(array $arguments): ToolResultDto
    {
        $context = array_filter($arguments, function ($value) {
            return null !== $value && '' !== $value;
        });

        // тип - разделяемый экземпляр, поэтому после выборки возвращаем ему пустой контекст
        $type = App::type($this->typeClass);
        try {
            $variants = $type->setContext($context)->getVariants();
        } finally {
            $type->setContext([]);
        }

        return ToolResultDto::success(['items' => array_values($variants)]);
    }
}
