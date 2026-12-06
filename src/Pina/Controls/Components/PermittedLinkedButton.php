<?php

namespace Pina\Controls\Components;

use Pina\App;
use Pina\Url;

class PermittedLinkedButton extends LinkedButton
{
    protected function draw(): string
    {
        if (Url::isLocal($this->link) && !App::access()->isPermitted(parse_url($this->link, PHP_URL_PATH) ?? '')) {
            return '';
        }
        return parent::draw();
    }
}