<?php

namespace Pina\Controls;

use Pina\Html;

class SidebarWrapper extends ControlContainer
{

    /**
     * @var Control[]
     */
    protected $sidebar = [];
    protected $width = 8;

    public function setSidebar(Control $sidebar)
    {
        $this->sidebar = [];
        return $this->addToSidebar($sidebar);
    }

    public function addToSidebar(Control $control)
    {
        $this->sidebar[] = $control;
        return $this;
    }

    public function setWidth($width)
    {
        $this->width = $width;
        return $this;
    }

    protected function draw(): string
    {
        return Html::nest('.container section', $this->drawSidebar() . $this->drawContent(), $this->makeAttributes());
    }

    protected function drawSidebar()
    {
        if (empty($this->sidebar)) {
            return '';
        }
        $r = '';
        foreach ($this->sidebar as $control) {
            $r .= (string)$control;
        }
        return Html::nest('nav.actions', $r);
    }

}
