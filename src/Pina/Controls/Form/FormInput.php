<?php

namespace Pina\Controls\Form;

use Pina\Html;

/**
 * Текстовое поле ввода
 * @package Pina\Controls
 */
class FormInput extends FormControl
{
    protected $title = '';
    protected $name = '';
    protected $value = '';
    protected $description = '';
    protected $type = 'text';
    protected $placeholder = null;
    protected $required = false;
    protected $compact = false;
    /** Описание поля выводится подсказкой, иначе текстом под полем */
    protected $descriptionAsTooltip = true;
    /** Обязательное поле проверяется браузером через атрибут required */
    protected $withRequiredAttribute = true;

    /**
     * @param string $title
     * @return $this
     */
    public function setTitle(string $title): FormControl
    {
        $this->title = $title;
        return $this;
    }

    /**
     * @param string $name
     * @return $this
     */
    public function setName(string $name): FormControl
    {
        $this->name = $name;
        return $this;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setValue($value): FormControl
    {
        $this->value = $value;
        return $this;
    }

    /**
     * @param string $type
     * @return $this
     */
    public function setType(string $type): FormControl
    {
        $this->type = $type;
        return $this;
    }

    public function setDescription(string $description): FormControl
    {
        $this->description = $description;
        return $this;
    }

    /**
     * @param string $placeholder
     * @return $this
     */
    public function setPlaceholder(string $placeholder): FormControl
    {
        $this->placeholder = $placeholder;
        return $this;
    }

    public function setRequired(bool $required = true): FormControl
    {
        $this->required = $required;
        return $this;
    }

    public function setCompact(bool $compact = true): FormControl
    {
        $this->compact = $compact;
        return $this;
    }

    protected function draw(): string
    {
        if ($this->compact) {
            return $this->drawContent();
        }
        return Html::tag(
            'div',
            $this->drawContent(),
            $this->makeAttributes(['class' => 'form-group'])
        );
    }

    protected function drawContent(): string
    {
        $r = $this->title ? Html::tag('label', $this->getLabelContent(), ['class' => 'control-label']) : '';
        $r .= $this->drawControl();
        return $r;
    }

    protected function getLabelContent()
    {
        return $this->title . ($this->required ? ' *' : '');
    }

    protected function drawControl()
    {
        $input = $this->drawInput();
        $description = $this->drawDescription();
        if (!$this->descriptionAsTooltip) {
            return $input . $description;
        }
        if ($description) {
            return Html::nest('.input-group', $input . $description);
        }
        return $input;
    }

    protected function drawInput()
    {
        return Html::tag('input', '', $this->makeInputOptions());
    }

    protected function drawDescription()
    {
        if (empty($this->description)) {
            return '';
        }
        if (!$this->descriptionAsTooltip) {
            return Html::nest('span.help-block text-muted/small', $this->description);
        }
        return Html::nest('a.tooltip[href=#]/div', $this->description);
    }

    protected function makeInputOptions()
    {
        $options = ['type' => $this->type, 'value' => $this->value, 'class' => 'form-control'];
        if ($this->name) {
            $options['name'] = $this->name;
        }
        if ($this->placeholder) {
            $options['placeholder'] = $this->placeholder;
        }
        if ($this->required && $this->withRequiredAttribute) {
            $options['required'] = true;
        }
        return $options;
    }

}
