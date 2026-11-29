<?php


namespace Pina\Controls\Record;


use Pina\App;
use Pina\Html;

use function Pina\__;

class PopupFilterForm extends FilterForm
{

    protected $title = '';

    public function __construct()
    {
        parent::__construct();

        $this->title = __('Поиск');
        $this->addClass('popup popup-dialog popup-wide');
    }

    protected function draw(): string
    {
        if ($this->record->getSchema()->isEmpty()) {
            return '';
        }

        return $this->drawFilterPreview() . parent::draw();
    }

    protected function drawFilterPreview()
    {
        $r = $this->drawFilled();
        return Html::nest(
            'a.btn[data-toggle-modal=.' . $this->formClass . '][href=#]/i.fa fa-search+span',
            ' ' . Html::encode($this->title . ($r ? ' "' . $r . '"' : ''))
        );
    }

    protected function drawHeader()
    {
        return Html::nest('header/button.close[type=button][data-close-modal]+h3', $this->title) . parent::drawHeader();
    }

    protected function drawFilled()
    {
        $data = $this->record->getData();

        $r = [];
        foreach ($this->record->getSchema() as $field) {
            if ($field->isHidden()) {
                continue;
            }

            $value = $data[$field->getName()] ?? null;

            if (empty($value)) {
                continue;
            }

            // значения приходят из query string: только текст, экранируется в drawFilterPreview
            $formatted = App::type($field->getType())->format($value);

            $r[] = $field->getTitle() . ': ' . $formatted;
        }

        return implode(', ', $r);
    }

    protected function makeRecordFormCompiled(): RecordFormCompiler
    {
        /** @var BodyLessRecordFormCompiler $compiler */
        $compiler = App::make(BodyLessRecordFormCompiler::class);
        $compiler->load($this, $this);

        return $compiler;
    }

}