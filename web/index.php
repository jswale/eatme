<?php

// errors go to the log, never into the page; the 2016 dependencies are noisy on PHP 8
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');

require_once __DIR__.'/../vendor/autoload.php';

$app = new App\Application('prod');
$app['http_cache']->run();
