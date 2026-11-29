<?php

namespace Pina\Controls\Form;

use Pina\Html;

/**
 * Статичное поле без подписи, выводится компактным блоком без оформления form-static
 */
class UntitledFormStatic extends FormStatic
{
    protected function makeAttributes($attributes = [])
    {
        return FormInput::makeAttributes($attributes);
    }

    protected function drawContent(): string
    {
        return $this->drawControl();
    }

    protected function drawInput()
    {
        return Html::tag('div', $this->value, ['class' => 'form-control-static']);
    }
}
