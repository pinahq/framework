<?php

namespace Pina\Menu;

use Pina\App;
use Pina\Container\SingletonTrait;
use Pina\Controls\Control;
use Pina\Controls\Nav\Nav;
use Pina\Url;

class SectionMenuComposer
{
    use SingletonTrait;

    protected $resources = [];

    public function register($link, SectionMenu $menu)
    {
        if (!Url::isLocal($link)) {
            return;
        }

        $path = trim(parse_url($link, PHP_URL_PATH) ?? '', '/');
        if (strpos($path, '/') !== false) {
            return;
        }

        $this->resources[$path] = $menu;
    }

    public function resolve($resource): Control
    {
        $parts = explode('/', $resource);
        return $this->resources[$parts[0]] ?? App::make(Nav::class);
    }

}