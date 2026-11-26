<?php

declare(strict_types=1);

$config = [
    'app_name' => 'QLNV',
    'timezone' => 'Asia/Ho_Chi_Minh',
    'db' => [
        'host' => getenv('QLNV_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('QLNV_DB_PORT') ?: '3306',
        'name' => getenv('QLNV_DB_NAME') ?: 'btl_quan_ly_nhan_vien',
        'user' => getenv('QLNV_DB_USER') ?: 'root',
        'password' => getenv('QLNV_DB_PASSWORD') ?: '',
    ],
];

$localFile = __DIR__ . '/local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}
return $config;
