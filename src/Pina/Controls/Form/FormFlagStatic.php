<?php


namespace Pina\Controls\Form;

use Pina\Html;

class FormFlagStatic extends FormStatic
{

    // без класса filled из FormStatic: флаг рисуется символом, а не полем form-static
    protected function makeAttributes($attributes = [])
    {
        return FormInput::makeAttributes($attributes);
    }

    protected function drawInput()
    {
        $symbol = $this->value == 'Y'
            ? Html::nest('span.ff ff-checked', '☑')
            : Html::nest('span.ff', '☒');
        if ($this->compact) {
            $symbol .= $this->title;
        }
        return $symbol;
    }

}