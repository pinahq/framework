<?php

namespace Pina\Controls\Record;

use Pina\App;
use Pina\Controls\Components\Card;
use Pina\Controls\Control;
use Pina\Controls\ControlContainer;
use Pina\Controls\Form\FormControl;
use Pina\Controls\Form\FormStatic;
use Pina\Controls\Form\InputFactoryInterface;
use Pina\Data\DataRecord;
use Pina\Data\Field;
use Pina\Data\Schema;
use Pina\Data\SchemaProviderInterface;
use Pina\Html;

class RecordView extends ControlContainer implements InputFactoryInterface, SchemaProviderInterface
{
    use RecordTrait;

    protected RecordFormCompiler $compiler;

    /** Контекстное меню записи (context.js) */
    protected $withContextMenu = true;

    /** Поля с тегом sidebar выводятся отдельной колонкой */
    protected $withSidebar = true;

    public function __construct()
    {
        $this->compiler = $this->makeRecordFormCompiled();
        $this->append($this->compiler);
        if ($this->withContextMenu) {
            $this->setDataAttribute('resource', App::resource('@/context-menu'));
            $this->addClass('context form');
        }
    }

    /**
     * @return string
     * @throws \Exception
     */
    protected function draw(): string
    {
        if ($this->withContextMenu) {
            App::assets()->addScript('/vendor/simple-css-styles/src/context/context.js');
        }
        return Html::nest('div', $this->drawContent(), $this->makeAttributes());
    }

    protected function drawContent(): string
    {
        if (!$this->withSidebar) {
            return parent::drawContent();
        }

        $sidebar = App::make(Card::class);

        $schema = $this->record->getSchema();
        $schema->forgetHiddenStatic();

        $found = false;
        foreach ($schema->getIterator() as $field) {
            if ($field->hasTag('sidebar')) {
                $sidebar->append($this->makeInput($field, $this->record));
                $schema->forgetField($field->getName());
                $found = true;
            }
        }

        $content = parent::drawContent();

        if (!$found) {
            return $content;
        }
        $this->addClass('with-sidebar');

        return Html::zz('.main%+.sidebar tile%', $content, $sidebar);
    }

    protected function makeRecordFormCompiled(): RecordFormCompiler
    {
        /** @var RecordFormCompiler $compiler */
        $compiler = App::make(RecordFormCompiler::class);
        $compiler->load($this, $this);

        return $compiler;
    }

    /**
     * @param Field $field
     * @param DataRecord $data
     * @return Control|FormControl
     * @throws \Exception
     */
    public function makeInput(Field $field)
    {
        $name = $field->getName();
        $value = $this->record->getInteractiveValue($name);
        return $this->makeFormStatic()
            ->setName($name)
            ->setTitle($field->getTitle())
            ->setValue($value);
    }

    /**
     * @return FormStatic
     */
    protected function makeFormStatic()
    {
        return App::make(FormStatic::class);
    }

    public function getSchema(): Schema
    {
        return $this->record->getSchema();
    }


}