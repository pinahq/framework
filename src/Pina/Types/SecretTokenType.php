<?php

namespace Pina\Types;

/**
 * Секретный токен (API-ключ, секрет вебхука): при отображении значение скрывается
 */
class SecretTokenType extends TokenType
{

    public function draw($value): string
    {
        return '***';
    }

}
