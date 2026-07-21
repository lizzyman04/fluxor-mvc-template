<?php

use Fluxor\Core\Routing\Flow;
use Source\Controllers\HomeController;

Flow::GET()->to(HomeController::class, 'index');