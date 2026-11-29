<?php

namespace Pina\Controls\Form;

use Pina\Html;

/**
 * Поле ввода без ввода :) с выводом текстовой информации вместо ввода
 * @package Pina\Controls
 */
class FormStatic extends FormInput
{
    protected $descriptionAsTooltip = false;

    protected function makeAttributes($attributes = [])
    {
        $attributes['class'] = trim(($attributes['class'] ?? '') . ' filled');
        return parent::makeAttributes($attributes);
    }

    protected function drawInput()
    {
        return Html::tag('div', $this->value, ['class' => 'form-control form-static']);
    }

}
