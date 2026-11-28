<?php

namespace Pina\Http;

use Pina\ResponseInterface;

/**
 * HTTP-ответ без тела и без заголовка Content-Type.
 * Pina\Response для пустого ответа все равно выставляет Content-Type (text/html или JSON по negotiateMimeType),
 * а часть клиентов (например, MCP Java SDK) на 2xx принимает только пустой Content-Type
 */
class BodilessResponse implements ResponseInterface
{
    /** @var int */
    private $statusCode;

    /** @var array */
    private $headers;

    public function __construct(int $statusCode, array $headers = [])
    {
        $this->statusCode = $statusCode;
        $this->headers = $headers;
    }

    public static function accepted(): self
    {
        return new self(202);
    }

    public static function noContent(): self
    {
        return new self(204);
    }

    public static function methodNotAllowed(string $allowedMethods): self
    {
        return new self(405, ['Allow' => $allowedMethods]);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function send()
    {
        http_response_code($this->statusCode);

        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        // без этого PHP сам добавит Content-Type: text/html
        header_remove('Content-Type');
        ini_set('default_mimetype', '');
    }
}
