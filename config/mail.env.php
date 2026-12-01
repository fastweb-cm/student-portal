<?php

return [
    'app_url'      => rtrim((string) ($_ENV['APP_URL'] ?? 'http://localhost:8081'), '/'),
    'app_name'     => (string) ($_ENV['APP_NAME'] ?? 'HUIB Results Portal'),
    'driver'       => (string) ($_ENV['MAIL_MAILER'] ?? 'smtp'),
    'host'         => (string) ($_ENV['MAIL_HOST'] ?? ''),
    'port'         => (int) ($_ENV['MAIL_PORT'] ?? 465),
    'username'     => (string) ($_ENV['MAIL_USERNAME'] ?? ''),
    'password'     => (string) ($_ENV['MAIL_PASSWORD'] ?? ''),
    'encryption'   => strtolower(trim((string) ($_ENV['MAIL_ENCRYPTION'] ?? 'ssl'))),
    'from_address' => (string) ($_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@portal.hibmat.cm'),
    'from_name'    => (string) ($_ENV['MAIL_FROM_NAME'] ?? 'HUIB Results Portal'),
];
