<?php

declare(strict_types=1);

// Routeur de `php -S` : sert l'application de bout en bout (voir assets/playwright.config.js).

use Imamx95\Bip\Tests\E2E\Kernel;
use Symfony\Component\HttpFoundation\Request;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$kernel = new Kernel();
$request = Request::createFromGlobals();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
