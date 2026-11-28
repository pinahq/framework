<?php

namespace Pina\Types;

/**
 * JSON-документ: в карточке выводится отформатированным, в текстовом виде - коротким превью
 */
class JsonType extends TextType
{
    private const PREVIEW_LENGTH = 200;
    private const PREVIEW_SUFFIX = '...';
    private const MAX_SIZE = 16777215;
    private const PRETTY_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;

    public function getSize(): int
    {
        return self::MAX_SIZE;
    }

    public function format($value): string
    {
        $value = (string)($value ?? '');
        if (mb_strlen($value) <= self::PREVIEW_LENGTH) {
            return $value;
        }

        return mb_substr($value, 0, self::PREVIEW_LENGTH) . self::PREVIEW_SUFFIX;
    }

    public function draw($value): string
    {
        $value = (string)($value ?? '');
        if ('' === $value) {
            return '';
        }

        return '<pre>' . htmlspecialchars($this->prettify($value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
    }

    public function play($value): string
    {
        return $this->draw($value);
    }

    private function prettify(string $value): string
    {
        $decoded = json_decode($value);
        if (JSON_ERROR_NONE !== json_last_error()) {
            return $value;
        }

        $encoded = json_encode($decoded, self::PRETTY_FLAGS);

        return false === $encoded ? $value : $encoded;
    }
}
