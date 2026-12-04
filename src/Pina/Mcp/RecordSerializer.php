<?php

namespace Pina\Mcp;

use Pina\App;
use Pina\Data\DataRecord;

/**
 * Преобразует запись коллекции в структуру для ответа агенту:
 * исходные значения полей + человекочитаемые подписи справочных значений + ссылка на карточку
 */
class RecordSerializer
{
    public const TITLES_KEY = '_titles';
    public const URL_KEY = '_url';

    private const PRIMARY_KEY = 'id';
    private const PREVIEW_LENGTH = 300;
    private const PREVIEW_SUFFIX = '...';
    private const MEDIA_URL_KEY = 'url';
    private const MEDIA_LIST_MARKERS = ['id', 'storage', 'path'];
    private const ABSOLUTE_URL_PATTERN = '#^[a-z][a-z0-9+.-]*://#i';

    /**
     * @param string $urlPattern шаблон ссылки на карточку, например tasks/:id; пустая строка - без ссылки
     * @param bool $preview сокращать длинные текстовые поля (для списков)
     * @throws \Exception
     */
    public function serialize(DataRecord $record, string $urlPattern = '', bool $preview = false): array
    {
        $data = $record->getData();

        $result = [];
        foreach ($data as $key => $value) {
            if ($this->isMediaList($value)) {
                $result[$key] = $this->absolutizeMediaUrls($value);
                continue;
            }
            $result[$key] = $preview ? $this->truncate($value) : $value;
        }

        $titles = $this->collectTitles($data, $record->getTextData(), $preview);
        if (!empty($titles)) {
            $result[self::TITLES_KEY] = $titles;
        }

        $id = $data[self::PRIMARY_KEY] ?? null;
        if ('' !== $urlPattern && null !== $id && '' !== $id) {
            $result[self::URL_KEY] = App::link($urlPattern, [self::PRIMARY_KEY => $id]);
        }

        return $result;
    }

    /**
     * Оставляет только те текстовые представления, которые отличаются от исходного значения
     * (подписи справочников, форматированные даты и длительности)
     */
    private function collectTitles(array $data, array $textData, bool $preview): array
    {
        $titles = [];
        foreach ($textData as $key => $text) {
            if (!is_string($text) || '' === $text) {
                continue;
            }

            $raw = $data[$key] ?? null;
            if (is_scalar($raw) && (string) $raw === $text) {
                continue;
            }

            // для вложений текстовое представление - лишь список их url, которые уже есть в данных
            if ($this->isMediaList($raw)) {
                continue;
            }

            $titles[$key] = $preview ? $this->truncate($text) : $text;
        }

        return $titles;
    }

    /**
     * Признак поля-галереи: непустой список записей таблицы media
     * @param mixed $value
     */
    private function isMediaList($value): bool
    {
        if (!is_array($value) || empty($value)) {
            return false;
        }

        $first = reset($value);
        if (!is_array($first)) {
            return false;
        }

        return count(array_intersect_key(array_flip(self::MEDIA_LIST_MARKERS), $first)) === count(self::MEDIA_LIST_MARKERS);
    }

    /**
     * Делает ссылки на файлы абсолютными, чтобы их можно было открыть вне сайта
     */
    private function absolutizeMediaUrls(array $medias): array
    {
        foreach ($medias as $k => $media) {
            $url = $media[self::MEDIA_URL_KEY] ?? '';
            if (is_string($url) && '' !== $url && !preg_match(self::ABSOLUTE_URL_PATTERN, $url)) {
                $medias[$k][self::MEDIA_URL_KEY] = App::link(ltrim($url, '/'));
            }
        }

        return $medias;
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private function truncate($value)
    {
        if (!is_string($value) || mb_strlen($value) <= self::PREVIEW_LENGTH) {
            return $value;
        }

        return mb_substr($value, 0, self::PREVIEW_LENGTH) . self::PREVIEW_SUFFIX;
    }
}
