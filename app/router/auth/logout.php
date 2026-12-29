<?php

use Fluxor\Core\Routing\Flow;
use Source\Controllers\AuthController;

Flow::POST()->to(AuthController::class, 'logout');