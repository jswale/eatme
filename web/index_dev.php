<?php

require_once __DIR__.'/../vendor/autoload.php';

// Symfony 2.8 Debug::enable() crashes on PHP 8; PHP warnings go to the log, exceptions still show (debug=true)
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');

$app = new App\Application('dev');
$app->run();
