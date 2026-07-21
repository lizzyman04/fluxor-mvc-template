<?php

use Fluxor\Core\Routing\Flow;
use Source\Controllers\PostController;

Flow::POST()->to(PostController::class, 'delete');