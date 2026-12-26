<?php
// By Beyondchat Team. Every page starts here.
if (PHP_VERSION_ID < 80100) { http_response_code(500); exit('This server runs PHP ' . PHP_VERSION . '. The site needs PHP 8.1 or newer.'); }
foreach (array('mbstring', 'PDO', 'gd') as $x) if (!extension_loaded($x)) { http_response_code(500); exit("PHP on this server has no $x. Ask your host to turn it on."); }
define('SITE', '0.1.b2');
require __DIR__ . '/app/boot.php';
News\Core\Kernel::serve(__DIR__);
