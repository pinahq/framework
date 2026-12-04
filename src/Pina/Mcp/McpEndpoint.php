<?php

namespace Pina\Mcp;

use Pina\App;
use Pina\Http\BodilessResponse;
use Pina\Http\Endpoint;
use Pina\Log;
use Pina\Response;
use Throwable;

/**
 * Точка входа MCP (Streamable HTTP): POST с JSON-RPC сообщениями.
 * Авторизацию и лог запросов приложение добавляет, переопределяя store() в наследнике
 */
class McpEndpoint extends Endpoint
{
    protected const MIME_JSON = 'application/json';
    protected const HTTP_OK = 200;
    protected const HTTP_ACCEPTED = 202;
    protected const HTTP_UNAUTHORIZED = 401;

    private const UNAUTHORIZED_CODE = -32001;
    private const AUTHENTICATE_CHALLENGE = 'Bearer realm="mcp"';
    private const ALLOWED_METHODS = 'POST';

    /**
     * Класс и сообщение непредвиденного исключения последнего запроса (для лога запросов)
     */
    protected ?string $failure = null;

    public function store()
    {
        App::forceMimeType(self::MIME_JSON);

        return $this->makeResponse($this->handle($this->getBody()));
    }

    /**
     * Сервер не открывает SSE-поток для уведомлений
     */
    public function index()
    {
        return $this->makeMethodNotAllowedResponse();
    }

    /**
     * Сервер не хранит сессии, завершать нечего
     */
    public function destroy()
    {
        return $this->makeMethodNotAllowedResponse();
    }

    protected function getBody(): string
    {
        return (string) $this->getHttpRequest()->getContent();
    }

    /**
     * Непредвиденные исключения сервера превращаются в JSON-RPC ошибку Internal error (HTTP 200, как и прочие ошибки протокола)
     */
    protected function handle(string $body): ?array
    {
        try {
            /** @var McpServer $server */
            $server = App::load(McpServer::class);

            return $server->handle($body);
        } catch (Throwable $e) {
            $this->failure = sprintf('%s: %s', get_class($e), $e->getMessage());
            Log::error(McpServer::LOG_CHANNEL, sprintf('MCP request failed: %s', $e->getMessage()), [
                'exception' => get_class($e),
                'file' => $e->getFile() . ':' . $e->getLine(),
            ]);

            return JsonRpcException::internalError()->toResponse($this->extractRequestId($body));
        }
    }

    /**
     * На уведомления (null) отвечаем 202 без тела и Content-Type, иначе часть клиентов обрывает подключение
     * @return Response|BodilessResponse
     */
    protected function makeResponse(?array $result)
    {
        if (null === $result) {
            return BodilessResponse::accepted();
        }

        return Response::ok()->json($result);
    }

    protected function makeUnauthorizedError(string $message): array
    {
        return (new JsonRpcException($message, self::UNAUTHORIZED_CODE))->toResponse(null);
    }

    protected function makeUnauthorizedResponse(array $error): Response
    {
        return Response::unauthorized()
            ->header('WWW-Authenticate', self::AUTHENTICATE_CHALLENGE)
            ->json($error);
    }

    protected function makeMethodNotAllowedResponse(): BodilessResponse
    {
        return BodilessResponse::methodNotAllowed(self::ALLOWED_METHODS);
    }

    /**
     * @return int|string|null
     */
    private function extractRequestId(string $body)
    {
        $payload = json_decode($body, true);
        $id = is_array($payload) ? ($payload['id'] ?? null) : null;

        return is_int($id) || is_string($id) ? $id : null;
    }
}
