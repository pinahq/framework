<?php

namespace Pina\Controls\Nav;

use Pina\Html;

/**
 * Меню, которое само рисуется выпадающим пунктом li.dropdown с заголовком.
 * В отличие от DropdownNavItem не требует ссылки и отдельного Nav для подменю.
 * Пустое меню не выводится.
 */
abstract class DropdownMenu extends Nav
{

    abstract protected function getTitle(): string;

    protected function draw(): string
    {
        $inner = parent::draw();
        if (empty($inner)) {
            return '';
        }
        return Html::zz('li.dropdown(a[href=#]%+.dropdown-menu%)', $this->getTitle(), $inner);
    }

}
