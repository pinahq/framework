<?php

namespace Pina\Mcp;

use RuntimeException;

use function Pina\__;

/**
 * Результат вызова инструмента в формате MCP (CallToolResult): набор блоков содержимого
 * (текст, изображение, встроенный ресурс) и признак ошибки
 */
class ToolResultDto
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;
    private const CONTENT_TYPE_TEXT = 'text';
    private const CONTENT_TYPE_IMAGE = 'image';
    private const CONTENT_TYPE_RESOURCE = 'resource';
    private const ERROR_SEPARATOR = '; ';

    /** @var array[] */
    private array $content;
    private bool $isError;

    private function __construct(string $text, bool $isError)
    {
        $this->content = [['type' => self::CONTENT_TYPE_TEXT, 'text' => $text]];
        $this->isError = $isError;
    }

    public static function success(array $data): self
    {
        $encoded = json_encode($data, self::JSON_FLAGS);
        if (false === $encoded) {
            throw new RuntimeException(sprintf('Unable to encode tool result: %s.', json_last_error_msg()));
        }

        return new self($encoded, false);
    }

    public static function error(string $message): self
    {
        return new self($message, true);
    }

    /**
     * @param array $errors список ошибок в формате [[сообщение, поле], ...]
     */
    public static function validationErrors(array $errors): self
    {
        $messages = [];
        foreach ($errors as $error) {
            $message = (string) ($error[0] ?? '');
            $field = (string) ($error[1] ?? '');
            $messages[] = '' === $field ? $message : sprintf('%s (%s)', $message, $field);
        }

        return new self(__('Ошибка валидации') . ': ' . implode(self::ERROR_SEPARATOR, $messages), true);
    }

    /**
     * Добавляет изображение, которое агент увидит как картинку
     */
    public function withImage(string $binary, string $mimeType): self
    {
        return $this->withBlock([
            'type' => self::CONTENT_TYPE_IMAGE,
            'data' => base64_encode($binary),
            'mimeType' => $mimeType,
        ]);
    }

    /**
     * Добавляет встроенный текстовый ресурс (содержимое текстового файла)
     */
    public function withTextResource(string $uri, string $mimeType, string $text): self
    {
        return $this->withBlock([
            'type' => self::CONTENT_TYPE_RESOURCE,
            'resource' => ['uri' => $uri, 'mimeType' => $mimeType, 'text' => $text],
        ]);
    }

    /**
     * Добавляет встроенный двоичный ресурс (содержимое файла в base64)
     */
    public function withBlobResource(string $uri, string $mimeType, string $binary): self
    {
        return $this->withBlock([
            'type' => self::CONTENT_TYPE_RESOURCE,
            'resource' => ['uri' => $uri, 'mimeType' => $mimeType, 'blob' => base64_encode($binary)],
        ]);
    }

    public function isError(): bool
    {
        return $this->isError;
    }

    public function toArray(): array
    {
        return [
            'content' => $this->content,
            'isError' => $this->isError,
        ];
    }

    private function withBlock(array $block): self
    {
        $result = clone $this;
        $result->content[] = $block;

        return $result;
    }
}
