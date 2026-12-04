<?php

namespace Pina\Mcp;

interface ToolInterface
{
    public function getName(): string;

    public function getTitle(): string;

    public function getDescription(): string;

    /**
     * JSON Schema входных аргументов инструмента
     */
    public function getInputSchema(): array;

    public function isReadOnly(): bool;

    /**
     * Доступен ли инструмент текущему пользователю
     */
    public function isAvailable(): bool;

    public function call(array $arguments): ToolResultDto;
}
