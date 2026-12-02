<?php


namespace Pina\Menu;

use Pina\Container\SingletonTrait;
use Pina\Controls\Nav\Nav;

/**
 * Меню администрирования: модули добавляют в него разделы через Route::addToMenu(AdminMenu::load()),
 * пункты без прав доступа не выводятся
 */
class AdminMenu extends Nav
{
    use SingletonTrait;

    public function __construct()
    {
        parent::__construct();
        $this->addClass('bar');
    }

}
