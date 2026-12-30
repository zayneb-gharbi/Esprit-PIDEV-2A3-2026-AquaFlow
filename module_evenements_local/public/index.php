<?php
define('ESPACE', 'front');
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../controllers/FrontController.php';

(new FrontController())->run();
