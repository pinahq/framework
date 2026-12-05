<?php

namespace Pina;

class Language
{

    private static $code = null;
    private static $translator = null;
    private static $data = [];
    /**
     * Available languages array
     * @var string[]
     */
    private static $availableLanguages = [];
    private static $fallbackLanguages = [];

    /**
     * @param string[] $availableLanguages
     */
    public static function setAvailableLanguages(array $availableLanguages): void
    {
        static::$availableLanguages = $availableLanguages;
    }

    /**
     * Reads config/language.php: 'default' => code, optional 'available' => [codes]
     */
    public static function init()
    {
        $config = Config::load('language');
        static::$code = $config['default'] ?? false;
        if (isset($config['available'])) {
            static::setAvailableLanguages($config['available']);
        }
    }

    public static function getDefault(): string
    {
        $config = Config::load('language');
        return $config['default'] ?? '';
    }

    public static function isAvailable(?string $code): bool
    {
        return $code !== null && in_array($code, static::$availableLanguages, true);
    }

    /**
     * Picks the first non-empty localized value: given (or current) language,
     * its fallback language, the default language, then the rest in given order
     * @param array $values localized values keyed by language code
     */
    public static function pick(array $values, ?string $lang = null): string
    {
        foreach (static::resolveOrder(array_keys($values), $lang) as $code) {
            $value = (string)$values[$code];
            if ($value !== '') {
                return $value;
            }
        }
        return '';
    }

    /**
     * SQL counterpart of pick(): COALESCE(NULLIF(primary, ''), ..., last).
     * Fields must be already escaped by the caller
     * @param string[] $fields field expressions keyed by language code
     */
    public static function sqlExpression(array $fields, ?string $lang = null): string
    {
        $ordered = [];
        foreach (static::resolveOrder(array_keys($fields), $lang) as $code) {
            $ordered[] = $fields[$code];
        }

        $last = array_pop($ordered);
        if (empty($ordered)) {
            return (string)$last;
        }

        $parts = [];
        foreach ($ordered as $field) {
            $parts[] = "NULLIF(" . $field . ", '')";
        }
        $parts[] = $last;
        return 'COALESCE(' . implode(', ', $parts) . ')';
    }

    /**
     * @param string[] $codes
     * @return string[]
     */
    private static function resolveOrder(array $codes, ?string $lang): array
    {
        if ($lang === null) {
            if (!isset(static::$code)) {
                static::init();
            }
            $lang = (string)static::$code;
        }

        $preferred = [$lang, static::getFallbackLanguage($lang), static::getDefault()];
        return array_values(array_unique(array_merge(array_intersect($preferred, $codes), $codes)));
    }

    /**
     * Returns enabled languages
     * @return string[]
     */
    public static function getAvailableLanguages(): array
    {
        return static::$availableLanguages;
    }

    /**
     * Returns other languages, different from given one
     * @param string $lang
     * @return array
     */
    public static function getOppositeLanguages(string $lang): array
    {
        return array_diff(static::getAvailableLanguages(), [$lang]);
    }

    public static function code($code = '')
    {
        if ($code === '') {
            return static::$code;
        }

        if (!empty($code) && !in_array($code, static::$availableLanguages)) {
            return static::$code;
        }

        $oldCode = static::$code;
        static::$code = $code;

        return $oldCode;
    }

    public static function getCode()
    {
        if (!isset(static::$code)) {
            static::init();
        }
        return static::$code;
    }

    public static function translate($string)
    {
        if (!isset(static::$code)) {
            static::init();
        }

        if (empty(static::$code)) {
            return '';
        }

        $string = trim($string);
        if (empty($string)) {
            return '';
        }

        if (isset(static::$translator)) {
            return static::$translator->translate(static::$code, $string);
        }

        if (!isset(static::$data[static::$code])) {
            static::$data[static::$code] = [];
        }

        if (!isset(static::$data[static::$code][$string])) {
            $file = App::path() . '/../lang/' . static::$code . '.php';
            static::$data[static::$code] = file_exists($file) ? include($file) : [];
        }

        return static::$data[static::$code][$string] ?? $string;
    }

    public static function setTranslator(TranslatorInterface $translator)
    {
        static::$translator = $translator;
    }

    /**
     * Пары ключ-значение, какие языки являются альтернативой
     * @param array $fallbackLanguages
     */
    public static function setFallbackLanguages(array $fallbackLanguages): void
    {
        self::$fallbackLanguages = $fallbackLanguages;
    }

    public static function getFallbackLanguage(string $language): string
    {
        return static::$fallbackLanguages[$language] ?? $language;
    }
}