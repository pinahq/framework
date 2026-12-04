<?php

namespace Pina\Mcp;

use LogicException;

/**
 * Реестр инструментов MCP-сервера; модули могут добавлять свои инструменты через App::onLoad(ToolRegistry::class, ...)
 */
class ToolRegistry
{
    /** @var ToolInterface[] */
    private array $tools = [];

    public function add(ToolInterface $tool): self
    {
        $name = $tool->getName();
        if (isset($this->tools[$name])) {
            throw new LogicException(sprintf('MCP tool %s is already registered.', $name));
        }

        $this->tools[$name] = $tool;

        return $this;
    }

    public function find(string $name): ?ToolInterface
    {
        return $this->tools[$name] ?? null;
    }

    /**
     * @return ToolInterface[]
     */
    public function all(): array
    {
        return array_values($this->tools);
    }
}
