<?php

use PHPUnit\Framework\TestCase;
use Pina\App;
use Pina\BadRequestException;
use Pina\Data\DataCollection;
use Pina\Data\DataRecord;
use Pina\Data\Schema;
use Pina\Mcp\CollectionResourceDto;
use Pina\Mcp\Tools\CreateRecordTool;
use Pina\Types\EnabledType;
use Pina\Types\StringType;
use Pina\Mcp\InputSchemaBuilder;
use Pina\Mcp\JsonRpcException;
use Pina\Mcp\McpServer;
use Pina\Mcp\ToolArgumentException;
use Pina\Mcp\ToolRegistry;
use Pina\Mcp\ToolResultDto;
use Pina\Mcp\Tools\AbstractTool;

class McpServerTest extends TestCase
{
    protected function setUp(): void
    {
        App::init(__DIR__ . '/config');
        App::onLoad(ToolRegistry::class, function (ToolRegistry $registry) {
            $registry->add(new McpEchoTool());
            $registry->add(new McpHiddenTool());
        });
    }

    public function testInitializeUsesServerInfoOfOverride()
    {
        App::singletons()->set(McpServer::class, McpTestServer::class);

        $response = $this->request('initialize', ['protocolVersion' => '2025-03-26']);

        $this->assertEquals('2025-03-26', $response['result']['protocolVersion']);
        $this->assertEquals(['name' => 'test-mcp', 'version' => '2.0.0'], $response['result']['serverInfo']);
        $this->assertEquals('Start with echo', $response['result']['instructions']);
    }

    public function testInitializeFallsBackToLatestProtocol()
    {
        $response = $this->request('initialize', ['protocolVersion' => '1999-01-01']);

        $this->assertEquals(McpServer::SUPPORTED_PROTOCOL_VERSIONS[0], $response['result']['protocolVersion']);
    }

    public function testToolsListSkipsUnavailableTools()
    {
        $response = $this->request('tools/list');

        $tools = $response['result']['tools'];
        $this->assertCount(1, $tools);
        $this->assertEquals('echo', $tools[0]['name']);
        $this->assertTrue($tools[0]['annotations']['readOnlyHint']);
        $this->assertEquals(['text'], $tools[0]['inputSchema']['required']);
    }

    public function testToolsCallPassesOnlyDeclaredArguments()
    {
        $response = $this->request('tools/call', ['name' => 'echo', 'arguments' => ['text' => 'hi', 'extra' => 1]]);

        $this->assertFalse($response['result']['isError']);
        $this->assertEquals(['text' => 'hi'], json_decode($response['result']['content'][0]['text'], true));
    }

    public function testToolErrorsAreReturnedAsToolResult()
    {
        $missing = $this->request('tools/call', ['name' => 'echo', 'arguments' => []]);
        $this->assertTrue($missing['result']['isError']);

        $invalid = $this->request('tools/call', ['name' => 'echo', 'arguments' => ['text' => 'fail']]);
        $this->assertTrue($invalid['result']['isError']);
        $this->assertStringContainsString('Bad text (text)', $invalid['result']['content'][0]['text']);
    }

    public function testUnavailableToolIsInvalidParams()
    {
        $response = $this->request('tools/call', ['name' => 'hidden']);

        $this->assertEquals(JsonRpcException::INVALID_PARAMS, $response['error']['code']);
    }

    public function testProtocolErrors()
    {
        $server = App::load(McpServer::class);

        $this->assertEquals(JsonRpcException::PARSE_ERROR, $server->handle('{')['error']['code']);
        $this->assertEquals(JsonRpcException::METHOD_NOT_FOUND, $this->request('unknown')['error']['code']);
        $this->assertNull($server->handle(json_encode(['jsonrpc' => '2.0', 'method' => 'notifications/initialized'])));
    }

    public function testBatch()
    {
        $server = App::load(McpServer::class);
        $response = $server->handle(json_encode([
            ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'],
            ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'],
        ]));

        $this->assertCount(1, $response);
        $this->assertEquals(1, $response[0]['id']);
    }

    public function testNestedSchema()
    {
        $error = (new InputSchemaBuilder())->string('description', 'Error', true);
        $flow = (new InputSchemaBuilder())
            ->string('title', 'Title')
            ->objectList('errors', $error, 'Errors');
        $input = (new InputSchemaBuilder())
            ->object('flows', (new InputSchemaBuilder())
                ->object('main_flow', $flow, 'Main')
                ->objectList('flows', $flow, 'Alternative'), 'Flows');

        $schema = $input->build();
        $this->assertEquals('object', $schema['properties']['flows']['type']);
        $this->assertEquals('Flows', $schema['properties']['flows']['description']);
        $this->assertEquals('array', $schema['properties']['flows']['properties']['flows']['type']);
        $this->assertEquals(['description'], $schema['properties']['flows']['properties']['main_flow']['properties']['errors']['items']['required']);

        $extracted = $input->extract(['flows' => [
            'main_flow' => ['title' => 'Main', 'extra' => 1, 'errors' => [['description' => 'E', 'extra' => 2]]],
            'flows' => [],
        ]]);
        $this->assertEquals(['flows' => [
            'main_flow' => ['title' => 'Main', 'errors' => [['description' => 'E']]],
            'flows' => [],
        ]], $extracted);
    }

    public function testNestedSchemaErrorsContainPath()
    {
        $input = (new InputSchemaBuilder())
            ->objectList('flows', (new InputSchemaBuilder())->string('description', 'Description', true), 'Flows');

        $this->assertArgumentError('flows[1].description', $input, ['flows' => [['description' => 'A'], ['title' => 'B']]]);
        $this->assertArgumentError('flows', $input, ['flows' => 'text']);
        $this->assertArgumentError('flows[0]', $input, ['flows' => ['text']]);
    }

    private function assertArgumentError(string $path, InputSchemaBuilder $input, array $arguments): void
    {
        try {
            $input->extract($arguments);
            $this->fail('ToolArgumentException expected');
        } catch (ToolArgumentException $e) {
            $this->assertStringContainsString($path, $e->getMessage());
        }
    }

    public function testCreateRecordFillsSchemaDefaults()
    {
        $resource = new CollectionResourceDto(McpCreationCollection::class, '', '');
        $tool = new CreateRecordTool('create', 'Create', 'Creates', $resource, (new InputSchemaBuilder())->string('title', 'Title', true));

        $result = $tool->call(['title' => 'Hello']);

        $this->assertFalse($result->toArray()['isError']);
        $this->assertSame(['title' => 'Hello', 'enabled' => 'Y'], McpCreationCollection::$added);
    }

    private function request(string $method, array $params = []): array
    {
        /** @var McpServer $server */
        $server = App::load(McpServer::class);

        return $server->handle(json_encode(['jsonrpc' => '2.0', 'id' => 7, 'method' => $method, 'params' => $params]));
    }
}

class McpTestServer extends McpServer
{
    protected function getServerInfo(): array
    {
        return ['name' => 'test-mcp', 'version' => '2.0.0'];
    }

    protected function getInstructions(): string
    {
        return 'Start with echo';
    }
}

class McpEchoTool extends AbstractTool
{
    public function __construct()
    {
        parent::__construct('echo', 'Echo', 'Returns arguments', '', (new InputSchemaBuilder())->string('text', 'Text', true));
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    protected function execute(array $arguments): ToolResultDto
    {
        if ('fail' === $arguments['text']) {
            $e = new BadRequestException();
            $e->addError('Bad text', 'text');
            throw $e;
        }

        return ToolResultDto::success($arguments);
    }
}

class McpCreationCollection extends DataCollection
{
    public static array $added = [];

    protected function makeQuery()
    {
        return null;
    }

    public function getSchema($context = []): Schema
    {
        $schema = new Schema();
        $schema->add('title', 'Title', StringType::class);
        $schema->add('enabled', 'Enabled', EnabledType::class);

        return $schema;
    }

    public function add(array $data, array $context = []): string
    {
        static::$added = $data;

        return '1';
    }

    public function getRecord(string $id, array $context = []): DataRecord
    {
        return new DataRecord(static::$added, $this->getSchema());
    }
}

class McpHiddenTool extends McpEchoTool
{
    public function getName(): string
    {
        return 'hidden';
    }

    public function isAvailable(): bool
    {
        return false;
    }
}
