<?php

namespace Pina\Types;

use Pina\IpRange;

use function Pina\__;

/**
 * IP-адрес любой версии протокола: значение проверяется и приводится
 * к каноническому виду при любой записи в базу
 */
class IpAddressType extends StringType
{

    public function getSize(): int
    {
        return IpRange::MAX_TEXT_LENGTH;
    }

    public function normalize($value, $isMandatory)
    {
        $value = parent::normalize((string)($value ?? ''), $isMandatory);

        if ('' === $value) {
            return $value;
        }

        $canonical = IpRange::canonicalize($value);
        if (null === $canonical) {
            throw new ValidateException(__('Укажите корректный IP-адрес.'));
        }

        return $canonical;
    }
}
