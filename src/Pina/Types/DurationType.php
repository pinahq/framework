<?php

namespace Pina\Types;

use Pina\Controls\Form\FormControl;
use Pina\Data\Field;

/**
 * Длительность в секундах, вводится и отображается в виде "1w2d3h4m5s".
 * Неделя и день считаются рабочими: WORKING_DAYS_PER_WEEK дней по WORKING_HOURS_PER_DAY часов
 */
class DurationType extends IntegerType
{
    protected const WORKING_HOURS_PER_DAY = 8;
    protected const WORKING_DAYS_PER_WEEK = 5;

    public function makeControl(Field $field, $value): FormControl
    {
        if (!$field->isStatic()) {
            $value = $this->format($value ?? '');
        }

        return parent::makeControl($field, $value);
    }

    public function normalize($value, $isMandatory)
    {
        $r = 0;
        foreach ($this->getTimes() as $p => $time) {
            if (preg_match('/(\d+)' . $p . '/si', $value ?? '', $matches)) {
                $r += $matches[1] * $time;
            }
        }

        return parent::normalize($r, $isMandatory);
    }

    public function format($value): string
    {
        $value = intval($value);
        $formatted = '';
        foreach ($this->getTimes() as $p => $time) {
            $whole = floor($value / $time);
            if ($whole > 0) {
                $formatted .= $whole . $p;
            }
            $value = $value - $whole * $time;
        }

        return $formatted;
    }

    protected function getTimes(): array
    {
        $day = 3600 * static::WORKING_HOURS_PER_DAY;
        return [
            'w' => $day * static::WORKING_DAYS_PER_WEEK,
            'd' => $day,
            'h' => 3600,
            'm' => 60,
            's' => 1,
        ];
    }

    public function getVariants()
    {
        return [
            ['id' => '1h', 'title' => '1h'],
            ['id' => '3h', 'title' => '3h'],
            ['id' => '5h', 'title' => '5h'],
            ['id' => '1d', 'title' => '1d'],
            ['id' => '1d5h', 'title' => '1d5h'],
            ['id' => '3d', 'title' => '3d'],
        ];
    }

}
