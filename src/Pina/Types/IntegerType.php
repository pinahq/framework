<?php

namespace Pina\Types;

use Pina\App;
use Pina\Controls\Form\FormControl;
use Pina\Controls\Form\FormInput;
use Pina\Controls\Form\FormStatic;
use Pina\Controls\Form\HiddenInput;
use Pina\Controls\Form\NoInput;
use Pina\Data\Field;
use Pina\DB\ForeignKey;
use Pina\TableDataGateway;
use function Pina\__;

class IntegerType implements TypeInterface
{

    public function setContext($context)
    {
        return $this;
    }

    public function makeControl(Field $field, $value): FormControl
    {
        $input = $this->resolveInput($field);
        $input->setName($field->getName());
        $input->setTitle($field->getTitle());
        $input->setDescription($field->getDescription());
        $input->setRequired($field->isMandatory());

        if ($field->isStatic()) {
            $value = $this->draw($value);
        }
        $input->setValue($value);
        return $input;
    }

    protected function resolveInput(Field $field): FormControl
    {
        if ($field->isStatic() && $field->isHidden()) {
            return $this->makeNoInput();
        }

        if ($field->isStatic()) {
            return $this->makeStatic();
        }

        if ($field->isHidden()) {
            return $this->makeHidden();
        }

        return $this->makeInput();
    }

    public function format($value): string
    {
        return is_null($value) ? '-' : $value;
    }

    public function draw($value): string
    {
        return $this->format($value);
    }

    public function play($value): string
    {
        return $this->draw($value);
    }

    public function getSize(): int
    {
        return 11;
    }

    public function getDefault()
    {
        return 0;
    }

    public function isNullable(): bool
    {
        return false;
    }

    public function isSearchable(): bool
    {
        return false;
    }

    public function isFiltrable(): bool
    {
        return false;
    }

    public function getVariants()
    {
        return [];
    }

    public function normalize($value, $isMandatory)
    {
        if (strval(intval($value)) != strval($value)) {
            throw new ValidateException(__("Укажите целое число"));
        }

        $value = intval($value);
        $this->validateRange($value);

        return $value;
    }

    /**
     * Нижняя граница допустимых значений, null - без ограничения
     */
    protected function getMin(): ?int
    {
        return null;
    }

    /**
     * Верхняя граница допустимых значений, null - без ограничения
     */
    protected function getMax(): ?int
    {
        return null;
    }

    protected function validateRange(int $value): void
    {
        $min = $this->getMin();
        $max = $this->getMax();
        $isTooSmall = !is_null($min) && $value < $min;
        $isTooLarge = !is_null($max) && $value > $max;
        if (!$isTooSmall && !$isTooLarge) {
            return;
        }

        if (!is_null($min) && !is_null($max)) {
            throw new ValidateException(sprintf(__('Укажите значение от %s до %s'), $min, $max));
        }

        if ($isTooSmall) {
            throw new ValidateException(sprintf(__('Укажите значение не меньше %s'), $min));
        }

        throw new ValidateException(sprintf(__('Укажите значение не больше %s'), $max));
    }

    public function getData($id)
    {
        return null;
    }

    public function setData($id, $value)
    {

    }

    public function getSQLType(): string
    {
        return "int(" . $this->getSize() . ")";
    }

    public function getForeignKey(string $field): ?ForeignKey
    {
        return null;
    }

    public function deleteData($id): void
    {
    }

    public function getTriggers(string $table, Field $field): array
    {
        return [];
    }

    public function filter(TableDataGateway $query, $key, $value): void
    {
        $fields = is_array($key) ? $key : [$key];
        if (!$query->hasAllFields($fields)) {
            return;
        }
        $query->whereBy($fields, $value);
    }

    /**
     * @return FormInput
     */
    protected function makeInput()
    {
        return App::make(FormInput::class);
    }

    /**
     * @return FormStatic
     */
    protected function makeStatic()
    {
        return App::make(FormStatic::class);
    }

    /**
     * @return HiddenInput
     */
    protected function makeHidden()
    {
        return App::make(HiddenInput::class);
    }

    protected function makeNoInput()
    {
        return App::make(NoInput::class);
    }

}