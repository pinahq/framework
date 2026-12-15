<?php


namespace Pina\Commands;

use Pina\App;
use Pina\Command;
use Pina\DB\TriggerUpgrade;
use Pina\TableDataGateway;

class Update extends Command
{

    protected function execute($input = '')
    {
        // dry-run только печатает SQL: инсталляторы меняют данные и рассчитывают на уже обновленную схему
        if ($input == 'test') {
            echo join("\n", $this->getUpgrades());
            return;
        }

        $this->prepare();
        $this->upgrade($input);
        $this->install();
    }

    protected function prepare()
    {
        App::modules()->walkRootClasses('Installation', function($cl) {
            $cl->prepare();
        });
    }

    protected function upgrade($input)
    {
        $this->doUpgrades($this->getUpgrades($input == 'force'));
    }

    protected function getUpgrades($forceTriggers = false)
    {
        $firstUpgrades = array();
        $lastUpgrades = array();
        $triggers = array();
        App::modules()->walkGateways(
            function (TableDataGateway $gw) use (&$firstUpgrades, &$lastUpgrades, &$triggers) {
                list($first, $last) = $gw->getUpgrades();
                $firstUpgrades = array_merge($firstUpgrades, $first);
                $lastUpgrades = array_merge($lastUpgrades, $last);
                $triggers = array_merge($triggers, $gw->getTriggers());
            }
        );

        $upgrades = array_merge($firstUpgrades, $lastUpgrades, TriggerUpgrade::getUpgrades($triggers, $forceTriggers));

        return $upgrades;
    }

    protected function doUpgrades($upgrades)
    {
        foreach ($upgrades as $upgrade) {
            echo $upgrade . "\n";
            App::db()->query($upgrade);
        }
    }

    protected function install()
    {
        App::modules()->walkRootClasses('Installation', function($cl) {
            $cl->install();
        });
    }

}