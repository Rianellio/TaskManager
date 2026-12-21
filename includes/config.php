<?php
$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    return require $local;
}
return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => 'taskmanager',
    'user' => 'root',
    'pass' => '',
];
