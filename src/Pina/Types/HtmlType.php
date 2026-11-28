<?php

namespace Pina\Types;

use Pina\App;
use Pina\Controls\Control;

/**
 * HTML-контент: при отображении выводится без экранирования, так как значение уже является разметкой.
 * Поле ввода помечено классом init-ckeditor; сам редактор (ckeditor.js и скрипт инициализации editor.js)
 * поставляется проектом в public/
 */
class HtmlType extends TextType
{

    public function draw($value): string
    {
        return $value ?? '';
    }

    protected function makeInput()
    {
        /** @var Control $input */
        $input = parent::makeInput();
        $input->addClass('init-ckeditor');
        $this->includeEditorAssets();
        return $input;
    }

    protected function includeEditorAssets(): void
    {
        App::assets()->addScript('/vendor/ckeditor/ckeditor.js');
        App::assets()->addScript('/editor.js');
        App::assets()->addStyleContent('<style>.ck-editor__editable_inline { min-height: 400px; }</style>');
    }

}
