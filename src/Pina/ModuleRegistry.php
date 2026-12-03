<?php

namespace Pina;

use ArrayIterator;
use IteratorAggregate;

class ModuleRegistry implements IteratorAggregate
{

    protected $bootOrder = [];
    protected $registry = [];

    public function __construct()
    {
        $modules = Config::load('modules');
        if (is_array($modules)) {
            foreach ($modules as $module) {
                $this->load($module);
            }
        }
    }

    public function load($module)
    {
        if (isset($this->registry[$module])) {
            return;
        }
        $this->bootOrder[] = $module;
        $this->registry[$module] = new $module;
    }

    public function loadBefore($module, $mark)
    {
        if (isset($this->registry[$module])) {
            return;
        }
        $positionKey = array_search($mark, $this->bootOrder);
        if ($positionKey === false) {
            $this->load($module);
            return;
        }
        $this->bootOrder = array_merge(
            array_slice($this->bootOrder, 0, $positionKey),
            [$module],
            array_slice($this->bootOrder, $positionKey)
        );
        $this->registry[$module] = new $module;
    }

    /**
     * Итератор по модулям
     * @return ArrayIterator
     */
    public function getIterator(): \Traversable
    {
        return new ArrayIterator($this->registry);
    }

    public function get($module)
    {
        if (!isset($this->registry[$module])) {
            return null;
        }

        return $this->registry[$module];
    }

    public function getPaths()
    {
        $paths = [];
        foreach ($this->registry as $cn => $module) {
            $l = strlen($cn) - strlen("\\Module");
            $ns = substr($cn, 0, $l);
            $paths[$ns] = $module->getPath();
        }
        return $paths;
    }


    /**
     * Обходит классы, с заданным суффиксом и выполняет для каждого заданную
     * функцию-обработчик
     * @param string $type Суффикс имени класса
     * @param callable $callback Функция, которую необходимо вызывать с объектами найденных классов в виде параметра
     */
    public function walkRootClasses($type, $callback)
    {
        $paths = $this->getPaths();
        $suffix = $type . '.php';
        $suffixLength = strlen($suffix);
        foreach ($paths as $ns => $path) {
            $files = array_filter(scandir($path), function ($s) use ($suffix, $suffixLength) {
                return strrpos($s, $suffix) === (strlen($s) - $suffixLength);
            });

            foreach ($files as $file) {
                $c = $this->instantiate($ns . '\\' . pathinfo($file, PATHINFO_FILENAME));
                if ($c) {
                    $callback($c);
                }
            }
        }
    }

    /**
     * Обходит классы, с заданным суффиксом и выполняет для каждого заданную
     * функцию-обработчик
     * @param string $type Суффикс имени класса
     * @param callable $callback Функция, которую необходимо вызывать с объектами найденных классов в виде параметра
     */
    public function walkClasses(string $type, callable $callback)
    {
        $this->walkClassNames($type, function($className) use ($callback) {
            $c = $this->instantiate($className);
            if ($c) {
                $callback($c);
            }
        });
    }

    /**
     * Обходит Gateway модулей: каждый класс берется через контейнер и один раз,
     * поэтому Gateway, подмененный приложением, описывает свою таблицу вместо исходного.
     * Два разных класса на одну таблицу — ошибка: они претендовали бы на разную структуру и триггеры
     * @param callable $callback Функция, которая вызывается с каждым TableDataGateway
     * @throws \Exception
     */
    public function walkGateways(callable $callback)
    {
        $gateways = [];
        $tables = [];
        $this->walkClasses('Gateway', function (TableDataGateway $gateway) use (&$gateways, &$tables) {
            $gateway = App::make(get_class($gateway));
            $className = get_class($gateway);
            if (isset($gateways[$className])) {
                return;
            }

            $table = $gateway->getTable();
            if (isset($tables[$table])) {
                throw new \Exception(
                    'Table ' . $table . ' is described by both ' . $tables[$table] . ' and ' . $className
                );
            }

            $gateways[$className] = $gateway;
            $tables[$table] = $className;
        });

        foreach ($gateways as $gateway) {
            $callback($gateway);
        }
    }

    /**
     * Объект найденного класса или null, если класс нельзя создать: по суффиксу
     * в обход попадают и абстрактные базовые классы (TableDataGateway, QueryDirectoryType).
     * Ошибки обработчика сюда не попадают и пробрасываются
     */
    protected function instantiate(string $className)
    {
        try {
            return new $className;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Обходит именна классов, с заданным суффиксом и выполняет для каждого заданную
     * функцию-обработчик
     * @param string $type Суффикс имени класса
     * @param callable $callback Функция, которую необходимо вызывать с объектами найденных классов в виде параметра
     */
    public function walkClassNames(string $type, callable $callback)
    {
        $paths = $this->getPaths();
        foreach ($paths as $ns => $path) {
            $this->walkClassNamesInPath($ns, $path, $type, $callback);
        }
    }

    public function walkClassNamesInPath(string $ns, string $path, string $type, callable $callback)
    {
        $suffix = $type . '.php';
        $suffixLength = strlen($suffix);
        $allFiles = scandir($path);
        $toWalk = array_filter($allFiles, function ($s) use ($suffix, $suffixLength) {
            return strrpos($s, $suffix) === (strlen($s) - $suffixLength);
        });

        foreach ($toWalk as $file) {
            $className = $ns . '\\' . pathinfo($file, PATHINFO_FILENAME);
            $callback($className);
        }

        $paths = array_filter($allFiles, function ($s) use ($path) {
            return $s[0] >= 'A' && $s[0] <= 'Z' && is_dir($path . '/' . $s);
        });

        foreach ($paths as $file) {
            $this->walkClassNamesInPath(
                $ns . '\\' . pathinfo($file, PATHINFO_FILENAME),
                $path . '/' . $file,
                $type,
                $callback
            );
        }
    }


}
