<?php

namespace Pina\Mcp;

use function Pina\__;

class JsonRpcRequestDto
{
    public const JSONRPC_VERSION = '2.0';

    /** @var int|string|null */
    private $id;
    private bool $hasId;
    private string $method;
    private array $params;

    /**
     * @param int|string|null $id
     */
    private function __construct($id, bool $hasId, string $method, array $params)
    {
        $this->id = $id;
        $this->hasId = $hasId;
        $this->method = $method;
        $this->params = $params;
    }

    /**
     * @throws JsonRpcException
     */
    public static function fromArray(array $payload): self
    {
        if (self::JSONRPC_VERSION !== ($payload['jsonrpc'] ?? null)) {
            throw JsonRpcException::invalidRequest(__('Ожидается JSON-RPC версии 2.0'));
        }

        $method = $payload['method'] ?? null;
        if (!is_string($method) || '' === $method) {
            throw JsonRpcException::invalidRequest(__('Не указан метод'));
        }

        $params = $payload['params'] ?? [];
        if (!is_array($params)) {
            throw JsonRpcException::invalidRequest(__('Параметры запроса должны быть объектом'));
        }

        $hasId = array_key_exists('id', $payload);
        $id = $hasId ? $payload['id'] : null;
        if ($hasId && !is_int($id) && !is_string($id)) {
            throw JsonRpcException::invalidRequest(__('Идентификатор запроса должен быть строкой или числом'));
        }

        return new self($id, $hasId, $method, $params);
    }

    /**
     * @return int|string|null
     */
    public function getId()
    {
        return $this->id;
    }

    public function isNotification(): bool
    {
        return !$this->hasId;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getParams(): array
    {
        return $this->params;
    }
}
