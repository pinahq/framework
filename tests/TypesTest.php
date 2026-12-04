<?php

use PHPUnit\Framework\TestCase;
use Pina\App;
use Pina\IpRange;
use Pina\TableDataGateway;
use Pina\Types\DurationType;
use Pina\Types\HtmlType;
use Pina\Types\IntegerType;
use Pina\Types\IpAddressType;
use Pina\Types\JsonType;
use Pina\Types\QueryDirectoryType;
use Pina\Types\SecretTokenType;
use Pina\Types\StringType;
use Pina\Types\UnsignedIntegerType;
use Pina\Types\ValidateException;

class TypesTest extends TestCase
{

    public function testIntegerWithoutRange()
    {
        $type = new IntegerType();
        $this->assertSame(-1000000, $type->normalize('-1000000', true));
    }

    public function testIntegerRange()
    {
        App::init(__DIR__ . '/config');
        $type = new TestRangedIntegerType();
        $this->assertSame(10, $type->normalize('10', true));
        $this->assertSame(20, $type->normalize(20, true));

        foreach (['9', '21'] as $invalid) {
            try {
                $type->normalize($invalid, true);
                $this->fail('ValidateException expected for ' . $invalid);
            } catch (ValidateException $e) {
                $this->assertEquals('Укажите значение от 10 до 20', $e->getMessage());
            }
        }
    }

    public function testIntegerRangeMandatoryEmpty()
    {
        App::init(__DIR__ . '/config');
        $this->expectException(ValidateException::class);
        (new TestRangedIntegerType())->normalize('', true);
    }

    public function testNullableQueryDirectoryAcceptsEmpty()
    {
        $type = new TestNullableDirectoryType();
        $this->assertNull($type->normalize('', false));
        $this->assertNull($type->normalize(null, false));
    }

    public function testStringNormalizesMissingValueToEmpty()
    {
        set_error_handler(function (int $errno, string $message) {
            throw new ErrorException($message, 0, $errno);
        }, E_DEPRECATED);
        try {
            $this->assertSame('', (new StringType())->normalize(null, false));
        } finally {
            restore_error_handler();
        }
    }

    public function testSecretToken()
    {
        $this->assertEquals('***', (new SecretTokenType())->draw('secret'));
    }

    public function testHtml()
    {
        $this->assertEquals('<p>a</p>', (new HtmlType())->draw('<p>a</p>'));
        $this->assertEquals('', (new HtmlType())->draw(null));
    }

    public function testJson()
    {
        $type = new JsonType();
        $this->assertEquals("<pre>{\n    &quot;a&quot;: 1\n}</pre>", $type->draw('{"a":1}'));
        $this->assertEquals('<pre>not json</pre>', $type->draw('not json'));
        $this->assertEquals(203, mb_strlen($type->format(str_repeat('x', 300))));
    }

    public function testDuration()
    {
        $type = new DurationType();
        $seconds = 5 * 8 * 3600 + 2 * 8 * 3600 + 3 * 3600 + 4 * 60;
        $this->assertSame($seconds, $type->normalize('1w2d3h4m', false));
        $this->assertEquals('1w2d3h4m', $type->format($seconds));
        $this->assertEquals('1d', $type->format(8 * 3600));
    }

    public function testIpAddress()
    {
        App::init(__DIR__ . '/config');
        $type = new IpAddressType();
        $this->assertEquals('192.0.2.1', $type->normalize('::ffff:192.0.2.1', true));
        $this->assertEquals('2001:db8::1', $type->normalize('2001:DB8:0:0:0:0:0:1', true));
        $this->assertEquals('', $type->normalize('', false));

        $this->expectException(ValidateException::class);
        $type->normalize('300.0.0.1', true);
    }

    public function testIpRange()
    {
        $this->assertEquals(['10.0.0.0', '10.0.0.255'], IpRange::parseCidr('10.0.0.17/24'));
        $this->assertEquals(['2001:db8::', '2001:db8::ffff'], IpRange::parseCidr('2001:db8::/112'));
        $this->assertNull(IpRange::parseCidr('10.0.0.0/33'));
        $this->assertTrue(IpRange::isSameFamily('10.0.0.1', '::ffff:10.0.0.2'));
        $this->assertFalse(IpRange::isSameFamily('10.0.0.1', '::1'));
        $this->assertLessThan(0, IpRange::compare('10.0.0.2', '10.0.0.10'));
    }

}

class TestRangedIntegerType extends UnsignedIntegerType
{
    protected function getMin(): ?int
    {
        return 10;
    }

    protected function getMax(): ?int
    {
        return 20;
    }
}

class TestNullableDirectoryType extends QueryDirectoryType
{
    public function isNullable(): bool
    {
        return true;
    }

    protected function makeQuery(): TableDataGateway
    {
        throw new \LogicException('Empty value must not reach the query');
    }
}
