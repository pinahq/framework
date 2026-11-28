<?php

namespace Pina\Controls\Components;

use Pina\Controls\Control;
use Pina\Html;

/**
 * Сообщение-уведомление. Добавляется к другим контролам
 * через append/prepend, поэтому не привязано к конкретной форме
 */
class Alert extends Control
{
    /** стили оформления сообщения */
    public const STYLE_SUCCESS = 'success';
    public const STYLE_DANGER = 'danger';
    public const STYLE_WARNING = 'warning';
    public const STYLE_INFO = 'info';

    /** @var string текст сообщения */
    private $text = '';

    /** @var string стиль оформления */
    private $style = self::STYLE_INFO;

    public function setText(string $text): self
    {
        $this->text = $text;

        return $this;
    }

    public function setStyle(string $style): self
    {
        $this->style = $style;

        return $this;
    }

    protected function draw(): string
    {
        if ('' === $this->text) {
            return '';
        }

        return Html::tag(
            'div',
            $this->drawContent(),
            $this->makeAttributes(['class' => 'alert alert-' . $this->style])
        );
    }

    protected function drawContent()
    {
        return Html::encode($this->text);
    }
}
