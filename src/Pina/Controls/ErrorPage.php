<?php

namespace Pina\Controls;

use function Pina\__;

/**
 * Страница ошибки. Проекты настраивают ее через наследника, зарегистрированного в контейнере:
 * makeLayout() задает лейаут, *Text()-методы - содержимое для конкретных кодов
 */
class ErrorPage extends Control
{
    protected $code;

    public function load(string $code)
    {
        $this->code = $code;
    }

    protected function draw(): string
    {
        return $this->resolveText();
    }

    protected function resolveText(): string
    {
        switch (substr($this->code, 0, 3)) {
            case '403':
                return $this->forbiddenText();
            case '404':
                return $this->notFoundText();
            case '500':
                return $this->internalErrorText();
        }
        return $this->otherText();
    }

    protected function forbiddenText(): string
    {
        return __('Доступ запрещен');
    }

    protected function notFoundText(): string
    {
        return __('Страница не найдена');
    }

    protected function internalErrorText(): string
    {
        return __('Ошибка загрузки страницы');
    }

    protected function otherText(): string
    {
        return $this->code;
    }

}
