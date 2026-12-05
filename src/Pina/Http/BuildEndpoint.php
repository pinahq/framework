<?php

namespace Pina\Http;

use Pina\App;
use Pina\Config;
use Pina\Response;

/**
 * Отдает в JSON содержимое config/build.php, куда деплой записывает выкатываемую ревизию.
 * Позволяет проверить, какая версия кода работает на сервере.
 */
class BuildEndpoint extends Endpoint
{
    public function index()
    {
        App::forceMimeType('application/json');
        return Response::ok()->json(Config::load('build'));
    }
}
