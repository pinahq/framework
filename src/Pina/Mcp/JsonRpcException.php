<?php

namespace Pina\Mcp;

use RuntimeException;

use function Pina\__;

/**
 * Ошибка уровня протокола JSON-RPC 2.0
 */
class JsonRpcException extends RuntimeException
{
    public const PARSE_ERROR = -32700;
    public const INVALID_REQUEST = -32600;
    public const METHOD_NOT_FOUND = -32601;
    public const INVALID_PARAMS = -32602;
    public const INTERNAL_ERROR = -32603;

    public static function parseError(): self
    {
        return new self(__('Некорректный JSON в теле запроса'), self::PARSE_ERROR);
    }

    public static function invalidRequest(string $message): self
    {
        return new self($message, self::INVALID_REQUEST);
    }

    public static function methodNotFound(string $method): self
    {
        return new self(sprintf(__('Метод %s не поддерживается'), $method), self::METHOD_NOT_FOUND);
    }

    public static function invalidParams(string $message): self
    {
        return new self($message, self::INVALID_PARAMS);
    }

    public static function internalError(): self
    {
        return new self(__('Внутренняя ошибка сервера'), self::INTERNAL_ERROR);
    }

    /**
     * Сообщение JSON-RPC с ошибкой в ответ на запрос с идентификатором $id
     * @param int|string|null $id
     */
    public function toResponse($id): array
    {
        return [
            'jsonrpc' => JsonRpcRequestDto::JSONRPC_VERSION,
            'id' => $id,
            'error' => [
                'code' => $this->getCode(),
                'message' => $this->getMessage(),
            ],
        ];
    }
}
