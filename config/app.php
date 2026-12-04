<?php
declare(strict_types=1);

use Chronos\Core\Env;

/*
 * Configuration centrale. Toutes les valeurs sensibles proviennent de l'environnement :
 * aucun identifiant n'est écrit dans le code ni dans l'image Docker.
 */
return [
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => rtrim((string) Env::get('APP_URL', ''), '/'),
    // Derrière le proxy TLS de Render, HTTPS est signalé par X-Forwarded-Proto.
    'trust_proxy' => Env::bool('TRUST_PROXY', false),

    'database' => [
        'url' => Env::get('DATABASE_URL'),
        // Neon suspend la base après inactivité : la première connexion peut prendre quelques secondes.
        'connect_timeout' => Env::int('DB_CONNECT_TIMEOUT', 10),
        'retries' => Env::int('DB_CONNECT_RETRIES', 4),
        'retry_base_ms' => Env::int('DB_RETRY_BASE_MS', 300),
        'application_name' => 'chronos-2046-php',
    ],

    'session' => [
        'name' => 'chronos_sid',
        'lifetime' => 7200,
    ],

    'visitor' => [
        'cookie' => 'chronos_visitor',
        'retention_days' => 180,
    ],

    'admin' => [
        // Empreinte bcrypt/argon2 générée par `php bin/hash-password.php`. Vide = administration désactivée.
        'password_hash' => Env::get('ADMIN_PASSWORD_HASH'),
        'idle_seconds' => 1800,
    ],

    'security' => [
        'csrf_ttl_seconds' => 7200,
        'max_post_bytes' => 16384,
        // [nombre maximal de requêtes, fenêtre en secondes]
        'rate_limits' => [
            'challenge' => [40, 60],
            'lab' => [60, 60],
            'mission' => [40, 60],
            'nouakchott' => [60, 60],
            'capsule' => [6, 3600],
            'reset' => [5, 3600],
            'contribution' => [3, 3600],
            'admin_login' => [5, 900],
            'admin' => [120, 60],
        ],
    ],
];
