<?php

use PHPUnit\Framework\TestCase;
use Pina\Config;
use Pina\Language;

class LanguageTest extends TestCase
{

    protected function setUp(): void
    {
        Config::init(__DIR__ . '/config');
        Language::init();
        Language::setAvailableLanguages(['ru', 'en', 'de']);
        Language::setFallbackLanguages([]);
    }

    public function testDefaultAndAvailability()
    {
        $this->assertEquals('ru', Language::getDefault());
        $this->assertEquals('ru', Language::getCode());
        $this->assertTrue(Language::isAvailable('en'));
        $this->assertFalse(Language::isAvailable('fr'));
        $this->assertFalse(Language::isAvailable(null));
    }

    public function testPick()
    {
        $this->assertEquals('Привет', Language::pick(['ru' => 'Привет', 'en' => 'Hello']));
        $this->assertEquals('Hello', Language::pick(['ru' => '', 'en' => 'Hello']));
        $this->assertEquals('', Language::pick(['ru' => null, 'en' => '']));

        Language::code('en');
        $this->assertEquals('Hello', Language::pick(['ru' => 'Привет', 'en' => 'Hello']));
        $this->assertEquals('Привет', Language::pick(['ru' => 'Привет', 'en' => '']));

        $this->assertEquals('Привет', Language::pick(['ru' => 'Привет', 'en' => 'Hello'], 'ru'));
    }

    public function testPickFallsBackToFallbackLanguageBeforeDefault()
    {
        Language::setFallbackLanguages(['de' => 'en']);
        Language::code('de');
        $this->assertEquals('Hello', Language::pick(['ru' => 'Привет', 'en' => 'Hello', 'de' => '']));
        $this->assertEquals('Hallo', Language::pick(['ru' => 'Привет', 'en' => 'Hello', 'de' => 'Hallo']));
    }

    public function testSqlExpression()
    {
        $fields = ['ru' => 'title_ru', 'en' => 'title_en'];
        $this->assertEquals("COALESCE(NULLIF(title_ru, ''), title_en)", Language::sqlExpression($fields));
        $this->assertEquals("COALESCE(NULLIF(title_en, ''), title_ru)", Language::sqlExpression($fields, 'en'));

        Language::code('en');
        $this->assertEquals("COALESCE(NULLIF(title_en, ''), title_ru)", Language::sqlExpression($fields));

        Language::code('de');
        $this->assertEquals(
            "COALESCE(NULLIF(title_de, ''), NULLIF(title_ru, ''), title_en)",
            Language::sqlExpression($fields + ['de' => 'title_de'])
        );

        $this->assertEquals('title_ru', Language::sqlExpression(['ru' => 'title_ru']));
    }

}
