<?php
define('ESPACE', 'admin');
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../controllers/BackController.php';

(new BackController())->run();
