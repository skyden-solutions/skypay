<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Mode de fonctionnement
    |--------------------------------------------------------------------------
    | 'sandbox' ou 'live'
    | En mode sandbox, utilisez des clés API de test (sk_test_xxx)
    | En mode live, utilisez des clés API de production (sk_live_xxx)
    */
    'mode' => env('SKYPAY_MODE', 'sandbox'),

    /*
    |--------------------------------------------------------------------------
    | Configuration Chariow
    |--------------------------------------------------------------------------
    */
    'chariow' => [
        /*
        | Clé API Chariow
        | Obtenez-la depuis votre tableau de bord Chariow
        | Sandbox : sk_test_xxxxx
        | Live : sk_live_xxxxx
        */
        'api_key' => env('CHARIOW_API_KEY'),

        /*
        | URL de l'API Chariow
        | Ne modifiez que si vous utilisez un environnement de test spécifique
        */
        'api_url' => env('CHARIOW_API_URL', 'https://api.chariow.com/v1'),

        /*
        | Secret webhook Chariow
        | Obtenez-le depuis votre Pulse dans le tableau de bord Chariow
        | Format : whsec_xxxxx
        */
        'webhook_secret' => env('CHARIOW_WEBHOOK_SECRET'),

        /*
        | Timeout des requêtes HTTP (en secondes)
        */
        'timeout' => env('CHARIOW_TIMEOUT', 30),

        /*
        | Nombre de tentatives en cas d'échec
        */
        'retries' => env('CHARIOW_RETRIES', 2),
    ],

    /*
    |--------------------------------------------------------------------------
    | Configuration des pays
    |--------------------------------------------------------------------------
    */
    'country' => [
        /*
        | Pays de fallback si aucun pays ne peut être déterminé
        | Format : ISO 3166-1 alpha-2 (ex: CD, GB, FR)
        */
        'fallback' => env('SKYPAY_COUNTRY_FALLBACK', 'CD'),

        /*
        | Service IP pour la détection automatique du pays
        | Laissez null pour désactiver la détection IP
        */
        'ip_service_url' => env('SKYPAY_IP_SERVICE_URL', 'https://ipapi.co/json/'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Configuration des webhooks
    |--------------------------------------------------------------------------
    */
    'webhooks' => [
        /*
        | Chemin de l'endpoint webhook
        | Chariow enverra les notifications à cette URL
        | Exemple: https://votre-site.com/skypay/webhook/chariow
        */
        'path' => env('SKYPAY_WEBHOOK_PATH', '/skypay/webhook/chariow'),

        /*
        | Middlewares à appliquer sur la route webhook
        | Par défaut, seulement 'api' pour les protections Laravel standard
        */
        'middleware' => ['api'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Configuration des tables
    |--------------------------------------------------------------------------
    | Permet de personnaliser les noms des tables si nécessaire
    */
    'tables' => [
        'products' => 'skypay_products',
        'payment_sessions' => 'skypay_payment_sessions',
        'webhook_events' => 'skypay_webhook_events',
    ],
];