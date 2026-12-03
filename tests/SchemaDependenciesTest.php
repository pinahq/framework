<?php

use PHPUnit\Framework\TestCase;
use Pina\App;
use Pina\Data\FieldReference;
use Pina\Data\QueryDataCollection;
use Pina\Data\Schema;
use Pina\DatabaseDriver;
use Pina\DatabaseDriverStub;
use Pina\DB\TriggerUpgrade;
use Pina\TableDataGateway;
use Pina\Types\CounterType;
use Pina\Types\IntegerType;
use Pina\Types\QueryDirectoryType;
use Pina\Types\Relation;
use Pina\Types\StringType;
use Pina\Types\WeightedCounterType;

class SchemaDependenciesTest extends TestCase
{

    protected function setUp(): void
    {
        App::init(__DIR__ . '/config');
        App::singletons()->set(DatabaseDriver::class, RecordingDatabaseDriver::class);
        RecordingDatabaseDriver::$queries = [];
    }

    public function testFieldReference()
    {
        $gateway = new DepParentGateway();
        $reference = $gateway->makeFieldReference('a', 'b');

        $this->assertInstanceOf(FieldReference::class, $reference);
        $this->assertEquals(['a', 'b'], $reference->getFields());
        $this->assertEquals('dep_parent', $reference->getGateway()->getTable());
        $this->assertNotSame($reference->getGateway(), $reference->getGateway());
    }

    public function testForeignKeyIsCreatedOnlyWhenFieldEnablesIt()
    {
        $schema = new Schema();
        $schema->add('parent_id', 'Parent', DepParentType::class);
        $this->assertEquals([], $schema->makeForeignKeys());

        $schema = new Schema();
        $schema->add('parent_id', 'Parent', DepParentType::class)->applyForeignKey('CASCADE', 'SET NULL');
        $keys = $schema->makeForeignKeys();
        $this->assertCount(1, $keys);
        $this->assertEquals(
            'CONSTRAINT FOREIGN KEY (`parent_id`) REFERENCES `dep_parent` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
            $keys[0]->make()
        );
    }

    public function testForeignKeyOnTypeWithoutReferenceFails()
    {
        $schema = new Schema();
        $schema->add('title', 'Title', StringType::class)->applyForeignKey();
        $this->expectException(Exception::class);
        $schema->makeForeignKeys();
    }

    public function testGatewayDefaultsComeFromSchema()
    {
        $gateway = new DepChildGateway();
        $this->assertEquals(
            ['CONSTRAINT FOREIGN KEY (`parent_id`) REFERENCES `dep_parent` (`id`) ON DELETE CASCADE'],
            array_map(function ($key) {
                return $key->make();
            }, $gateway->getForeignKeys())
        );
        $this->assertEquals([], $gateway->getTriggers());
    }

    public function testCounterTriggers()
    {
        $set = 'UPDATE `dep_parent` SET `dep_parent`.`child_count` = `dep_parent`.`child_count`';
        $this->assertEquals(
            [
                ['dep_child', 'after insert', $set . ' + 1 WHERE `dep_parent`.`id` = NEW.`parent_id`'],
                ['dep_child', 'after delete', $set . ' - 1 WHERE `dep_parent`.`id` = OLD.`parent_id`'],
                [
                    'dep_child',
                    'after update',
                    'IF NOT (NEW.`parent_id` <=> OLD.`parent_id`) THEN '
                    . $set . ' - 1 WHERE `dep_parent`.`id` = OLD.`parent_id`; '
                    . $set . ' + 1 WHERE `dep_parent`.`id` = NEW.`parent_id`; END IF',
                ],
            ],
            (new DepParentGateway())->getTriggers()
        );
    }

    public function testCounterRequiresOneForeignField()
    {
        $schema = new Schema();
        $schema->add('child_count', 'Children', CounterType::class);
        try {
            $schema->makeTriggers('dep_parent');
            $this->fail('Exception expected without dependency');
        } catch (Exception $e) {
            $this->assertStringContainsString('exactly one field', $e->getMessage());
        }

        $schema = new Schema();
        $schema->add('child_count', 'Children', CounterType::class)
            ->dependsOn((new DepParentGateway())->makeFieldReference('id'));
        try {
            $schema->makeTriggers('dep_parent');
            $this->fail('Exception expected for own table');
        } catch (Exception $e) {
            $this->assertStringContainsString('another table', $e->getMessage());
        }

        $schema = new Schema();
        $schema->add('child_count', 'Children', CounterType::class)
            ->dependsOn((new DepChildGateway())->makeFieldReference('title'));
        $this->expectException(Exception::class);
        $schema->makeTriggers('dep_parent');
    }

    public function testWeightedCounterTriggers()
    {
        $schema = new Schema();
        $schema->add('score', 'Score', new WeightedCounterType([DepChildGateway::class => 2, DepOtherChildGateway::class => 3]))
            ->dependsOn(
                (new DepChildGateway())->makeFieldReference('parent_id'),
                (new DepOtherChildGateway())->makeFieldReference('parent_id')
            );
        $triggers = $schema->makeTriggers('dep_parent');

        $set = 'UPDATE `dep_parent` SET `dep_parent`.`score` = `dep_parent`.`score`';
        $this->assertCount(6, $triggers);
        $this->assertEquals(['dep_child', 'after insert', $set . ' + 2 WHERE `dep_parent`.`id` = NEW.`parent_id`'], $triggers[0]);
        $this->assertEquals(['dep_child', 'after delete', $set . ' - 2 WHERE `dep_parent`.`id` = OLD.`parent_id`'], $triggers[1]);
        $this->assertEquals(['dep_other_child', 'after insert', $set . ' + 3 WHERE `dep_parent`.`id` = NEW.`parent_id`'], $triggers[3]);
        $this->assertEquals(
            [
                'dep_other_child',
                'after update',
                'IF NOT (NEW.`parent_id` <=> OLD.`parent_id`) THEN '
                . $set . ' - 3 WHERE `dep_parent`.`id` = OLD.`parent_id`; '
                . $set . ' + 3 WHERE `dep_parent`.`id` = NEW.`parent_id`; END IF',
            ],
            $triggers[5]
        );
    }

    public function testWeightedCounterRequiresWeight()
    {
        $schema = new Schema();
        $schema->add('score', 'Score', new WeightedCounterType([DepChildGateway::class => 2]))
            ->dependsOn((new DepOtherChildGateway())->makeFieldReference('parent_id'));
        $this->expectException(Exception::class);
        $schema->makeTriggers('dep_parent');
    }

    public function testTriggerFragmentsAreJoined()
    {
        $this->assertEquals(
            'BEGIN SET @a=1;SET @b=2; END',
            TriggerUpgrade::makeStatement(['SET @a=1', 'SET @b=2;'])
        );
    }

    public function testDuplicateTriggerFragmentFails()
    {
        $this->expectException(Exception::class);
        TriggerUpgrade::makeStatement(['SET @a=1', 'SET @b=2;', ' SET @a=1; ']);
    }

    public function testRelationDeleteData()
    {
        $relation = new Relation(new DepLinkGateway(), 'child_id', 'parent_id', new DepParentGateway());
        $relation->deleteData(5);
        $this->assertEquals(
            ["DELETE FROM `dep_link` WHERE (`dep_link`.`child_id` = '5')"],
            RecordingDatabaseDriver::$queries
        );
    }

    public function testCollectionDeleteCleansExternalData()
    {
        (new QueryDataCollection(new DepChildGateway()))->delete('7');
        $this->assertEquals(
            [
                "DELETE FROM `dep_link` WHERE (`dep_link`.`child_id` = '7')",
                "DELETE FROM `dep_child` WHERE (`dep_child`.`id` = '7')",
            ],
            RecordingDatabaseDriver::$queries
        );
    }

}

class RecordingDatabaseDriver extends DatabaseDriverStub
{
    public static $queries = [];

    public function query(string $sql)
    {
        static::$queries[] = $sql;
    }
}

class DepParentGateway extends TableDataGateway
{
    public function getTable(): string
    {
        return 'dep_parent';
    }

    public function getSchema(): Schema
    {
        $schema = parent::getSchema();
        $schema->addAutoincrementPrimaryKey();
        $schema->add('child_count', 'Children', CounterType::class)
            ->setStatic()
            ->dependsOn((new DepChildGateway())->makeFieldReference('parent_id'));
        return $schema;
    }
}

class DepParentType extends QueryDirectoryType
{
    protected function makeQuery(): TableDataGateway
    {
        return new DepParentGateway();
    }
}

class DepChildGateway extends TableDataGateway
{
    public function getTable(): string
    {
        return 'dep_child';
    }

    public function getSchema(): Schema
    {
        $schema = parent::getSchema();
        $schema->addAutoincrementPrimaryKey();
        $schema->add('title', 'Title', StringType::class);
        $schema->add('parent_id', 'Parent', DepParentType::class)->applyForeignKey('', 'CASCADE');
        $schema->add('links', 'Links', new Relation(new DepLinkGateway(), 'child_id', 'parent_id', new DepParentGateway()));
        return $schema;
    }
}

class DepOtherChildGateway extends TableDataGateway
{
    public function getTable(): string
    {
        return 'dep_other_child';
    }

    public function getSchema(): Schema
    {
        $schema = parent::getSchema();
        $schema->addAutoincrementPrimaryKey();
        $schema->add('parent_id', 'Parent', DepParentType::class);
        return $schema;
    }
}

class DepLinkGateway extends TableDataGateway
{
    public function getTable(): string
    {
        return 'dep_link';
    }

    public function getSchema(): Schema
    {
        $schema = parent::getSchema();
        $schema->add('child_id', 'Child', IntegerType::class);
        $schema->add('parent_id', 'Parent', DepParentType::class);
        $schema->setPrimaryKey(['child_id', 'parent_id']);
        return $schema;
    }
}
