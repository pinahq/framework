<?php

namespace Pina\Controls\Form;

use Pina\Controls\ControlContainer;
use Pina\Html;

class FormRow extends ControlContainer
{
    protected function draw(): string
    {
        return Html::nest('.row form-group', $this->drawContent(), $this->makeAttributes());
    }

}
