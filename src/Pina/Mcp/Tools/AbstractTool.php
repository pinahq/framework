<?php

namespace Pina\Mcp\Tools;

use Pina\App;
use Pina\Mcp\InputSchemaBuilder;
use Pina\Mcp\ToolInterface;
use Pina\Mcp\ToolResultDto;

abstract class AbstractTool implements ToolInterface
{
    private string $name;
    private string $title;
    private string $description;
    private string $permissionResource;
    private InputSchemaBuilder $input;

    /**
     * @param string $permissionResource ресурс роутера для проверки прав; пустая строка - доступно любому, кто прошел авторизацию MCP
     */
    public function __construct(
        string $name,
        string $title,
        string $description,
        string $permissionResource,
        InputSchemaBuilder $input
    ) {
        $this->name = $name;
        $this->title = $title;
        $this->description = $description;
        $this->permissionResource = $permissionResource;
        $this->input = $input;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getInputSchema(): array
    {
        return $this->input->build();
    }

    public function isAvailable(): bool
    {
        return '' === $this->permissionResource || App::access()->isPermitted($this->permissionResource);
    }

    public function call(array $arguments): ToolResultDto
    {
        return $this->execute($this->input->extract($arguments));
    }

    /**
     * @param array $arguments проверенные аргументы, объявленные во входной схеме
     */
    abstract protected function execute(array $arguments): ToolResultDto;
}
