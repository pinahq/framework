<?php

namespace Pina\Mcp;

use RuntimeException;

/**
 * Некорректные аргументы вызова инструмента: возвращается агенту как ошибка инструмента,
 * чтобы он мог исправить запрос
 */
class ToolArgumentException extends RuntimeException
{
}
