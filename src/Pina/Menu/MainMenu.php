<?php


namespace Pina\Menu;

use Pina\Controls\Nav\Nav;

class MainMenu extends Nav
{
    public function __construct()
    {
        parent::__construct();
        $this->addClass('bar');
        $this->addClass('desktop');
    }

    public function merge(Nav $nav)
    {
        $this->inner = array_merge($this->inner, $nav->inner);
    }

}