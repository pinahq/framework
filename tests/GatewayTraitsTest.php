<?php

use PHPUnit\Framework\TestCase;
use Pina\App;
use Pina\Data\Schema;
use Pina\DatabaseDriverStub;
use Pina\DB\CounterTriggerTrait;
use Pina\DB\SoftDeleteTrait;
use Pina\TableDataGateway;
use Pina\Types\IntegerType;

class GatewayTraitsTest extends TestCase
{

    protected function setUp(): void
    {
        App::init(__DIR__ . '/config');
        App::singletons()->set(\Pina\DatabaseDriver::class, DatabaseDriverStub::class);
    }

    public function testSoftDelete()
    {
        $gateway = new SoftDeleteTestGateway();

        $fields = [];
        foreach ($gateway->getSchema() as $field) {
            $fields[$field->getName()] = $field;
        }
        $field = $fields['deleted'];
        $this->assertEquals('N', $field->getDefault());
        $this->assertTrue($field->isHidden());
        $this->assertTrue($field->isStatic());
        $this->assertEquals(['deleted'], $gateway->makeSQLIndexes()['KEY key_deleted']);

        $this->assertEquals(
            "SELECT * FROM `soft_item` WHERE (`soft_item`.`deleted` = 'N')",
            $gateway->whereNotDeleted()->make()
        );
    }

    public function testCounterTriggers()
    {
        $this->assertEquals(
            [
                ['counter_like', 'after insert', 'UPDATE `soft_item` SET `soft_item`.`like_count` = `soft_item`.`like_count` + 2 WHERE `soft_item`.`id` = NEW.`item_id`'],
                ['counter_like', 'after delete', 'UPDATE `soft_item` SET `soft_item`.`like_count` = `soft_item`.`like_count` - 2 WHERE `soft_item`.`id` = OLD.`item_id`'],
            ],
            (new CounterTestGateway())->getTriggers()
        );
    }

}

class SoftDeleteTestGateway extends TableDataGateway
{
    use SoftDeleteTrait;

    public function getTable(): string
    {
        return 'soft_item';
    }

    public function getSchema(): Schema
    {
        $schema = parent::getSchema();
        $schema->addAutoincrementPrimaryKey();
        $schema->add('like_count', 'Likes', IntegerType::class);
        return $this->addDeletedField($schema);
    }
}

class CounterTestGateway extends TableDataGateway
{
    use CounterTriggerTrait;

    public function getTable(): string
    {
        return 'counter_like';
    }

    public function getTriggers()
    {
        return $this->makeCounterTriggers(new SoftDeleteTestGateway(), 'item_id', 'like_count', 2);
    }
}
