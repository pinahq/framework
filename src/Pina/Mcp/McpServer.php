<?php

namespace Pina\Mcp;

use Pina\App;
use Pina\BadRequestException;
use Pina\ForbiddenException;
use Pina\Log;
use Pina\NotFoundException;
use Pina\Types\ValidateException;
use stdClass;
use Throwable;

use function Pina\__;

/**
 * Обработчик протокола Model Context Protocol (JSON-RPC 2.0, транспорт Streamable HTTP без SSE).
 * Приложение задает сведения о сервере наследником, подключенным через App::singletons()->set()
 */
class McpServer
{
    public const SUPPORTED_PROTOCOL_VERSIONS = ['2025-06-18', '2025-03-26', '2024-11-05'];
    public const LOG_CHANNEL = 'mcp';

    private const METHOD_INITIALIZE = 'initialize';
    private const METHOD_PING = 'ping';
    private const METHOD_TOOLS_LIST = 'tools/list';
    private const METHOD_TOOLS_CALL = 'tools/call';

    /**
     * Обрабатывает тело HTTP-запроса и возвращает тело ответа; null - ответ не требуется (только уведомления)
     */
    public function handle(string $body): ?array
    {
        $payload = json_decode($body, true);
        if (!is_array($payload)) {
            return JsonRpcException::parseError()->toResponse(null);
        }

        if (!$this->isBatch($payload)) {
            return $this->handleMessage($payload);
        }

        $responses = [];
        foreach ($payload as $message) {
            $response = is_array($message)
                ? $this->handleMessage($message)
                : JsonRpcException::invalidRequest(__('Элемент пакета должен быть объектом'))->toResponse(null);
            if (null !== $response) {
                $responses[] = $response;
            }
        }

        return empty($responses) ? null : $responses;
    }

    private function handleMessage(array $message): ?array
    {
        // ответы клиента на запросы сервера не ожидаются: сервер не отправляет запросов клиенту
        if (!isset($message['method']) && (isset($message['result']) || isset($message['error']))) {
            return null;
        }

        try {
            $request = JsonRpcRequestDto::fromArray($message);
        } catch (JsonRpcException $e) {
            $id = $message['id'] ?? null;

            return $e->toResponse(is_int($id) || is_string($id) ? $id : null);
        }

        try {
            $result = $this->dispatch($request);
        } catch (JsonRpcException $e) {
            return $request->isNotification() ? null : $e->toResponse($request->getId());
        }

        if ($request->isNotification()) {
            return null;
        }

        return [
            'jsonrpc' => JsonRpcRequestDto::JSONRPC_VERSION,
            'id' => $request->getId(),
            'result' => $result,
        ];
    }

    /**
     * @return array|stdClass
     * @throws JsonRpcException
     */
    private function dispatch(JsonRpcRequestDto $request)
    {
        $method = $request->getMethod();
        if ($request->isNotification()) {
            // notifications/initialized, notifications/cancelled и т.п. не требуют действий от stateless-сервера
            return new stdClass();
        }

        switch ($method) {
            case self::METHOD_INITIALIZE:
                return $this->initialize($request->getParams());
            case self::METHOD_PING:
                return new stdClass();
            case self::METHOD_TOOLS_LIST:
                return $this->listTools();
            case self::METHOD_TOOLS_CALL:
                return $this->callTool($request->getParams());
        }

        throw JsonRpcException::methodNotFound($method);
    }

    private function initialize(array $params): array
    {
        $requested = (string) ($params['protocolVersion'] ?? '');
        $version = in_array($requested, self::SUPPORTED_PROTOCOL_VERSIONS, true)
            ? $requested
            : self::SUPPORTED_PROTOCOL_VERSIONS[0];

        return [
            'protocolVersion' => $version,
            'capabilities' => [
                'tools' => ['listChanged' => false],
            ],
            'serverInfo' => $this->getServerInfo(),
            'instructions' => $this->getInstructions(),
        ];
    }

    /**
     * Сведения о сервере для клиента: name, title, version
     */
    protected function getServerInfo(): array
    {
        return [
            'name' => 'pina-mcp',
            'version' => '1.0.0',
        ];
    }

    /**
     * Подсказка агенту, как начинать работу с инструментами
     */
    protected function getInstructions(): string
    {
        return '';
    }

    private function listTools(): array
    {
        $tools = [];
        foreach ($this->registry()->all() as $tool) {
            if (!$tool->isAvailable()) {
                continue;
            }

            $tools[] = [
                'name' => $tool->getName(),
                'title' => $tool->getTitle(),
                'description' => $tool->getDescription(),
                'inputSchema' => $tool->getInputSchema(),
                'annotations' => [
                    'title' => $tool->getTitle(),
                    'readOnlyHint' => $tool->isReadOnly(),
                    'destructiveHint' => false,
                    'openWorldHint' => false,
                ],
            ];
        }

        return ['tools' => $tools];
    }

    /**
     * @throws JsonRpcException
     */
    private function callTool(array $params): array
    {
        $name = $params['name'] ?? null;
        if (!is_string($name) || '' === $name) {
            throw JsonRpcException::invalidParams(__('Не указано имя инструмента'));
        }

        $arguments = $params['arguments'] ?? [];
        if (!is_array($arguments)) {
            throw JsonRpcException::invalidParams(__('Аргументы инструмента должны быть объектом'));
        }

        $tool = $this->registry()->find($name);
        if (null === $tool || !$tool->isAvailable()) {
            throw JsonRpcException::invalidParams(sprintf(__('Инструмент %s не найден или недоступен'), $name));
        }

        return $this->executeTool($tool, $arguments)->toArray();
    }

    /**
     * Ошибки бизнес-логики возвращаются как результат инструмента с isError=true, чтобы агент мог их исправить
     */
    private function executeTool(ToolInterface $tool, array $arguments): ToolResultDto
    {
        try {
            return $tool->call($arguments);
        } catch (BadRequestException $e) {
            return ToolResultDto::validationErrors($e->getErrors());
        } catch (ValidateException | ToolArgumentException $e) {
            return ToolResultDto::error($e->getMessage());
        } catch (NotFoundException $e) {
            return ToolResultDto::error(__('Запись не найдена или недоступна'));
        } catch (ForbiddenException $e) {
            return ToolResultDto::error(__('Недостаточно прав для выполнения операции'));
        } catch (Throwable $e) {
            Log::error(self::LOG_CHANNEL, sprintf('Tool %s failed: %s', $tool->getName(), $e->getMessage()), [
                'exception' => get_class($e),
                'file' => $e->getFile() . ':' . $e->getLine(),
            ]);

            return ToolResultDto::error(__('Внутренняя ошибка при выполнении инструмента'));
        }
    }

    private function isBatch(array $payload): bool
    {
        return !empty($payload) && array_keys($payload) === range(0, count($payload) - 1);
    }

    private function registry(): ToolRegistry
    {
        return App::load(ToolRegistry::class);
    }
}
