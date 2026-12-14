<?php

declare(strict_types=1);

// Importmap de l'application de bout en bout, comme celle qu'écrit Flex dans un projet.
return [
    'app' => ['path' => 'app.js', 'entrypoint' => true],
    '@hotwired/stimulus' => ['path' => 'vendor/stimulus/stimulus.js'],
    '@hotwired/turbo' => ['path' => 'vendor/turbo/turbo.es2017-esm.js'],
    '@imamx95/bip' => ['path' => '@imamx95/bip/index.js'],
    '@imamx95/bip/styles/bip.css' => ['path' => '@imamx95/bip/styles/bip.css', 'type' => 'css'],
    '@imamx95/bip/controllers/toaster_controller.js' => ['path' => '@imamx95/bip/controllers/toaster_controller.js'],
    '@imamx95/bip/controllers/dialog_controller.js' => ['path' => '@imamx95/bip/controllers/dialog_controller.js'],
    '@imamx95/bip/controllers/confirm_controller.js' => ['path' => '@imamx95/bip/controllers/confirm_controller.js'],
    '@imamx95/bip/controllers/alert_controller.js' => ['path' => '@imamx95/bip/controllers/alert_controller.js'],
];
