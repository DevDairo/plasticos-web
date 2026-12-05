<?php

// Copiar a config.php en la carpeta privada del entorno.
return [
    'origin' => '', // Origen HTTPS canónico, sin barra final.
    'recipient' => '',
    'rate_secret' => '',
    'retention_days' => 0, // Elegir entre 1 y 3650 días.
    'turnstile_secret' => '',
    'smtp' => [
        'host' => '',
        'port' => 587,
        'security' => 'tls', // tls = STARTTLS; ssl = TLS implícito.
        'username' => '',
        'password' => '',
        'from' => '',
    ],
];
