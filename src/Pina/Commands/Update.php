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
        $upgrades = $this->getUpgrades($input == 'force');

        if ($input == 'test') {
            echo join("\n", $upgrades);
            return;
        }

        $this->doUpgrades($upgrades);
    }

    protected function getUpgrades($forceTriggers = false)
    {
        $firstUpgrades = array();
        $lastUpgrades = array();
        $triggers = array();
        $processed = [];
        App::modules()->walkClasses(
            'Gateway',
            function (TableDataGateway $gw) use (&$firstUpgrades, &$lastUpgrades, &$triggers, &$processed) {
                // через контейнер: если приложение подменило Gateway наследником,
                // таблица обновляется по наследнику и только один раз
                $gw = App::make(get_class($gw));
                if (isset($processed[get_class($gw)])) {
                    return;
                }
                $processed[get_class($gw)] = true;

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