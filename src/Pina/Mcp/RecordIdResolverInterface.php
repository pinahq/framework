<?php

namespace Pina\Mcp;

/**
 * Преобразует человекочитаемый идентификатор записи (например, TEAM-12 или UC-5) в первичный ключ
 */
interface RecordIdResolverInterface
{
    /**
     * Возвращает первичный ключ или пустую строку, если запись не найдена
     */
    public function resolve(string $value): string;
}
