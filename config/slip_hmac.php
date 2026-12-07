<?php

declare(strict_types=1);

$envSecret = $_ENV['SLIP_HMAC_SECRET']
    ?? $_SERVER['SLIP_HMAC_SECRET']
    ?? getenv('SLIP_HMAC_SECRET')
    ?? '';

$secret = is_string($envSecret) ? trim($envSecret) : '';

if ($secret === '') {
    $dbConfigPath = __DIR__ . '/database.env.php';
    $dbCfg = is_file($dbConfigPath) ? (array) require $dbConfigPath : [];
    $seed = (string) ($dbCfg['password'] ?? '')
        . '|' . (string) ($dbCfg['database'] ?? '')
        . '|' . dirname(__DIR__);
    $secret = hash('sha256', $seed);
}

$appUrlEnv = $_ENV['APP_URL']
    ?? $_SERVER['APP_URL']
    ?? getenv('APP_URL')
    ?? 'http://localhost:8081';

return [
    'secret'      => $secret,
    'algo'        => 'sha256',
    'version'     => 'v1',
    'app_url'     => rtrim(is_string($appUrlEnv) ? $appUrlEnv : 'http://localhost:8081', '/'),
    'qr_size_px'  => 128,
];
