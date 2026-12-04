<?php

namespace Pina\Mcp;

/**
 * Отрезает от идентификатора текстовый префикс (например, UC-12 -> 12)
 */
class PrefixedIdResolver implements RecordIdResolverInterface
{
    private string $prefix;

    public function __construct(string $prefix)
    {
        $this->prefix = $prefix;
    }

    public function resolve(string $value): string
    {
        if (0 === strncasecmp($value, $this->prefix, strlen($this->prefix))) {
            return substr($value, strlen($this->prefix));
        }

        return $value;
    }
}
