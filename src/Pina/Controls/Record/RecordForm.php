<?php

namespace Pina\Controls\Record;

use Pina\App;
use Pina\Controls\Components\ButtonRow;
use Pina\Controls\Components\Card;
use Pina\Controls\Control;
use Pina\Controls\Form\FormControl;
use Pina\Controls\Form\HandledForm;
use Pina\Controls\Form\InputFactoryInterface;
use Pina\Controls\Form\SubmitButton;
use Pina\Data\DataRecord;
use Pina\Data\Field;
use Pina\Data\Schema;
use Pina\Data\SchemaProviderInterface;
use Pina\Html;
use function Pina\__;

/**
 * Форма редактирования
 */
class RecordForm extends HandledForm implements InputFactoryInterface, SchemaProviderInterface
{
    use RecordTrait;

    protected $formClass = '';

    protected RecordFormCompiler $compiler;

    /** @var ButtonRow */
    protected $buttonRow;

    /** Поля с тегом sidebar выводятся отдельной колонкой */
    protected $withSidebar = true;

    public function __construct()
    {
        parent::__construct();
        $this->buttonRow = App::make(ButtonRow::class);
        $this->buttonRow->setMain($this->makeSubmit());
        $this->compiler = $this->makeRecordFormCompiled();
        $this->append($this->compiler);
    }

    public function __clone()
    {
        $this->buttonRow = clone $this->buttonRow;
    }

    /**
     * @return ButtonRow
     */
    public function getButtonRow()
    {
        return $this->buttonRow;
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
        $type = $field->getType();
        $name = $field->getName();
        return App::type($type)->setContext($this->record->getData())->makeControl($field, $this->record->getValue($name));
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

        return Html::zz('.with-sidebar(.main%+aside.sidebar tile%)', $content, $sidebar);
    }

    protected function drawFooter()
    {
        return parent::drawFooter() . $this->buttonRow;
    }

    /**
     * @return SubmitButton
     */
    protected function makeSubmit()
    {
        return App::make(SubmitButton::class)->setTitle(__('Сохранить'));
    }

    public function getSchema(): Schema
    {
        return $this->record->getSchema();
    }


}